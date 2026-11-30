import 'dart:math' as math;

import 'package:flutter/foundation.dart';

import '../mizan_prayer_config.dart';

/// The eight daily times from the Kemenag schedule, in order.
enum PrayerTime {
  imsak('imsak'),
  fajr('subuh'),
  sunrise('terbit'),
  dhuha('dhuha'),
  dhuhr('dzuhur'),
  asr('ashar'),
  maghrib('maghrib'),
  isha('isya');

  const PrayerTime(this.apiKey);

  /// Name in the current language.
  String get label => switch (this) {
    imsak => MizanPrayer.texts.imsak,
    fajr => MizanPrayer.texts.fajr,
    sunrise => MizanPrayer.texts.sunrise,
    dhuha => MizanPrayer.texts.dhuha,
    dhuhr => MizanPrayer.texts.dhuhr,
    asr => MizanPrayer.texts.asr,
    maghrib => MizanPrayer.texts.maghrib,
    isha => MizanPrayer.texts.isha,
  };

  /// Field name in the myquran.com response.
  final String apiKey;

  /// The five obligatory prayers (not Imsak, Sunrise or Dhuha).
  bool get isPrayer => switch (this) {
    fajr || dhuhr || asr || maghrib || isha => true,
    _ => false,
  };
}

/// Where the phone is.
@immutable
class PrayerPosition {
  /// A position on the earth; [altitude] in meters above sea level.
  const PrayerPosition(this.latitude, this.longitude, {this.altitude = 0});

  factory PrayerPosition.fromJson(Map<String, Object?> json) => PrayerPosition(
    (json['lat']! as num).toDouble(),
    (json['lng']! as num).toDouble(),
    altitude: (json['alt'] as num?)?.toDouble() ?? 0,
  );

  final double latitude;
  final double longitude;
  final double altitude;

  Map<String, double> toJson() => {
    'lat': latitude,
    'lng': longitude,
    if (altitude != 0) 'alt': altitude,
  };

  /// Distance to [other] in kilometers, along the earth's surface.
  double kmTo(PrayerPosition other) {
    const radius = 6371.0;
    double rad(double deg) => deg * math.pi / 180;
    final dLat = rad(other.latitude - latitude);
    final dLng = rad(other.longitude - longitude);
    final a =
        math.pow(math.sin(dLat / 2), 2) +
        math.cos(rad(latitude)) *
            math.cos(rad(other.latitude)) *
            math.pow(math.sin(dLng / 2), 2);
    return 2 * radius * math.asin(math.sqrt(a));
  }
}

/// Where the prayer times are for: a regency or city ("kabupaten/kota") in
/// the Kemenag list of myquran.com, or a spot whose times are calculated
/// from its [position] when no city in that list matches it.
@immutable
class PrayerCity {
  /// A city in the Kemenag list.
  const PrayerCity({required this.id, required this.name}) : position = null;

  /// A spot with no matching Kemenag city, named [name] by the phone's
  /// geocoder (empty when it gave none).
  PrayerCity.calculated(PrayerPosition this.position, {this.name = ''})
    : id =
          'gps:${position.latitude.toStringAsFixed(2)},'
          '${position.longitude.toStringAsFixed(2)}';

  factory PrayerCity.fromJson(Map<String, Object?> json) {
    final position = json['position'];
    if (position is Map) {
      return PrayerCity.calculated(
        PrayerPosition.fromJson(position.cast()),
        name: json['lokasi'] as String? ?? '',
      );
    }
    return PrayerCity(
      id: json['id']! as String,
      name: json['lokasi']! as String,
    );
  }

  /// The myquran.com id, or `gps:<lat>,<lng>` (to about 1 km) for a
  /// calculated spot.
  final String id;

  /// As the API writes it, e.g. "KOTA BANDUNG", "KAB. BANDUNG BARAT".
  final String name;

  /// Set when the times are calculated here instead of taken from Kemenag.
  final PrayerPosition? position;

  /// Whether the times are calculated rather than Kemenag's own.
  bool get isCalculated => position != null;

  /// "Kota Bandung", "Kab. Bandung Barat".
  String get displayName => name.trim().isEmpty
      ? MizanPrayer.texts.yourLocation
      : name
            .toLowerCase()
            .split(' ')
            .map((w) => w.isEmpty ? w : w[0].toUpperCase() + w.substring(1))
            .join(' ');

  Map<String, Object> toJson() => {
    'id': id,
    'lokasi': name,
    if (position case final position?) 'position': position.toJson(),
  };

  @override
  bool operator ==(Object other) => other is PrayerCity && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

/// The city the prayer times are for, and how it was chosen.
@immutable
class PrayerChoice {
  /// [city], picked by the user when [manual], else found from the phone's
  /// location; [at] is where the phone was then.
  const PrayerChoice({required this.city, required this.manual, this.at});

  factory PrayerChoice.fromJson(Map<String, Object?> json) => PrayerChoice(
    city: PrayerCity.fromJson((json['city']! as Map).cast()),
    manual: json['manual'] == true,
    at: switch (json['at']) {
      final Map at => PrayerPosition.fromJson(at.cast()),
      _ => null,
    },
  );

  final PrayerCity city;

  /// Picked from the city list rather than found from the location.
  final bool manual;

  /// Where the phone was when [city] was chosen. `null` means the place
  /// still has to be looked up (location or the city search wasn't
  /// available then).
  final PrayerPosition? at;

  Map<String, Object> toJson() => {
    'city': city.toJson(),
    'manual': manual,
    if (at case final at?) 'at': at.toJson(),
  };
}

/// One day of prayer times for a city.
@immutable
class PrayerSchedule {
  const PrayerSchedule({
    required this.city,
    required this.day,
    required this.times,
  });

  final PrayerCity city;

  /// Midnight of the scheduled day (local time).
  final DateTime day;
  final Map<PrayerTime, DateTime> times;

  DateTime operator [](PrayerTime time) => times[time]!;

  /// Same times shifted to the next day, used after Isha until the next
  /// schedule is loaded.
  PrayerSchedule nextDay() => PrayerSchedule(
    city: city,
    day: day.add(const Duration(days: 1)),
    times: times.map((k, v) => MapEntry(k, v.add(const Duration(days: 1)))),
  );
}
