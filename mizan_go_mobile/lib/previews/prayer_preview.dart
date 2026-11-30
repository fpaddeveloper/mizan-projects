import 'package:flutter/material.dart';
import 'package:flutter/widget_previews.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

import '../core/theme/app_dimens.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Prayer card',
  group: 'Prayer',
  size: Size(393, 420),
  wrapper: phoneFrame,
)
Widget prayerCardPreview() => Fresh(
  () => Scaffold(
    body: SafeArea(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.page),
        child: PrayerCard(repository: fakePrayers(), clock: previewClock),
      ),
    ),
  ),
);

/// The time the card thinks it is. Move it to see the other prayers come
/// up next, such as `DateTime(2026, 11, 20, 17, 50)` for Maghrib.
DateTime previewClock() => DateTime(2026, 11, 20, 11, 30);

/// Today's times in the city, as the Kemenag schedule gives them.
Map<PrayerTime, String> get prayerTimes => {
  PrayerTime.imsak: '04:01',
  PrayerTime.fajr: '04:11',
  PrayerTime.sunrise: '05:30',
  PrayerTime.dhuha: '05:58',
  PrayerTime.dhuhr: '11:44',
  PrayerTime.asr: '15:08',
  PrayerTime.maghrib: '17:57',
  PrayerTime.isha: '19:10',
};

const jakarta = PrayerCity(id: '1301', name: 'KOTA JAKARTA');

/// The prayer times without the location or the myQuran API.
PrayerRepository fakePrayers() => _FakePrayers();

class _FakePrayers extends PrayerRepository {
  _FakePrayers() : super(api: _FakeMyQuran());

  @override
  Future<PrayerChoice?> followLocation({
    required bool ask,
    bool force = false,
  }) async => const PrayerChoice(city: jakarta, manual: false);

  @override
  Future<PrayerChoice> choose(PrayerCity city) async =>
      PrayerChoice(city: city, manual: true);

  @override
  Future<void> bookAdzan(PrayerSchedule today) async {}

  @override
  Future<void> setAdzanEnabled(bool on) async {}

  @override
  Future<void> setAdzanAllowed(bool allowed) async {}
}

class _FakeMyQuran extends MyQuranApi {
  static const _cities = [
    jakarta,
    PrayerCity(id: '1219', name: 'KOTA BANDUNG'),
    PrayerCity(id: '1638', name: 'KOTA SURABAYA'),
    PrayerCity(id: '1107', name: 'KOTA MEDAN'),
  ];

  @override
  Future<List<PrayerCity>> searchCities(String keyword) async => [
    for (final c in _cities)
      if (c.name.toLowerCase().contains(keyword.toLowerCase())) c,
  ];

  @override
  Future<List<PrayerCity>> allCities() async => _cities;

  @override
  Future<PrayerSchedule> schedule(PrayerCity city, DateTime date) async {
    final day = DateTime(date.year, date.month, date.day);
    return PrayerSchedule(
      city: city,
      day: day,
      times: {
        for (final MapEntry(key: time, value: hhmm) in prayerTimes.entries)
          time: day.add(
            Duration(
              hours: int.parse(hhmm.split(':')[0]),
              minutes: int.parse(hhmm.split(':')[1]),
            ),
          ),
      },
    );
  }
}
