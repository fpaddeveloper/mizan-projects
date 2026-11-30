import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

/// Official times from api.myquran.com, and each city's center.
const _official = {
  'Jakarta': (
    position: PrayerPosition(-6.1754, 106.8272, altitude: 8),
    utcOffset: 7,
    days: {
      '2026-11-26': '04:06 05:24 05:52 11:43 15:07 17:56 19:10',
      '2026-06-21': '04:40 05:58 06:27 11:58 15:19 17:51 19:05',
    },
  ),
  'Bandung': (
    position: PrayerPosition(-6.9175, 107.6191, altitude: 768),
    utcOffset: 7,
    days: {'2026-11-26': '04:01 05:15 05:48 11:40 15:04 17:59 19:09'},
  ),
  'Medan': (
    position: PrayerPosition(3.5952, 98.6722, altitude: 25),
    utcOffset: 7,
    days: {'2026-03-20': '05:15 06:26 06:53 12:36 15:42 18:39 19:47'},
  ),
  'Jayapura': (
    position: PrayerPosition(-2.5337, 140.7181, altitude: 5),
    utcOffset: 9,
    days: {'2026-11-26': '03:57 05:14 05:42 11:28 14:52 17:35 18:48'},
  ),
};

const _order = [
  PrayerTime.fajr,
  PrayerTime.sunrise,
  PrayerTime.dhuha,
  PrayerTime.dhuhr,
  PrayerTime.asr,
  PrayerTime.maghrib,
  PrayerTime.isha,
];

void main() {
  // Times are compared in UTC, so the test passes in any time zone.
  for (final MapEntry(key: name, value: city) in _official.entries) {
    for (final MapEntry(key: date, value: times) in city.days.entries) {
      test('$name $date is within a minute of Kemenag', () {
        final day = DateTime.parse(date);
        final schedule = calculatePrayerTimes(
          PrayerCity.calculated(city.position, name: name),
          day,
        );
        final expected = times.split(' ');
        for (final (i, time) in _order.indexed) {
          final [h, m] = expected[i].split(':').map(int.parse).toList();
          final official = DateTime.utc(
            day.year,
            day.month,
            day.day,
            h - city.utcOffset,
            m,
          );
          final off = schedule[time].toUtc().difference(official).inMinutes;
          expect(off.abs(), lessThanOrEqualTo(1), reason: '${time.name} $off');
        }
        expect(
          schedule[PrayerTime.fajr].difference(schedule[PrayerTime.imsak]),
          const Duration(minutes: 10),
        );
      });
    }
  }

  test('far north in summer, Fajr and Isha still get a time', () {
    final oslo = PrayerCity.calculated(const PrayerPosition(59.91, 10.75));
    final schedule = calculatePrayerTimes(oslo, DateTime(2026, 6, 21));
    expect(
      schedule[PrayerTime.fajr].isBefore(schedule[PrayerTime.sunrise]),
      isTrue,
    );
    expect(
      schedule[PrayerTime.isha].isAfter(schedule[PrayerTime.maghrib]),
      isTrue,
    );
  });

  test('a Kemenag city is not calculated', () {
    expect(
      () => calculatePrayerTimes(
        const PrayerCity(id: '1', name: 'KOTA JAKARTA'),
        DateTime(2026, 11, 26),
      ),
      throwsArgumentError,
    );
  });
}
