import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/mizan_prayer.dart';
import 'package:mizan_prayer/src/presentation/prayer_card_data.dart';

void main() {
  setUpAll(() => MizanPrayer.configure(texts: () => const PrayerTextsEn()));
  const jakarta = PrayerCity(id: '58a2', name: 'KOTA JAKARTA');
  final day = DateTime(2026, 11, 6);
  DateTime at(int h, int m) => DateTime(2026, 11, 6, h, m);
  final schedule = PrayerSchedule(
    city: jakarta,
    day: day,
    times: {
      PrayerTime.imsak: at(3, 57),
      PrayerTime.fajr: at(4, 7),
      PrayerTime.sunrise: at(5, 23),
      PrayerTime.dhuha: at(5, 51),
      PrayerTime.dhuhr: at(11, 40),
      PrayerTime.asr: at(14, 57),
      PrayerTime.maghrib: at(17, 50),
      PrayerTime.isha: at(19, 2),
    },
  );

  test('afternoon: Asr is next under the dhuhr sky', () {
    final data = PrayerCardData.at(at(13, 33), schedule);
    expect(data.location, 'Kota Jakarta');
    expect(data.nextLabel, 'NEXT PRAYER');
    expect(data.nextName, 'Asr');
    expect(data.nextTime, '14:57');
    expect(data.countdown, 'in 1h 24m');
    expect(data.phase, SkyPhase.dhuhr);
  });

  test('shows only the five prayers; the next one is lit', () {
    final data = PrayerCardData.at(at(13, 33), schedule);
    expect(data.slots.map((s) => s.name), [
      'Fajr',
      'Dhuhr',
      'Asr',
      'Maghrib',
      'Isha',
    ]);
    final next = data.slots.singleWhere((s) => s.active);
    expect(next.name, 'Asr');
    expect(next.pulse, isTrue);
    expect(data.slots.where((s) => s.pulse), hasLength(1));
  });

  test('Sunrise and Dhuha are skipped when picking the next prayer', () {
    final data = PrayerCardData.at(at(5, 30), schedule);
    expect(data.nextName, 'Dhuhr');
    expect(data.phase, SkyPhase.morning);
  });

  test('counts down by the second in the last 10 minutes', () {
    final data = PrayerCardData.at(DateTime(2026, 11, 6, 14, 50, 30), schedule);
    expect(data.countdown, 'in 6m 30s');
  });

  test('after Isha the next prayer is tomorrow Fajr, at night', () {
    final data = PrayerCardData.at(at(21, 0), schedule);
    expect(data.nextName, 'Fajr');
    expect(data.countdown, 'in 7h 7m');
    expect(data.phase, SkyPhase.night);
  });

  test('sky phases follow the schedule', () {
    expect(phaseAt(at(3, 0), schedule), SkyPhase.night);
    expect(phaseAt(at(4, 30), schedule), SkyPhase.fajr);
    expect(phaseAt(at(15, 30), schedule), SkyPhase.asr);
    expect(phaseAt(at(18, 0), schedule), SkyPhase.maghrib);
  });

  test('countdown text', () {
    expect(countdownText(const Duration(hours: 2, minutes: 5)), 'in 2h 5m');
    expect(countdownText(const Duration(minutes: 25)), 'in 25m');
    expect(countdownText(const Duration(minutes: 4, seconds: 9)), 'in 4m 09s');
    expect(countdownText(Duration.zero), 'now');
  });
}
