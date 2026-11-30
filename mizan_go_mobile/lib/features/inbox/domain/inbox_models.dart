import '../../../core/push/push_service.dart';

/// One notification in the inbox.
class InboxItem {
  const InboxItem({
    required this.id,
    required this.kind,
    required this.title,
    required this.body,
    required this.target,
    required this.read,
    required this.createdAt,
  });

  factory InboxItem.fromJson(Map<String, Object?> json) => InboxItem(
    id: json['id']! as int,
    kind: json['kind'] as String? ?? 'manual',
    title: json['title'] as String? ?? '',
    body: json['body'] as String? ?? '',
    target: PushTarget.fromData({
      'target': json['target'],
      'target_id': json['target_id'],
    }),
    read: json['read'] as bool? ?? false,
    createdAt: DateTime.parse(json['created_at']! as String).toLocal(),
  );

  final int id;

  /// `manual`, `dashboard_reminder` or `race`.
  final String kind;
  final String title;
  final String body;
  final PushTarget target;
  final bool read;
  final DateTime createdAt;

  InboxItem markedRead() => InboxItem(
    id: id,
    kind: kind,
    title: title,
    body: body,
    target: target,
    read: true,
    createdAt: createdAt,
  );
}

class InboxPage {
  const InboxPage({
    required this.items,
    required this.hasMore,
    required this.unread,
  });

  final List<InboxItem> items;
  final bool hasMore;
  final int unread;
}
