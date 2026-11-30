import 'package:flutter/foundation.dart';

import '../domain/prayer_models.dart';
import '../mizan_prayer_config.dart';

/// Sky look of the Rive card. The index is the `phase` number in the
/// "PrayerCard" view model.
enum SkyPhase { night, fajr, morning, dhuhr, asr, maghrib }

/// One pill in the card.
@immutable
class PrayerSlotData {
  const PrayerSlotData({
    required this.name,
    required this.time,
    this.active = false,
    this.pulse = false,
  });

  final String name;
  final String time;

  /// The next prayer; drawn as a white pill.
  final bool active;

  /// Glowing halo around the pill.
  final bool pulse;

  @override
  bool operator ==(Object other) =>
      other is PrayerSlotData &&
      other.name == name &&
      other.time == time &&
      other.active == active &&
      other.pulse == pulse;

  @override
  int get hashCode => Object.hash(name, time, active, pulse);
}

/// Everything the "Prayer Card" artboard shows at one moment.
@immutable
class PrayerCardData {
  const PrayerCardData({
    required this.location,
    required this.nextLabel,
    required this.nextName,
    required this.nextTime,
    required this.countdown,
    required this.phase,
    required this.slots,
  });

  /// Card shown before a schedule is available.
  factory PrayerCardData.placeholder({
    required DateTime now,
    required String location,
    required String message,
  }) => PrayerCardData(
    location: location,
    nextLabel: MizanPrayer.texts.timesLabel,
    nextName: '--:--',
    nextTime: '',
    countdown: message,
    phase: phaseAt(now, null),
    slots: [
      for (final time in _prayers)
        PrayerSlotData(name: time.label, time: '--:--'),
    ],
  );

  /// The card for [schedule] at [now].
  factory PrayerCardData.at(DateTime now, PrayerSchedule schedule) {
    var day = schedule;
    var next = _prayers.where((t) => day[t].isAfter(now)).firstOrNull;
    if (next == null) {
      day = schedule.nextDay();
      next = PrayerTime.fajr;
    }
    final left = day[next].difference(now);
    return PrayerCardData(
      location: schedule.city.displayName,
      nextLabel: MizanPrayer.texts.nextLabel,
      nextName: next.label,
      nextTime: formatTime(day[next]),
      countdown: countdownText(left),
      phase: phaseAt(now, schedule),
      slots: [
        for (final time in _prayers)
          PrayerSlotData(
            name: time.label,
            time: formatTime(schedule[time]),
            active: time == next,
            pulse: time == next,
          ),
      ],
    );
  }

  final String location;
  final String nextLabel;
  final String nextName;
  final String nextTime;
  final String countdown;
  final SkyPhase phase;

  final List<PrayerSlotData> slots;

  @override
  bool operator ==(Object other) =>
      other is PrayerCardData &&
      other.location == location &&
      other.nextLabel == nextLabel &&
      other.nextName == nextName &&
      other.nextTime == nextTime &&
      other.countdown == countdown &&
      other.phase == phase &&
      listEquals(other.slots, slots);

  @override
  int get hashCode =>
      Object.hash(location, nextName, countdown, phase, Object.hashAll(slots));
}

/// The five obligatory prayers shown on the card.
final _prayers = [
  for (final time in PrayerTime.values)
    if (time.isPrayer) time,
];

/// Sky phase at [now]. Without a schedule, rough clock hours are used.
SkyPhase phaseAt(DateTime now, PrayerSchedule? s) {
  if (s == null) {
    return switch (now.hour) {
      < 4 => SkyPhase.night,
      < 6 => SkyPhase.fajr,
      < 11 => SkyPhase.morning,
      < 15 => SkyPhase.dhuhr,
      < 18 => SkyPhase.asr,
      < 19 => SkyPhase.maghrib,
      _ => SkyPhase.night,
    };
  }
  if (now.isBefore(s[PrayerTime.imsak])) return SkyPhase.night;
  if (now.isBefore(s[PrayerTime.sunrise])) return SkyPhase.fajr;
  if (now.isBefore(s[PrayerTime.dhuhr])) return SkyPhase.morning;
  if (now.isBefore(s[PrayerTime.asr])) return SkyPhase.dhuhr;
  if (now.isBefore(s[PrayerTime.maghrib])) return SkyPhase.asr;
  if (now.isBefore(s[PrayerTime.isha])) return SkyPhase.maghrib;
  return SkyPhase.night;
}

/// "in 1h 24m", "in 24m", "in 4m 09s", or "now".
String countdownText(Duration left) {
  final t = MizanPrayer.texts;
  if (left.inSeconds <= 0) return t.now;
  final h = left.inHours;
  final m = left.inMinutes % 60;
  final s = left.inSeconds % 60;
  if (h > 0) return t.inHours(h, m);
  if (left >= const Duration(minutes: 10)) return t.inMinutes(m);
  return t.inSeconds(m, s.toString().padLeft(2, '0'));
}

/// `05:07`.
String formatTime(DateTime date) =>
    '${date.hour.toString().padLeft(2, '0')}:'
    '${date.minute.toString().padLeft(2, '0')}';
