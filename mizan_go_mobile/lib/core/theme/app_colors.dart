import 'package:flutter/painting.dart';

/// Brand palette from `ref/color.txt`, plus the podium/chart accents used in
/// the Rive file (`assets/rive/mizan.riv`). Use these instead of raw hex values.
abstract final class AppColors {
  /// The teal of the Mizan logo mark.
  static const brand = Color(0xFF016F80);

  static const primary = Color(0xFF2563EB);
  static const primaryDeep = Color(0xFF1E40AF);
  static const primaryBright = Color(0xFF3B82F6);
  static const primaryGlow = Color(0xFF60A5FA);
  static const primaryLight = Color(0xFF93C5FD);
  static const primarySoft = Color(0xFFE6EEFF);

  static const background = Color(0xFFF3F6FB);
  static const surface = Color(0xFFFFFFFF);
  static const ink = Color(0xFF0F1B33);
  static const inkMuted = Color(0xFF64708A);
  static const inkFaint = Color(0xFFA3ACBF);
  static const line = Color(0xFFE3E8F1);

  static const navyBackground = Color(0xFF062550);
  static const navy = Color(0xFF0B1F44);
  static const teal = Color(0xFF14B8BF);
  static const mint = Color(0xFFDDF6F2);
  static const onDark = Color(0xFFFFFFFF);
  static const onDarkMuted = Color(0xBFFFFFFF);
  static const errorOnDark = Color(0xFFFFB4AB);
  static const fieldBorder = Color(0xFFD5DDEA);
  static const placeholder = Color(0xFF8A94A8);

  static const success = Color(0xFF17B26A);
  static const warning = Color(0xFFB54708);
  static const danger = Color(0xFFD92D20);
  static const dangerText = Color(0xFFB42318);
  static const dangerSoft = Color(0xFFFEF3F2);

  /// Champion gold used by the crown, medal and "01" bar in Rive.
  static const gold = Color(0xFFE9B44C);

  /// Light gold tint on a ranking row the user just jumped to with search.
  static const goldSoft = Color(0xFFFCEFD2);

  /// Line colors for the season trend chart, in rank order (#1, #2, #3, you).
  static const chartSeries = [navy, teal, primary, gold];

  /// Stat boxes in rich text, in turn: (accent, deep tone for text on its tint).
  static const statAccents = [
    (primary, primaryDeep),
    (teal, Color(0xFF0B6E73)),
    (gold, Color(0xFF8A5A00)),
    (success, Color(0xFF067647)),
  ];
}
