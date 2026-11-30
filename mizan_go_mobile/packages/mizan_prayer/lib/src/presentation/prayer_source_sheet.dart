import 'package:flutter/material.dart';

import '../domain/prayer_models.dart';
import '../mizan_prayer_config.dart';

/// What the user chose in the source sheet.
enum PrayerSourceAction {
  /// Open the Kemenag city list.
  changeCity,

  /// Drop the hand-picked city and follow the location again.
  followLocation,
}

/// Bottom sheet saying whether [choice]'s times are Kemenag's own or
/// calculated from the coordinates, with a way to pick a Kemenag city.
Future<PrayerSourceAction?> showPrayerSourceSheet({
  required BuildContext context,
  required PrayerChoice choice,
}) => showModalBottomSheet<PrayerSourceAction>(
  context: context,
  // As tall as its content, not capped at half the screen: in landscape
  // that half is too short, and the rest scrolls.
  isScrollControlled: true,
  useSafeArea: true,
  builder: (context) => _PrayerSourceSheet(choice: choice),
);

class _PrayerSourceSheet extends StatelessWidget {
  const _PrayerSourceSheet({required this.choice});

  final PrayerChoice choice;

  @override
  Widget build(BuildContext context) {
    final texts = MizanPrayer.texts;
    final text = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;
    final city = choice.city;
    final calculated = city.isCalculated;
    final (icon, heading, body) = calculated
        ? (
            Icons.my_location_rounded,
            texts.sourceCalculated,
            texts.sourceCalculatedBody(city.displayName),
          )
        : (
            Icons.verified_outlined,
            texts.sourceKemenag,
            choice.manual
                ? texts.sourceManualBody(city.displayName)
                : texts.sourceKemenagBody(city.displayName),
          );
    void pop(PrayerSourceAction action) => Navigator.of(context).pop(action);
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(texts.sourceTitle, style: text.titleLarge),
            const SizedBox(height: 16),
            Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: MizanPrayer.style.selectedFill,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(icon, size: 22, color: scheme.primary),
                ),
                const SizedBox(width: 12),
                Expanded(child: Text(heading, style: text.titleMedium)),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              body,
              style: text.bodyMedium?.copyWith(
                color: scheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: () => pop(PrayerSourceAction.changeCity),
              child: Text(
                calculated ? texts.chooseKemenagCity : texts.changeCity,
              ),
            ),
            if (choice.manual) ...[
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: () => pop(PrayerSourceAction.followLocation),
                child: Text(texts.followLocation),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
