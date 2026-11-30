import 'package:flutter/widgets.dart';

import '../../l10n/generated/app_localizations.dart';
import 'app_locale.dart';

export '../../l10n/generated/app_localizations.dart';
export 'app_locale.dart';

extension L10nContext on BuildContext {
  /// The app's texts in the current language: `context.l10n.logIn`.
  ///
  /// Widgets pumped without the app's localizations (most widget tests) get
  /// [AppLocale]'s, so they still find their texts.
  AppLocalizations get l10n =>
      AppLocalizations.of(this) ?? AppLocale.instance.strings;
}

/// The app's texts for code without a `BuildContext`: models, services,
/// notifications. Widgets use `context.l10n` so they rebuild when the
/// language changes.
AppLocalizations get l10nNow => AppLocale.instance.strings;
