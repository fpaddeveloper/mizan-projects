import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/push/push_service.dart';
import 'package:mizan_go_mobile/features/inbox/application/inbox_controller.dart';
import 'package:mizan_go_mobile/features/inbox/data/inbox_api.dart';
import 'package:mizan_go_mobile/features/inbox/domain/inbox_models.dart';

InboxItem _item(int id, {bool read = false}) => InboxItem.fromJson({
  'id': id,
  'kind': 'manual',
  'title': 'Title $id',
  'body': 'Body',
  'target': 'dashboard',
  'target_id': 7,
  'read': read,
  'created_at': '2026-11-10T02:00:00+00:00',
});

class _FakeApi implements InboxApi {
  final pages = <int?, InboxPage>{};
  final readIds = <int>[];
  bool readAll = false;

  @override
  AuthSession get session => throw UnimplementedError();

  @override
  Future<InboxPage> fetch({int? before}) async => pages[before]!;

  @override
  Future<int> unread() async => 2;

  @override
  Future<int> markRead(int id) async {
    readIds.add(id);
    return 1;
  }

  @override
  Future<void> markAllRead() async => readAll = true;
}

void main() {
  test('push data leads to the right place', () {
    final chat = PushTarget.fromData({'conversation_id': 'abc', 'type': 'x'});
    expect((chat.tab, chat.conversationId), ('chat', 'abc'));

    final dash = PushTarget.fromData({'target': 'dashboard', 'target_id': '7'});
    expect((dash.tab, dash.dashboardId), ('dashboard', 7));

    final race = PushTarget.fromData({'target': 'race', 'target_id': '7'});
    expect((race.tab, race.dashboardId), ('race', null));

    expect(PushTarget.fromData({}).tab, 'home');
  });

  test('inbox item reads the API JSON', () {
    final item = _item(5);
    expect(item.title, 'Title 5');
    expect(item.target.dashboardId, 7);
    expect(item.read, isFalse);
    expect(item.createdAt.isUtc, isFalse);
  });

  test('controller pages, marks read and marks all read', () async {
    final api = _FakeApi()
      ..pages[null] = InboxPage(
        items: [_item(9), _item(8, read: true)],
        hasMore: true,
        unread: 2,
      )
      ..pages[8] = InboxPage(items: [_item(3)], hasMore: false, unread: 2);
    final inbox = InboxController(api);

    await inbox.load();
    expect(inbox.items!.map((i) => i.id), [9, 8]);
    expect(inbox.unread, 2);

    await inbox.loadMore();
    expect(inbox.items!.map((i) => i.id), [9, 8, 3]);
    expect(inbox.hasMore, isFalse);

    await inbox.markRead(inbox.items!.first);
    expect(api.readIds, [9]);
    expect(inbox.items!.first.read, isTrue);
    expect(inbox.unread, 1);

    await inbox.markAllRead();
    expect(api.readAll, isTrue);
    expect(inbox.unread, 0);
    expect(inbox.items!.every((i) => i.read), isTrue);
  });
}
