import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/mizan_prayer.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fakes.dart';

const _monas = PrayerPosition(-6.1754, 106.8272);
const _kemang = PrayerPosition(-6.2607, 106.8137); // ~10 km from Monas
const _bogorPuncak = PrayerPosition(-6.7020, 106.9946); // ~60 km away
const _bandung = PrayerCity(id: 'bdg', name: 'KOTA BANDUNG');

void main() {
  setUpAll(() => MizanPrayer.configure(texts: () => const PrayerTextsId()));
  setUp(() => SharedPreferences.setMockInitialValues({}));

  late PrayerPosition? here;
  late Map<PrayerPosition, List<String>> names;
  late FakeMyQuran api;
  var lookups = 0;

  PrayerRepository repository() => PrayerRepository(
    api: api,
    position: ({required bool ask}) async => here,
    placeNames: (position) async {
      lookups++;
      return names[position] ?? const [];
    },
  );

  setUp(() {
    here = _monas;
    names = {
      _monas: ['Kota Jakarta Pusat', 'DKI Jakarta'],
      _kemang: ['Kota Jakarta Selatan', 'DKI Jakarta'],
      _bogorPuncak: ['Kabupaten Cianjur', 'Jawa Barat'],
    };
    api = FakeMyQuran(cities: const [jakarta, _bandung]);
    lookups = 0;
  });

  test('a place in the Kemenag list gets its city', () async {
    final choice = await repository().followLocation(ask: true);
    expect(choice!.city, jakarta);
    expect(choice.city.isCalculated, isFalse);
    expect(choice.manual, isFalse);
  });

  test('a place not in the list is calculated from its coordinates', () async {
    here = _bogorPuncak;
    final repo = repository();
    final choice = await repo.followLocation(ask: true);
    expect(choice!.city.isCalculated, isTrue);
    expect(choice.city.displayName, 'Kabupaten Cianjur');
    final schedule = await repo.today(choice.city, DateTime(2026, 11, 26));
    expect(schedule.city, choice.city);
  });

  test('moving within 30 km keeps the city without looking up', () async {
    final repo = repository();
    await repo.followLocation(ask: true);
    expect(lookups, 1);

    here = _kemang;
    final choice = await repo.followLocation(ask: false);
    expect(choice!.city, jakarta);
    expect(lookups, 1);
  });

  test('a place that did not match is not searched again nearby', () async {
    here = _bogorPuncak;
    final repo = repository();
    await repo.followLocation(ask: true);
    final searches = api.searches;
    await repo.followLocation(ask: false);
    expect(api.searches, searches);
    expect(lookups, 1);
  });

  test('moving farther looks the place up again', () async {
    final repo = repository();
    await repo.followLocation(ask: true);
    here = _bogorPuncak;
    final choice = await repo.followLocation(ask: false);
    expect(choice!.city.isCalculated, isTrue);
  });

  test('a picked city stays nearby, and gives way 30 km on', () async {
    final repo = repository();
    await repo.followLocation(ask: true);
    final picked = await repo.choose(_bandung);
    expect(picked.manual, isTrue);

    here = _kemang;
    expect((await repo.followLocation(ask: false))!.city, _bandung);

    here = _bogorPuncak;
    final moved = await repo.followLocation(ask: false);
    expect(moved!.city.isCalculated, isTrue);
    expect(moved.manual, isFalse);
  });

  test('force drops a picked city for the location', () async {
    final repo = repository();
    await repo.followLocation(ask: true);
    await repo.choose(_bandung);
    final choice = await repo.followLocation(ask: true, force: true);
    expect(choice!.city, jakarta);
    expect(choice.manual, isFalse);
  });

  test('without a location the saved city stays', () async {
    final repo = repository();
    await repo.followLocation(ask: true);
    here = null;
    expect((await repo.followLocation(ask: false))!.city, jakarta);
  });

  test('nothing saved and no location: the user picks', () async {
    here = null;
    expect(await repository().followLocation(ask: true), isNull);
  });

  test('when the place has no name, the lookup is tried again', () async {
    names = {};
    final repo = repository();
    final first = await repo.followLocation(ask: true);
    expect(first!.city.isCalculated, isTrue);
    expect(first.city.displayName, 'Lokasi kamu');
    expect(first.at, isNull);

    names = {
      _monas: ['Kota Jakarta Pusat'],
    };
    expect((await repo.followLocation(ask: false))!.city, jakarta);
  });

  test('the city saved by 0.1 is looked up again', () async {
    SharedPreferences.setMockInitialValues({
      'prayer.city': jsonEncode(_bandung.toJson()),
    });
    final repo = repository();
    expect((await repo.savedChoice())!.city, _bandung);
    expect((await repo.followLocation(ask: false))!.city, jakarta);
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('prayer.city'), isNull);
  });

  test('a calculated city survives saving', () async {
    here = _bogorPuncak;
    await repository().followLocation(ask: true);
    final saved = await repository().savedChoice();
    expect(saved!.city.isCalculated, isTrue);
    expect(saved.city.position!.latitude, _bogorPuncak.latitude);
    expect(saved.at!.longitude, _bogorPuncak.longitude);
  });
}
