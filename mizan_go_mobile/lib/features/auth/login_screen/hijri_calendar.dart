import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/net/fetch_json.dart';

/// Today's Hijri date from the myQuran calendar
/// (https://api.myquran.com/v3/doc#tag/Kalender), the same service as the
/// prayer times. Umm al-Qura is the method closest to the dates Indonesia
/// keeps; the admin's correction goes in as `adj`.
///
/// Each answer is kept for its day, so the login screen shows it at once
/// and offline; with nothing saved the app falls back to its own sum.
class HijriCalendar {
  HijriCalendar({this.baseUrl = 'https://api.myquran.com/v3'});

  final String baseUrl;

  static const _cacheKey = 'login_screen.hijri';
  static const method = 'islamic-umalqura';

  /// The saved answer for [day] and [offset], e.g. "7 Jumadilakhir 1448".
  Future<String?> cached(DateTime day, int offset) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_cacheKey);
      if (raw == null) return null;
      final saved = jsonDecode(raw) as Map;
      return saved['key'] == _key(day, offset)
          ? saved['value'] as String?
          : null;
    } catch (_) {
      return null;
    }
  }

  /// Asks the API; `null` when it can't be reached.
  Future<String?> fetch(DateTime day, int offset) async {
    final uri = Uri.parse('$baseUrl/cal/hijr/${_isoDate(day)}').replace(
      queryParameters: {'method': method, if (offset != 0) 'adj': '$offset'},
    );
    try {
      final json = await fetchJson(uri);
      final hijr = json is Map && json['status'] == true
          ? ((json['data'] as Map?)?['hijr'] as Map?)
          : null;
      if (hijr == null) return null;
      final value = '${hijr['day']} ${hijr['monthName']} ${hijr['year']}';
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(
        _cacheKey,
        jsonEncode({'key': _key(day, offset), 'value': value}),
      );
      return value;
    } catch (error) {
      debugPrint('Hijri date not loaded: $error');
      return null;
    }
  }

  static String _key(DateTime day, int offset) => '${_isoDate(day)}|$offset';

  static String _isoDate(DateTime d) =>
      '${d.year.toString().padLeft(4, '0')}-'
      '${d.month.toString().padLeft(2, '0')}-'
      '${d.day.toString().padLeft(2, '0')}';
}
