import 'package:flutter/foundation.dart';

import '../l10n/l10n.dart';

/// A text in several languages, keyed by language code (`en`, `id`, …).
/// Admins write these on the server; any language may be missing or empty.
@immutable
class LocalizedText {
  const LocalizedText(this.texts);

  /// `{"en": "…", "id": "…"}`, or a plain string for every language.
  factory LocalizedText.fromJson(Object? json) {
    if (json is Map) {
      return LocalizedText({
        for (final e in json.entries)
          if (e.value is String) '${e.key}': e.value as String,
      });
    }
    return LocalizedText.same(json as String? ?? '');
  }

  /// The same text whatever the language, e.g. what the user typed.
  factory LocalizedText.same(String text) => LocalizedText({'': text});

  /// One of the app's own texts, in every language the app has.
  factory LocalizedText.app(String Function(AppLocalizations t) pick) =>
      LocalizedText({
        for (final l in AppLocale.supported)
          l.languageCode: pick(AppLocale.instance.stringsFor(l)),
      });

  final Map<String, String> texts;

  /// The text in [languageCode]; else English; else any text there is.
  String of(String languageCode) {
    for (final code in [languageCode, AppLocale.fallback.languageCode, '']) {
      final text = texts[code];
      if (text != null && text.isNotEmpty) return text;
    }
    return texts.values.where((t) => t.isNotEmpty).firstOrNull ?? '';
  }

  /// The text in the app's current language.
  String get now => of(AppLocale.instance.current.languageCode);
}
