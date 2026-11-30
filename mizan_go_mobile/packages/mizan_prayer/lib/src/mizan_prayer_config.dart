import 'package:flutter/foundation.dart';
import 'package:flutter/painting.dart';

import 'data/adzan_notifier.dart';
import 'l10n/prayer_texts.dart';

/// App-wide setup of the prayer feature. Call [configure] once in `main`,
/// before `runApp`.
abstract final class MizanPrayer {
  static PrayerTexts Function() _texts = PrayerTexts.forDevice;

  /// The texts in the current language.
  static PrayerTexts get texts => _texts();

  /// Rings the adzan; `null` (the default) never books it.
  static AdzanNotifier? adzanNotifier;

  /// Colors of the card and the city list.
  static PrayerStyle style = const PrayerStyle();

  /// Font asset used when the Rive card's own font can't be downloaded,
  /// e.g. `assets/fonts/inter/Inter-Medium.ttf`. `null` leaves Rive's default.
  static String? fallbackFont;

  /// Widget tests run without the native Rive library; they turn this off
  /// and get an empty box instead of the card.
  static bool riveEnabled = true;

  /// Sets what the app provides. Leaves out what isn't passed.
  static void configure({
    PrayerTexts Function()? texts,
    AdzanNotifier? adzanNotifier,
    PrayerStyle? style,
    String? fallbackFont,
  }) {
    if (texts != null) _texts = texts;
    if (adzanNotifier != null) MizanPrayer.adzanNotifier = adzanNotifier;
    if (style != null) MizanPrayer.style = style;
    if (fallbackFont != null) MizanPrayer.fallbackFont = fallbackFont;
  }
}

/// Colors of the prayer feature. Defaults are Mizan's.
@immutable
class PrayerStyle {
  /// Colors of the prayer feature.
  const PrayerStyle({
    this.slotInk = const Color(0xFFFFFFFF),
    this.activeSlotInk = const Color(0xFF0B1F44),
    this.selectedFill = const Color(0xFFE6EEFF),
    this.fieldFill = const Color(0xFFF3F6FB),
    this.faintInk = const Color(0xFFA3ACBF),
    this.fieldRadius = 12,
  });

  /// Text of a prayer pill on the sky.
  final Color slotInk;

  /// Text of the next prayer's (white) pill.
  final Color activeSlotInk;

  /// Background of the selected city in the list.
  final Color selectedFill;

  /// Background of the city search field.
  final Color fieldFill;

  /// Hints and placeholder text.
  final Color faintInk;

  /// Corner radius of the search field.
  final double fieldRadius;
}
