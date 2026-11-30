import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../domain/prayer_models.dart';
import '../mizan_prayer_config.dart';
import 'adzan_notifier.dart';

/// Rings the adzan at each of the five daily prayers, for people whose
/// religion has the adzan on (set by the admins) and who haven't turned it
/// off themselves.
///
/// The phone plays it from a scheduled notification, so it rings with the
/// app closed. A week is booked ahead each time the schedule loads; iOS
/// keeps at most 64 pending notifications, and 7 × 5 stays well under.
///
/// Rings through [notifications], else [MizanPrayer.adzanNotifier]; with
/// neither, nothing is booked.
class AdzanAlarms {
  AdzanAlarms({AdzanNotifier? notifications, this.daysAhead = 7})
    : _own = notifications;

  final AdzanNotifier? _own;

  /// How many days are booked ahead, today included.
  final int daysAhead;

  AdzanNotifier? get _notifications => _own ?? MizanPrayer.adzanNotifier;

  static const _bookedKey = 'adzan.booked';
  static const _askedKey = 'adzan.asked';
  static const _enabledKey = 'adzan.enabled';
  static const _allowedKey = 'adzan.allowed';
  static const _firstId = 1000;
  static const _lastId = 1999;

  /// Whether the user wants the adzan (on unless they turned it off).
  Future<bool> enabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_enabledKey) ?? true;
  }

  /// Turns the adzan on or off. Off cancels everything already booked; on
  /// forgets the last booking so the next [book] schedules afresh.
  Future<void> setEnabled(bool on) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_enabledKey, on);
    await prefs.remove(_bookedKey);
    if (!on) await _cancelAll();
  }

  /// Whether the user's religion has the adzan; off until it's known.
  Future<bool> allowed() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_allowedKey) ?? false;
  }

  /// Follows the user's religion. Returns whether this changed anything;
  /// becoming not allowed cancels everything already booked.
  Future<bool> setAllowed(bool allowed) async {
    final prefs = await SharedPreferences.getInstance();
    if ((prefs.getBool(_allowedKey) ?? false) == allowed) return false;
    await prefs.setBool(_allowedKey, allowed);
    await prefs.remove(_bookedKey);
    if (!allowed) await _cancelAll();
    return true;
  }

  Future<void> _cancelAll() async =>
      _notifications?.cancelWhere((id) => id >= _firstId && id <= _lastId);

  /// Books the adzan for [days] (today first), replacing earlier bookings.
  ///
  /// Skips the work when the adzan is off or not for the user's religion,
  /// or when the same city, starting
  /// day and alarm mode were already booked.
  Future<void> book(List<PrayerSchedule> days, DateTime now) async {
    final notifications = _notifications;
    if (days.isEmpty || notifications == null) return;
    if (!await notifications.init()) return;
    final prefs = await SharedPreferences.getInstance();
    if (!(prefs.getBool(_allowedKey) ?? false)) return;
    if (!(prefs.getBool(_enabledKey) ?? true)) return;

    if (prefs.getBool(_askedKey) != true) {
      await prefs.setBool(_askedKey, true);
      await notifications.requestPermissions();
    }
    final exact = await notifications.canRingExactly();

    final first = days.first;
    final stamp =
        '${first.city.id}|${first.day.toIso8601String()}|'
        '${days.length}|$exact';
    if (prefs.getString(_bookedKey) == stamp) return;

    await _cancelAll();
    for (final (dayIndex, schedule) in days.indexed) {
      for (final time in PrayerTime.values.where((t) => t.isPrayer)) {
        final at = schedule[time];
        if (!at.isAfter(now)) continue;
        await notifications.scheduleAdzan(
          id: _firstId + dayIndex * 10 + time.index,
          at: at,
          title: time.label,
          body: MizanPrayer.texts.itsTime(
            time.label,
            schedule.city.displayName,
          ),
          exact: exact,
        );
      }
    }
    await prefs.setString(_bookedKey, stamp);
    debugPrint('Adzan booked for ${days.length} days in ${first.city.name}');
  }
}
