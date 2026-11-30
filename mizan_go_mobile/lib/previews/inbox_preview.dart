import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../features/inbox/application/inbox_controller.dart';
import '../features/inbox/data/inbox_api.dart';
import '../features/inbox/domain/inbox_models.dart' as model;
import '../features/inbox/presentation/inbox_page.dart';
import 'preview_kit.dart';

@Preview(name: 'Inbox', group: 'Inbox', size: phoneSize, wrapper: phoneFrame)
Widget inboxPreview() => Fresh(
  () => InboxPage(
    controller: InboxController(_FakeInboxApi(notifications)),
    onOpen: (_) {},
  ),
);

@Preview(name: 'Empty', group: 'Inbox', size: phoneSize, wrapper: phoneFrame)
Widget inboxEmptyPreview() => Fresh(
  () => InboxPage(
    controller: InboxController(_FakeInboxApi(const [])),
    onOpen: (_) {},
  ),
);

/// The notifications below; for the bell on Home.
InboxController fakeInbox() =>
    InboxController(_FakeInboxApi(notifications))..refreshUnread();

/// One notification as `GET /api/notifications` sends it. [kind] is
/// `manual`, `dashboard_reminder`, `dashboard_updated` or `race`; [target]
/// is where a tap goes: `home`, `race`, `dashboard` or `maintenance`.
Map<String, Object?> notification(
  int id, {
  required String title,
  required String body,
  String kind = 'manual',
  String target = 'home',
  bool read = false,
  String createdAt = '2026-11-20T02:00:00Z',
}) => {
  'id': id,
  'kind': kind,
  'title': title,
  'body': body,
  'target': target,
  'target_id': null,
  'read': read,
  'created_at': createdAt,
};

List<Map<String, Object?>> get notifications => [
  notification(
    1,
    kind: 'race',
    target: 'race',
    title: 'You moved up to #4',
    body: 'Your Position is now Rp 31.9B. Rina is Rp 1.2B ahead.',
  ),
  notification(
    2,
    kind: 'dashboard_updated',
    target: 'dashboard',
    title: '3 Dashboard sudah diupdate',
    body: '2 di Funding, 1 di Lending.',
    createdAt: '2026-11-19T08:00:00Z',
  ),
  notification(
    3,
    kind: 'dashboard_reminder',
    target: 'dashboard',
    title: 'CASA Lock Overview is back',
    body: 'The dashboard has fresh data for today.',
    read: true,
    createdAt: '2026-11-18T23:00:00Z',
  ),
  notification(
    4,
    title: 'Townhall Funding Q4',
    body:
        'Join the townhall on Friday at 14:00 WIB in the Sudirman auditorium '
        'or online. The link is in your email.',
    read: true,
    createdAt: '2026-11-15T03:00:00Z',
  ),
  notification(
    5,
    title: 'Townhall Funding Q4',
    body:
        'Join the townhall on Friday at 14:00 WIB in the Sudirman auditorium '
        'or online. The link is in your email.',
    read: true,
    createdAt: '2026-11-15T03:00:00Z',
  ),
];

class _FakeInboxApi extends InboxApi {
  _FakeInboxApi(this.rows) : super(PreviewSession());

  final List<Map<String, Object?>> rows;

  int get _unread => rows.where((r) => r['read'] != true).length;

  @override
  Future<model.InboxPage> fetch({int? before}) async => model.InboxPage(
    items: before != null
        ? const []
        : [for (final r in rows) model.InboxItem.fromJson(r)],
    hasMore: false,
    unread: _unread,
  );

  @override
  Future<int> unread() async => _unread;

  @override
  Future<int> markRead(int id) async => _unread;

  @override
  Future<void> markAllRead() async {}
}
