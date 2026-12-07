import 'dart:io' show Platform;

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'local_notifications.dart';
import 'missed_notifications.dart';

/// One time a daily reminder rings, as the phone books it.
@immutable
class BookedReminder {
  const BookedReminder({
    required this.id,
    required this.at,
    required this.title,
    required this.body,
    required this.target,
  });

  final int id;
  final DateTime at;
  final String title;
  final String body;

  /// Where it opens: `home`, `dashboard` or `race`.
  final String target;
}

/// The admins' daily reminders ("Good morning, check the dashboard"), booked
/// on the phone itself like the adzan.
///
/// Only on iPhones that can't get pushes yet: Apple push (APNs) needs the
/// company's Apple developer account. Android phones get the same reminders
/// as pushes, with the race numbers of that minute. Here the words are filled
/// when the app last opened, and a week is booked each time.
///
/// Once APNs is set up the iPhone gets a push token too, and the server sends
/// it the reminders as pushes; what was booked here is then cancelled, so
/// nothing rings twice.
class DailyReminders {
  DailyReminders({
    required this.fetch,
    LocalNotifications? notifications,
    bool? enabled,
    Future<bool> Function()? pushReady,
  }) : _notifications = notifications ?? LocalNotifications.instance,
       _enabled = enabled ?? (!kIsWeb && Platform.isIOS),
       _pushReady = pushReady ?? MissedNotifications.isPushReady;

  /// `GET /api/reminders`.
  final Future<Object?> Function() fetch;

  /// Whether the server pushes to this phone; read from what PushService saved.
  final Future<bool> Function() _pushReady;
  final LocalNotifications _notifications;
  final bool _enabled;

  static const firstId = 2000;
  static const lastId = 2999;
  static const _askedKey = 'reminders.asked';

  /// Reads the server's list into the times to book, soonest first, skipping
  /// the ones already past.
  static List<BookedReminder> parse(Object? json, DateTime now) {
    final items = (json is Map ? json['data'] : null) as List? ?? const [];
    final times = <(DateTime, Map)>[];
    for (final item in items.whereType<Map>()) {
      for (final at in item['at'] as List? ?? const []) {
        final time = DateTime.tryParse('$at');
        if (time != null && time.isAfter(now)) times.add((time, item));
      }
    }
    times.sort((a, b) => a.$1.compareTo(b.$1));
    return [
      for (final (i, (at, item)) in times.indexed)
        if (firstId + i <= lastId)
          BookedReminder(
            id: firstId + i,
            at: at,
            title: '${item['title'] ?? ''}',
            body: '${item['body'] ?? ''}',
            target: '${item['target'] ?? 'home'}',
          ),
    ];
  }

  /// Replaces what was booked with the server's current list. Keeps the old
  /// bookings when the server can't be reached.
  Future<void> sync() async {
    if (!_enabled) return;
    if (await _pushReady()) {
      if (await _notifications.init()) await clear();
      return;
    }
    final List<BookedReminder> booked;
    try {
      booked = parse(await fetch(), DateTime.now());
    } catch (error) {
      debugPrint('Daily reminders not refreshed: $error');
      return;
    }
    if (!await _notifications.init()) return;

    final prefs = await SharedPreferences.getInstance();
    if (booked.isNotEmpty && prefs.getBool(_askedKey) != true) {
      await prefs.setBool(_askedKey, true);
      await _notifications.requestPermissions();
    }
    await clear();
    for (final r in booked) {
      await _notifications.scheduleReminder(
        id: r.id,
        at: r.at,
        title: r.title,
        body: r.body,
        payload: r.target,
      );
    }
  }

  /// Cancels every booked reminder (on sign-out).
  Future<void> clear() =>
      _notifications.cancelWhere((id) => id >= firstId && id <= lastId);
}
