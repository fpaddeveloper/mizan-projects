import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/src/data/city_matcher.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

void main() {
  const kotaBandung = PrayerCity(id: '1', name: 'KOTA BANDUNG');
  const kabBandung = PrayerCity(id: '2', name: 'KAB. BANDUNG');
  const kabBandungBarat = PrayerCity(id: '3', name: 'KAB. BANDUNG BARAT');
  const jakarta = PrayerCity(id: '4', name: 'KOTA JAKARTA');
  const bandung = [kabBandung, kabBandungBarat, kotaBandung];

  test('keywords drop the area prefix and fall back to the first word', () {
    expect(cityKeywords('Kota Administrasi Jakarta Selatan'), [
      'Jakarta Selatan',
      'Jakarta',
    ]);
    expect(cityKeywords('Kabupaten Bandung Barat'), [
      'Bandung Barat',
      'Bandung',
    ]);
    expect(cityKeywords('Bandung'), ['Bandung']);
  });

  test('matches city vs regency', () {
    expect(bestCityMatch('Kota Bandung', bandung), kotaBandung);
    expect(bestCityMatch('Kabupaten Bandung', bandung), kabBandung);
    expect(bestCityMatch('Kabupaten Bandung Barat', bandung), kabBandungBarat);
  });

  test('falls back to the first result', () {
    expect(
      bestCityMatch('Kota Administrasi Jakarta Selatan', [jakarta]),
      jakarta,
    );
    expect(bestCityMatch('Anywhere', const []), isNull);
  });
}
