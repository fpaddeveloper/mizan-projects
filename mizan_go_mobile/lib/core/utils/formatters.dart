import 'dart:async';

import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

import '../l10n/app_locale.dart';

/// Short Rupiah amount in the app's language: `Rp 98.7M`, `Rp 48B`,
/// `Rp 1.2T`; in Indonesian `Rp 98,7 jt`, `Rp 48 M`, `Rp 1,2 T`.
String formatRupiahCompact(num amount) {
  final t = AppLocale.instance.strings;
  final abs = amount.abs();
  final (double value, String unit) = switch (abs) {
    >= 1e12 => (amount / 1e12, t.rupiahTrillion),
    >= 1e9 => (amount / 1e9, t.rupiahBillion),
    >= 1e6 => (amount / 1e6, t.rupiahMillion),
    >= 1e3 => (amount / 1e3, t.rupiahThousand),
    _ => (amount.toDouble(), ''),
  };
  final number = _trimDecimal(value).replaceFirst('.', t.decimalSeparator);
  return 'Rp $number$unit';
}

/// `Thu, 5 Nov`; `Kam, 5 Nov` in Indonesian.
String formatShortDate(DateTime date) =>
    DateFormat('EEE, d MMM', _language).format(date);

/// `13:00`.
String formatTime(DateTime date) =>
    '${date.hour.toString().padLeft(2, '0')}:${date.minute.toString().padLeft(2, '0')}';

/// [date] as a wall-clock time in WIB (UTC+7, no daylight saving), whatever
/// the phone's own time zone is. Dashboard maintenance runs on WIB.
DateTime toWib(DateTime date) => date.toUtc().add(const Duration(hours: 7));

/// `06:00 WIB`, or `Thu, 5 Nov 06:00 WIB` when [withDay].
String formatWib(DateTime date, {bool withDay = false}) {
  final wib = toWib(date);
  final time = '${formatTime(wib)} WIB';
  return withDay ? '${formatShortDate(wib)} $time' : time;
}

/// `Nov`; `Agu` for August in Indonesian.
String monthShort(int month) =>
    DateFormat('MMM', _language).format(DateTime(2000, month));

/// `Thu, 5 Nov 2026`; `Kam, 5 Nov 2026` in Indonesian.
String formatDayDate(DateTime date) =>
    DateFormat('EEE, d MMM y', _language).format(date);

/// Day and month names follow the app's language.
String get _language {
  if (!_dateNamesReady) {
    _dateNamesReady = true;
    // Loads the names of every language at once; the Future is already done
    unawaited(initializeDateFormatting());
  }
  final code = AppLocale.instance.current.languageCode;
  // A language added in the admin may have no day and month names here
  return DateFormat.localeExists(code) ? code : AppLocale.fallback.languageCode;
}

bool _dateNamesReady = false;

String _trimDecimal(double value) {
  if (value.abs() >= 100 || value == value.roundToDouble()) {
    return value.toStringAsFixed(0);
  }
  return value.toStringAsFixed(1);
}
