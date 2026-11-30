import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/mizan_prayer.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fakes.dart';

void main() {
  setUpAll(() => MizanPrayer.configure(texts: () => const PrayerTextsEn()));
  setUp(() => SharedPreferences.setMockInitialValues({}));

  final now = DateTime(2026, 11, 20, 12);
  final days = [
    for (var i = 0; i < 2; i++) jakartaSchedule(now.add(Duration(days: i))),
  ];

  test(
    'books the five prayers still ahead, only when the religion has it',
    () async {
      final notifier = FakeNotifier();
      final alarms = AdzanAlarms(notifications: notifier);

      await alarms.book(days, now);
      expect(notifier.booked, isEmpty);

      await alarms.setAllowed(true);
      await alarms.book(days, now);
      // Today after noon: Asr, Maghrib, Isha. Tomorrow: all five.
      expect(notifier.booked, hasLength(3 + 5));
      expect(
        notifier.booked.values.first.body,
        "It's time for Asr · Kota Jakarta",
      );
    },
  );

  test('turning it off cancels everything', () async {
    final notifier = FakeNotifier();
    final alarms = AdzanAlarms(notifications: notifier);
    await alarms.setAllowed(true);
    await alarms.book(days, now);

    await alarms.setEnabled(false);
    expect(notifier.booked, isEmpty);
  });

  test('without a notifier nothing is booked', () async {
    final alarms = AdzanAlarms();
    await alarms.setAllowed(true);
    await alarms.book(days, now);
  });
}
