import 'dart:math' as math;

import '../domain/prayer_models.dart';

/// Prayer times worked out from the sun's position, with Kemenag's
/// criteria, for places with no city in the Kemenag list.
///
/// - Subuh at the sun 20° below the horizon, Isya at 18°.
/// - Ashar when a shadow is its object's length plus its noon shadow.
/// - Terbit and Maghrib at the sun's upper edge on the horizon (refraction
///   and the horizon dipping with [PrayerPosition.altitude] included).
/// - Dhuha at the sun 4.5° up.
/// - Ihtiyat (safety margin): Dzuhur +3 minutes, Terbit −2, the rest +2,
///   rounded away from the edge. Imsak is 10 minutes before Subuh.
///
/// Checked against myquran.com for six cities from Medan to Jayapura on
/// three days of the year: equal, or a minute off.
///
/// Where Subuh or Isya never get that dark (far north or south in summer),
/// they fall a seventh of the night from sunrise and sunset.
PrayerSchedule calculatePrayerTimes(PrayerCity city, DateTime date) {
  final position = city.position;
  if (position == null) {
    throw ArgumentError.value(city.id, 'city', 'is a Kemenag city');
  }
  final day = DateTime(date.year, date.month, date.day);
  final hours = _SunHours(position, day).compute();
  DateTime at(double hour, {int margin = 2, bool roundDown = false}) {
    final minutes = hour * 60 + (roundDown ? -margin : margin);
    return DateTime(
      day.year,
      day.month,
      day.day,
      0,
      roundDown ? minutes.floor() : minutes.ceil(),
    );
  }

  final fajr = at(hours.fajr);
  return PrayerSchedule(
    city: city,
    day: day,
    times: {
      PrayerTime.imsak: fajr.subtract(const Duration(minutes: 10)),
      PrayerTime.fajr: fajr,
      PrayerTime.sunrise: at(hours.sunrise, roundDown: true),
      PrayerTime.dhuha: at(hours.dhuha),
      PrayerTime.dhuhr: at(hours.dhuhr, margin: 3),
      PrayerTime.asr: at(hours.asr),
      PrayerTime.maghrib: at(hours.sunset),
      PrayerTime.isha: at(hours.isha),
    },
  );
}

/// Local clock hours of the sun events on one day.
class _SunHours {
  _SunHours(this.position, this.day)
    : _timeZone = DateTime(day.year, day.month, day.day, 12)
              .timeZoneOffset
              .inMinutes /
          60,
      _julianDay = _julian(day.year, day.month, day.day) -
          position.longitude / (15 * 24);

  final PrayerPosition position;
  final DateTime day;
  final double _timeZone;
  final double _julianDay;

  static const _fajrAngle = 20.0;
  static const _ishaAngle = 18.0;
  static const _dhuhaAngle = 4.5;

  /// Refraction and the sun's radius (0.83°) plus a little to stay on the
  /// late side for Maghrib, as Kemenag's tables do.
  static const _horizon = 0.9;

  late double fajr, sunrise, dhuha, dhuhr, asr, sunset, isha;

  _SunHours compute() {
    final horizon =
        _horizon + 0.0347 * math.sqrt(math.max(0, position.altitude));
    // Rough guesses, then refine twice with the sun where those land.
    fajr = 5;
    sunrise = 6;
    dhuha = 6.5;
    dhuhr = 12;
    asr = 13;
    sunset = 18;
    isha = 18;
    for (var i = 0; i < 2; i++) {
      final f = _sunAngleTime(_fajrAngle, fajr / 24, morning: true);
      final r = _sunAngleTime(horizon, sunrise / 24, morning: true);
      final d = _sunAngleTime(-_dhuhaAngle, dhuha / 24, morning: true);
      final z = _midDay(dhuhr / 24);
      final a = _asrTime(asr / 24);
      final s = _sunAngleTime(horizon, sunset / 24, morning: false);
      final n = _sunAngleTime(_ishaAngle, isha / 24, morning: false);
      fajr = f;
      sunrise = r;
      dhuha = d;
      dhuhr = z;
      asr = a;
      sunset = s;
      isha = n;
    }
    if (sunrise.isNaN || sunset.isNaN || asr.isNaN || dhuha.isNaN) {
      throw StateError(
        'The sun does not rise and set at ${position.latitude} on $day',
      );
    }
    final night = 24 - (sunset - sunrise);
    if (fajr.isNaN) fajr = sunrise - night / 7;
    if (isha.isNaN) isha = sunset + night / 7;

    final shift = _timeZone - position.longitude / 15;
    fajr += shift;
    sunrise += shift;
    dhuha += shift;
    dhuhr += shift;
    asr += shift;
    sunset += shift;
    isha += shift;
    return this;
  }

  /// Sun's declination and the equation of time (hours) at [dayFraction].
  (double, double) _sun(double dayFraction) {
    final d = _julianDay + dayFraction - 2451545.0;
    final g = _fix(357.529 + 0.98560028 * d, 360);
    final q = _fix(280.459 + 0.98564736 * d, 360);
    final l = _fix(q + 1.915 * _sin(g) + 0.020 * _sin(2 * g), 360);
    final e = 23.439 - 0.00000036 * d;
    final ra = _atan2(_cos(e) * _sin(l), _cos(l)) / 15;
    final declination = _asin(_sin(e) * _sin(l));
    final equation = q / 15 - _fix(ra, 24);
    return (declination, equation);
  }

  double _midDay(double dayFraction) => _fix(12 - _sun(dayFraction).$2, 24);

  /// When the sun is [angle] degrees below the horizon, before or after
  /// noon. NaN when it never gets there that day.
  double _sunAngleTime(
    double angle,
    double dayFraction, {
    required bool morning,
  }) {
    final declination = _sun(dayFraction).$1;
    final lat = position.latitude;
    final cosHour =
        (-_sin(angle) - _sin(declination) * _sin(lat)) /
        (_cos(declination) * _cos(lat));
    if (cosHour < -1 || cosHour > 1) return double.nan;
    final hours = _acos(cosHour) / 15;
    final noon = _midDay(dayFraction);
    return morning ? noon - hours : noon + hours;
  }

  /// Ashar: a shadow as long as its object plus its noon shadow.
  double _asrTime(double dayFraction) {
    final declination = _sun(dayFraction).$1;
    final angle = -_atan(
      1 / (1 + _tan((position.latitude - declination).abs())),
    );
    return _sunAngleTime(angle, dayFraction, morning: false);
  }

  static double _julian(int year, int month, int day) {
    if (month <= 2) {
      year -= 1;
      month += 12;
    }
    final a = year ~/ 100;
    final b = 2 - a + a ~/ 4;
    return (365.25 * (year + 4716)).floorToDouble() +
        (30.6001 * (month + 1)).floorToDouble() +
        day +
        b -
        1524.5;
  }
}

const _degree = math.pi / 180;
double _sin(double d) => math.sin(d * _degree);
double _cos(double d) => math.cos(d * _degree);
double _tan(double d) => math.tan(d * _degree);
double _asin(double x) => math.asin(x) / _degree;
double _acos(double x) => math.acos(x) / _degree;
double _atan(double x) => math.atan(x) / _degree;
double _atan2(double y, double x) => math.atan2(y, x) / _degree;
double _fix(double a, double b) {
  final r = a % b;
  return r < 0 ? r + b : r;
}
