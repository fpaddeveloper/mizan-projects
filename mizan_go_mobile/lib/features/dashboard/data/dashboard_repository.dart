import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/auth/auth_session.dart';
import '../../../core/media/photo_picker.dart';
import '../../../core/net/http_json.dart';
import '../domain/dashboard_models.dart';

/// Looker Studio dashboards set up on the admin Dashboards page of
/// mizan_go_server.
class DashboardRepository {
  DashboardRepository(this.session);

  final AuthSession session;

  /// Goes up when the server says the dashboards changed (taken down, back,
  /// edited); screens showing them load again.
  final revision = ValueNotifier<int>(0);

  void changed() => revision.value++;

  static const _recentMax = 8;

  // Kept on this phone, per account
  String get _recentKey => 'dashboards.recent.${session.profile?.id ?? 0}';

  /// Dashboards this user opened lately, newest first.
  Future<List<int>> recentIds() async {
    final prefs = await SharedPreferences.getInstance();
    return [
      for (final id in prefs.getStringList(_recentKey) ?? const <String>[])
        ?int.tryParse(id),
    ];
  }

  /// Puts [id] at the front of the recent list.
  Future<void> markViewed(int id) async {
    final prefs = await SharedPreferences.getInstance();
    final ids = (await recentIds()).where((i) => i != id).toList()
      ..insert(0, id);
    await prefs.setStringList(
      _recentKey,
      ids.take(_recentMax).map((i) => '$i').toList(),
    );
    // Also tell the server, for the admin's activity page and the reminder
    await session.postJson('/api/dashboards/$id/views', const {});
  }

  /// Active dashboards for the signed-in user, in admin order.
  Future<List<Dashboard>> fetchAll() async =>
      parseDashboards(await session.getJson('/api/dashboards'));

  /// Icon, color and order of the categories this user sees.
  Future<List<CategoryLook>> fetchCategoryLooks() async =>
      parseCategoryLooks(await session.getJson('/api/dashboards/categories'));

  /// Sends a problem report about dashboard [id] to the admins, with the
  /// filter picks the user had on screen and an optional [screenshot]. The
  /// server checks and redraws the screenshot like a chat photo.
  Future<void> report(
    int id, {
    required ReportReason reason,
    String? note,
    Map<String, String> selections = const {},
    PickedPhoto? screenshot,
  }) async {
    final text = note?.trim() ?? '';
    final path = '/api/dashboards/$id/reports';
    if (screenshot == null) {
      await session.postJson(path, {
        'reason': reason.key,
        if (text.isNotEmpty) 'note': text,
        if (selections.isNotEmpty) 'selections': selections,
      });
      return;
    }
    await session.postMultipart(
      path,
      fields: {
        'reason': reason.key,
        if (text.isNotEmpty) 'note': text,
        for (final MapEntry(:key, :value) in selections.entries)
          'selections[$key]': value,
      },
      files: [
        UploadFile(
          field: 'image',
          filename: 'screenshot',
          contentType: screenshot.contentType,
          bytes: screenshot.bytes,
        ),
      ],
    );
  }

  /// URL of dashboard [id] with the user's picks in its filter buttons
  /// (filter id → value). Filters left out mean All.
  Future<String> urlFor(int id, Map<String, String> selections) async {
    final json = await session.postJson('/api/dashboards/$id/url', {
      'selections': selections,
    });
    return (json! as Map)['url']! as String;
  }
}

/// Turns the `/api/dashboards/categories` JSON into category looks.
List<CategoryLook> parseCategoryLooks(Object? json) => [
  for (final item in (json as List? ?? const []))
    CategoryLook.fromJson((item as Map).cast<String, Object?>()),
];

/// Turns the `/api/dashboards` JSON into dashboards.
List<Dashboard> parseDashboards(Object? json) => [
  for (final item in (json as List? ?? const []))
    Dashboard.fromJson((item as Map).cast<String, Object?>()),
];
