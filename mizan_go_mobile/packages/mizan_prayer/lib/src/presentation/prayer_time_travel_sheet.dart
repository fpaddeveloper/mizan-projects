import 'package:flutter/material.dart';

import '../domain/prayer_models.dart';
import 'prayer_card_data.dart' show formatTime;

/// Result of [showTimeTravelSheet]: a time to preview, or `null` time to go
/// back to the real clock.
class TimeTravel {
  const TimeTravel(this.time);

  final DateTime? time;
}

/// Debug-only sheet to preview the prayer card at another time of day.
Future<TimeTravel?> showTimeTravelSheet({
  required BuildContext context,
  required DateTime now,
  PrayerSchedule? schedule,
}) {
  DateTime today(int h, int m) => DateTime(now.year, now.month, now.day, h, m);
  final presets = <(String, DateTime)>[
    ('Night · 02:00', today(2, 0)),
    if (schedule != null)
      for (final time in PrayerTime.values.where((t) => t.isPrayer))
        (
          '1 min before ${time.label} · '
              '${formatTime(schedule[time].subtract(const Duration(minutes: 1)))}',
          schedule[time].subtract(const Duration(minutes: 1)),
        ),
    ('Morning · 08:00', today(8, 0)),
    ('Afternoon · 15:30', today(15, 30)),
    ('Evening · 18:30', today(18, 30)),
    ('Night · 21:00', today(21, 0)),
  ];

  const page = 20.0;
  return showModalBottomSheet<TimeTravel>(
    context: context,
    isScrollControlled: true,
    builder: (context) {
      final text = Theme.of(context).textTheme;
      final primary = Theme.of(context).colorScheme.primary;
      return SafeArea(
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxHeight: MediaQuery.sizeOf(context).height * 0.8,
          ),
          child: ListView(
            shrinkWrap: true,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(page, 0, page, 4),
                child: Text('Preview another time', style: text.titleLarge),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(page, 0, page, 8),
                child: Text(
                  'Debug builds only. The clock keeps running from the time '
                  'you pick.',
                  style: text.bodySmall,
                ),
              ),
              ListTile(
                leading: const Icon(Icons.schedule_rounded),
                title: Text('Pick a time…', style: text.bodyLarge),
                onTap: () async {
                  final picked = await showTimePicker(
                    context: context,
                    initialTime: TimeOfDay.fromDateTime(now),
                    builder: (context, child) => MediaQuery(
                      data: MediaQuery.of(
                        context,
                      ).copyWith(alwaysUse24HourFormat: true),
                      child: child!,
                    ),
                  );
                  if (picked != null && context.mounted) {
                    Navigator.of(
                      context,
                    ).pop(TimeTravel(today(picked.hour, picked.minute)));
                  }
                },
              ),
              for (final (label, time) in presets)
                ListTile(
                  leading: const Icon(Icons.fast_forward_rounded),
                  title: Text(label, style: text.bodyLarge),
                  onTap: () => Navigator.of(context).pop(TimeTravel(time)),
                ),
              ListTile(
                leading: Icon(Icons.restore_rounded, color: primary),
                title: Text(
                  'Back to real time',
                  style: text.bodyLarge?.copyWith(color: primary),
                ),
                onTap: () => Navigator.of(context).pop(const TimeTravel(null)),
              ),
            ],
          ),
        ),
      );
    },
  );
}
