import '../../../core/auth/auth_session.dart';
import '../domain/inbox_models.dart';

/// The `/api/notifications` endpoints.
class InboxApi {
  const InboxApi(this.session);

  final AuthSession session;

  /// Newest first; pass the last item's id as [before] for the next page.
  Future<InboxPage> fetch({int? before}) async {
    final json =
        (await session.getJson(
              '/api/notifications',
              query: before == null ? null : {'before': '$before'},
            ))!
            as Map;
    return InboxPage(
      items: [
        for (final item in json['data'] as List? ?? const [])
          InboxItem.fromJson((item as Map).cast<String, Object?>()),
      ],
      hasMore: json['has_more'] as bool? ?? false,
      unread: json['unread'] as int? ?? 0,
    );
  }

  Future<int> unread() async =>
      ((await session.getJson('/api/notifications/unread'))! as Map)['unread']
          as int? ??
      0;

  /// Returns how many are still unread.
  Future<int> markRead(int id) async =>
      ((await session.postJson('/api/notifications/$id/read', const {}))!
              as Map)['unread']
          as int? ??
      0;

  Future<void> markAllRead() =>
      session.postJson('/api/notifications/read-all', const {});
}
