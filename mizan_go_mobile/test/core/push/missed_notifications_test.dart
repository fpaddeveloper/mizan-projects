import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/push/local_notifications.dart';
import 'package:mizan_go_mobile/core/push/missed_notifications.dart';
import 'package:mizan_go_mobile/core/push/push_service.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _Shown {
  _Shown(this.id, this.title, this.body, this.payload);
  final int id;
  final String title;
  final String body;
  final String payload;
}

class _FakeNotifications implements LocalNotifications {
  final shown = <_Shown>[];

  @override
  Future<bool> init() async => true;

  @override
  Future<void> show({
    required int id,
    required String title,
    required String body,
    required String payload,
  }) async => shown.add(_Shown(id, title, body, payload));

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

Map<String, Object?> _reply({
  List<Map<String, Object?>> inbox = const [],
  List<Map<String, Object?>> chat = const [],
  int inboxCursor = 10,
  int chatCursor = 50,
}) => {
  'inbox': inbox,
  'chat': chat,
  'cursor': {'inbox': inboxCursor, 'chat': chatCursor},
};

Map<String, Object?> _note(int id, String title, {String at = '10:00'}) => {
  'id': id,
  'title': title,
  'body': 'Body $id',
  'target': 'dashboard',
  'target_id': 7,
  'created_at': '2026-11-29T$at:00+07:00',
};

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('the first ask only keeps the cursor; later asks ring', () async {
    final asked = <Map<String, String>>[];
    final notes = _FakeNotifications();
    var reply = _reply();
    final missed = MissedNotifications(
      fetch: (query) async {
        asked.add(query);
        return reply;
      },
      notifications: notes,
      enabled: true,
    );

    expect(await missed.check(), 0);
    expect(asked.single, isEmpty, reason: 'no cursor yet');

    reply = _reply(
      inbox: [_note(11, 'Laporan selesai', at: '10:05')],
      chat: [
        {
          'id': 51,
          'title': 'Human Agent',
          'body': 'Siap dibantu',
          'conversation_id': 'abc-123',
          'created_at': '2026-11-29T10:01:00+07:00',
        },
      ],
      inboxCursor: 11,
      chatCursor: 51,
    );
    expect(await missed.check(), 2);
    expect(asked.last, {'inbox_after': '10', 'chat_after': '50'});
    expect(notes.shown.map((n) => n.title), ['Human Agent', 'Laporan selesai']);
    expect(notes.shown.map((n) => n.id), [3000, 3001]);
    expect(notes.shown.first.payload, 'c|abc-123');
    expect(notes.shown.last.payload, 'n|dashboard|7');

    reply = _reply(inboxCursor: 11, chatCursor: 51);
    await missed.check();
    expect(asked.last, {'inbox_after': '11', 'chat_after': '51'});
    expect(notes.shown, hasLength(2));
  });

  test('many at once ring as the newest few and one "more"', () async {
    SharedPreferences.setMockInitialValues({
      'missed.inbox': 0,
      'missed.chat': 0,
    });
    final notes = _FakeNotifications();
    final missed = MissedNotifications(
      fetch: (_) async => _reply(
        inbox: [
          for (var i = 1; i <= 8; i++)
            _note(i, 'N$i', at: '10:0$i'.substring(0, 5)),
        ],
      ),
      notifications: notes,
      enabled: true,
    );
    expect(await missed.check(), 8);
    expect(notes.shown.map((n) => n.title), ['MIZAN', 'N5', 'N6', 'N7', 'N8']);
    expect(notes.shown.first.body, '4 more notifications');
  });

  test('stays quiet once this phone gets pushes, and off elsewhere', () async {
    var asked = 0;
    Future<Object?> fetch(Map<String, String> _) async {
      asked++;
      return _reply();
    }

    await MissedNotifications.setPushReady(true);
    await MissedNotifications(
      fetch: fetch,
      notifications: _FakeNotifications(),
      enabled: true,
    ).check();
    await MissedNotifications(
      fetch: fetch,
      notifications: _FakeNotifications(),
      enabled: false,
    ).check();
    expect(asked, 0);
  });

  test('a tapped payload opens its place', () {
    final chat = PushTarget.fromPayload('c|abc-123');
    expect((chat.tab, chat.conversationId), ('chat', 'abc-123'));
    final dashboard = PushTarget.fromPayload('n|dashboard|7');
    expect((dashboard.tab, dashboard.dashboardId), ('dashboard', 7));
    expect(PushTarget.fromPayload('n|maintenance').tab, 'maintenance');
    expect(PushTarget.fromPayload('race').tab, 'race', reason: 'a reminder');
  });
}
