import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../l10n/generated/app_localizations.dart';
import 'app_texts.dart';
import 'app_texts_overlay.g.dart';

/// The language the app speaks: the one picked in Profile, or the phone's
/// own when none was picked (or the phone's is not one the app has).
///
/// Languages come from the `lib/l10n/app_*.arb` files, so adding a file adds
/// the language here and in the Profile picker without code changes, and from
/// the admin ([AppTexts]): a language added there shows in English until its
/// texts are set. Texts set in the admin replace the app's own.
class AppLocale extends ChangeNotifier with WidgetsBindingObserver {
  AppLocale._() {
    AppTexts.instance.addListener(_textsChanged);
  }

  static final instance = AppLocale._();

  static const _key = 'app.locale';

  /// English is the template: every text exists in it.
  static const fallback = Locale('en');

  /// The app's own languages, then those added in the admin that Flutter's
  /// own widgets (dates, OK and Cancel) can speak.
  static List<Locale> get supported => [
    ...AppLocalizations.supportedLocales,
    for (final l in AppTexts.instance.languages)
      if (!_builtIn(l.code) && kMaterialSupportedLanguages.contains(l.code))
        Locale(l.code),
  ];

  static bool _builtIn(String code) =>
      AppLocalizations.supportedLocales.any((l) => l.languageCode == code);

  /// Bumped when the texts change, so the app reloads them.
  int get revision => _revision;
  int _revision = 0;

  final _strings = <String, AppLocalizations>{};

  Locale? _chosen;

  /// The picked language, or null to follow the phone.
  Locale? get chosen => _chosen;

  /// The language in use now.
  Locale get current => _chosen ?? resolve(PlatformDispatcher.instance.locales);

  /// Texts in [current], for code without a `BuildContext` (errors thrown by
  /// services, notifications). Widgets use `context.l10n`.
  AppLocalizations get strings => stringsFor(current);

  /// Texts in [locale]: the admin's where set, else the app's own (English
  /// for a language only the admin has).
  AppLocalizations stringsFor(Locale locale) {
    final code = locale.languageCode;
    return _strings[code] ??= () {
      final builtIn = _builtIn(code);
      final base = lookupAppLocalizations(builtIn ? Locale(code) : fallback);
      final set = AppTexts.instance.of(code);
      final name = AppTexts.instance.languages
          .where((l) => l.code == code)
          .firstOrNull
          ?.name;
      if (builtIn && set.isEmpty) return base;
      return AppTextsOverlay(base, {
        if (!builtIn && name != null) 'languageName': name,
        ...set,
      }, code);
    }();
  }

  void _textsChanged() {
    _strings.clear();
    _revision++;
    // A language removed in the admin can't stay picked
    if (_chosen != null &&
        !supported.any((l) => l.languageCode == _chosen!.languageCode)) {
      _chosen = null;
    }
    notifyListeners();
  }

  /// The first of [preferred] the app has, by language code.
  static Locale resolve(List<Locale> preferred) {
    for (final locale in preferred) {
      for (final s in supported) {
        if (s.languageCode == locale.languageCode) return s;
      }
    }
    return fallback;
  }

  bool _observing = false;

  /// Reads the saved choice and texts, starts following the phone's language
  /// and asks the server for new texts.
  Future<void> load() async {
    if (!_observing) {
      _observing = true;
      WidgetsBinding.instance.addObserver(this);
    }
    // Before the choice: a language added in the admin may be the one picked
    await AppTexts.instance.load();
    _strings.clear();
    unawaited(AppTexts.instance.refresh());
    try {
      final prefs = await SharedPreferences.getInstance();
      final code = prefs.getString(_key);
      final match = supported.where((l) => l.languageCode == code);
      _chosen = match.firstOrNull;
      notifyListeners();
    } catch (error) {
      debugPrint('Language setting unreadable: $error');
    }
  }

  /// Picks [locale]; null follows the phone again.
  Future<void> choose(Locale? locale) async {
    if (locale == _chosen) return;
    _chosen = locale;
    notifyListeners();
    try {
      final prefs = await SharedPreferences.getInstance();
      if (locale == null) {
        await prefs.remove(_key);
      } else {
        await prefs.setString(_key, locale.languageCode);
      }
    } catch (error) {
      debugPrint('Language setting not saved: $error');
    }
  }

  @override
  void didChangeLocales(List<Locale>? locales) {
    if (_chosen == null) notifyListeners();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      unawaited(AppTexts.instance.refresh());
    }
  }
}

/// Gives the app [AppLocale]'s texts, reloading them when they change.
class AppTextsDelegate extends LocalizationsDelegate<AppLocalizations> {
  const AppTextsDelegate(this.revision);

  final int revision;

  @override
  bool isSupported(Locale locale) =>
      AppLocale.supported.any((l) => l.languageCode == locale.languageCode);

  @override
  Future<AppLocalizations> load(Locale locale) =>
      SynchronousFuture(AppLocale.instance.stringsFor(locale));

  @override
  bool shouldReload(AppTextsDelegate old) => old.revision != revision;
}
