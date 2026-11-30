import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../config/app_config.dart';
import '../net/http_json.dart';

/// A language set up in the admin.
typedef AppTextLanguage = ({String code, String name});

/// The app's texts set in the admin (`/api/app/texts`), per language: they
/// show in place of the app's own. Kept on the phone so they are there before
/// the server answers, and asked again when the app opens or comes back.
class AppTexts extends ChangeNotifier {
  AppTexts._();

  static final instance = AppTexts._();

  static const _key = 'app.texts';

  /// Asked at most this often when the app comes back to the front.
  static const refreshEvery = Duration(minutes: 15);

  String? _version;
  List<AppTextLanguage> _languages = const [];
  Map<String, Map<String, String>> _texts = const {};
  DateTime? _askedAt;

  /// Changes whenever the texts do, so cached localizations are rebuilt.
  String get version => _version ?? '';

  List<AppTextLanguage> get languages => _languages;

  /// Texts set for [languageCode], key → text; empty when none.
  Map<String, String> of(String languageCode) =>
      _texts[languageCode] ?? const {};

  /// Reads what the phone kept from last time.
  Future<void> load() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final saved = prefs.getString(_key);
      if (saved != null) _use(jsonDecode(saved) as Map<String, Object?>);
    } catch (error) {
      debugPrint('Saved app texts unreadable: $error');
    }
  }

  /// Asks the server for changes; quietly keeps what it has when offline.
  /// Without [force], not again within [refreshEvery].
  Future<void> refresh({bool force = false}) async {
    final now = DateTime.now();
    if (!force &&
        _askedAt != null &&
        now.difference(_askedAt!) < refreshEvery) {
      return;
    }
    _askedAt = now;
    try {
      final json = await httpJson(
        'GET',
        Uri.parse('${AppConfig.apiBaseUrl}/api/app/texts')
            .replace(queryParameters: {'version': ?_version}),
      );
      if (json is! Map || json['unchanged'] == true) return;
      _use(json.cast<String, Object?>());
      notifyListeners();
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_key, jsonEncode(json));
    } catch (error) {
      debugPrint('App texts not refreshed: $error');
    }
  }

  void _use(Map<String, Object?> json) {
    _version = json['version'] as String?;
    _languages = [
      for (final l in json['languages'] as List? ?? const [])
        if (l is Map && l['code'] is String)
          (code: l['code'] as String, name: '${l['name'] ?? l['code']}'),
    ];
    final texts = json['texts'];
    _texts = {
      if (texts is Map)
        for (final MapEntry(key: locale, value: byKey) in texts.entries)
          if (byKey is Map)
            '$locale': {
              for (final MapEntry(:key, :value) in byKey.entries)
                if (value is String && value.isNotEmpty) '$key': value,
            },
    };
  }

  /// For tests: as if the server had sent [json].
  @visibleForTesting
  void debugUse(Map<String, Object?>? json) {
    if (json == null) {
      _version = null;
      _languages = const [];
      _texts = const {};
    } else {
      _use(json);
    }
    _askedAt = null;
    notifyListeners();
  }
}
