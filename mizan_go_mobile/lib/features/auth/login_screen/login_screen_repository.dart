import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/config/app_config.dart';
import '../../../core/net/http_json.dart';
import 'login_look.dart';

/// The admin's login themes and banners from `GET /api/login/screen`
/// (public, asked before sign-in). The last answer is kept so the screen
/// opens with it right away and still works offline; when the server has
/// nothing, the built-in looks are used.
class LoginScreenRepository {
  LoginScreenRepository({this.apiBaseUrl = AppConfig.apiBaseUrl});

  final String apiBaseUrl;

  static const _cacheKey = 'login_screen.config';

  /// What was saved from the last successful fetch.
  Future<LoginScreenConfig> cached() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_cacheKey);
      if (raw == null) return LoginScreenConfig.empty;
      return _parse(jsonDecode(raw));
    } catch (error) {
      debugPrint('Saved login screen ignored: $error');
      return LoginScreenConfig.empty;
    }
  }

  /// Asks the server; `null` when it can't be reached, so the saved one
  /// stays.
  Future<LoginScreenConfig?> fetch() async {
    try {
      final json = await httpJson(
        'GET',
        Uri.parse('$apiBaseUrl/api/login/screen'),
      ).timeout(const Duration(seconds: 8));
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_cacheKey, jsonEncode(json));
      return _parse(json);
    } on HttpJsonException catch (error) {
      // A server without this endpoint yet: built-in looks only
      if (error.status == 404) {
        final prefs = await SharedPreferences.getInstance();
        await prefs.remove(_cacheKey);
        return LoginScreenConfig.empty;
      }
      debugPrint('Login screen not loaded: $error');
      return null;
    } catch (error) {
      debugPrint('Login screen not loaded: $error');
      return null;
    }
  }

  LoginScreenConfig _parse(Object? json) => json is Map
      ? LoginScreenConfig.fromJson(
          json.cast<String, Object?>(),
          baseUrl: apiBaseUrl,
        )
      : LoginScreenConfig.empty;
}
