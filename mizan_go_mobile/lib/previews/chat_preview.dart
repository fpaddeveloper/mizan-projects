import 'package:flutter/widget_previews.dart';
import 'package:flutter/material.dart';

import '../features/chat/application/chat_controller.dart';
import '../features/chat/data/chat_api.dart';
import '../core/realtime/realtime_socket.dart';
import '../features/chat/data/chat_realtime.dart';
import '../features/chat/presentation/chat_page.dart';
import '../features/chat/presentation/chat_room_page.dart';
import '../features/help/application/help_bot.dart';
import '../features/help/data/help_api.dart';
import '../features/help/presentation/help_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Call Center (agent)',
  group: 'Chat',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget callCenterPreview() => Fresh(() {
  final chat = _chat(agent: true, start: false);
  // The app shows this tab only once the agent's desks are in, and inside
  // Home's Scaffold
  return AfterLoad(
    chat.start(),
    () => Scaffold(body: CallCenterPage(controller: chat, active: true)),
  );
});

@Preview(
  name: 'Chat room (as requester)',
  group: 'Chat',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget chatRoomPreview() => Fresh(
  () => ChatRoomPage(controller: requesterChat(), conversationId: 'c1'),
);

@Preview(
  name: 'Chat room (as agent)',
  group: 'Chat',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget chatRoomAgentPreview() =>
    Fresh(() => ChatRoomPage(controller: agentChat(), conversationId: 'c2'));

@Preview(name: 'Help', group: 'Chat', size: phoneSize, wrapper: phoneFrame)
Widget helpPreview() => Fresh(() {
  final chat = requesterChat();
  return HelpPage(
    chat: chat,
    bot: HelpBot(api: HelpApi(chat.api.session)),
  );
});

/// The chat of someone who asks the helpdesk for help.
ChatController requesterChat() => _chat(agent: false);

/// The helpdesk's chat; the Call Center tab shows for them.
ChatController agentChat() => _chat(agent: true);

ChatController _chat({required bool agent, bool start = true}) {
  final controller = ChatController(
    api: ChatApi(PreviewSession(server: chatServer(agent: agent))),
    realtime: ChatRealtime(socket: RealtimeSocket.offline()),
    userId: (agent ? rina : rudi)['id']! as int,
  );
  if (start) controller.start();
  return controller;
}

/// The person in the preview (the requester).
Map<String, Object?> get rudi => {
  'id': 7,
  'name': 'Rudi Arman',
  'division': 'Funding',
  'job_title': 'Relationship Manager',
};

/// The helpdesk, as the server shows her to everyone: the desk's name, no
/// photo.
Map<String, Object?> get rina => {'id': 21, 'name': 'Human Agent'};

Map<String, Object?> get siti => {
  'id': 12,
  'name': 'Siti Rahmawati',
  'division': 'Financing',
  'job_title': 'Relationship Manager',
};

Map<String, Object?> get helpDesk => {
  'id': 1,
  'code': 'HELP',
  'name': 'Human Agent',
};

/// One message. [kind] is `text`, `system` or `note` (only agents see notes).
Map<String, Object?> message(
  int id,
  String conversation,
  String body, {
  Map<String, Object?>? from,
  String kind = 'text',
  String at = '2026-11-20T02:00:00Z',
}) => {
  'id': id,
  'conversation_id': conversation,
  'kind': kind,
  'body': body,
  'sender': from,
  'created_at': at,
};

/// One chat. [status] is `waiting`, `active` or `closed`.
Map<String, Object?> conversation(
  String id, {
  required Map<String, Object?> requester,
  required Map<String, Object?> last,
  String status = 'active',
  Map<String, Object?>? assignee,
  int unread = 0,
}) => {
  'id': id,
  'status': status,
  'desk': helpDesk,
  'requester': requester,
  'assignee': assignee,
  'last_message': last,
  'last_message_at': last['created_at'],
  'unread': unread,
};

/// Rudi asks why he can't log in; Rina answers.
List<Map<String, Object?>> get c1Messages => [
  message(
    2,
    'c1',
    'Selamat pagi, saya tidak bisa login sejak tadi. Muncul tulisan "akun terkunci".',
    from: rudi,
    at: '2026-11-20T02:00:00Z',
  ),
  message(
    3,
    'c1',
    'Selamat pagi Pak Rudi. Akun terkunci karena salah password 5 kali. Sudah saya buka ya, silakan dicoba lagi.',
    from: rina,
    at: '2026-11-20T02:03:00Z',
  ),
  message(
    4,
    'c1',
    'Sudah bisa, terima kasih banyak!',
    from: rudi,
    at: '2026-11-20T02:05:00Z',
  ),
];

/// Siti's question reached Rina, who left herself a note.
List<Map<String, Object?>> get c2Messages => [
  message(
    10,
    'c2',
    'Dashboard CASA Lock saya kosong dari kemarin, apakah sedang maintenance?',
    from: siti,
    at: '2026-11-20T03:10:00Z',
  ),
  message(
    11,
    'c2',
    'Cek dulu apakah cabangnya sudah di-mapping ke user ini.',
    from: rina,
    kind: 'note',
    at: '2026-11-20T03:12:00Z',
  ),
];

/// What `/api/chat/...` and `/api/help` answer.
Map<String, Object?> chatServer({required bool agent}) {
  final c1 = conversation(
    'c1',
    requester: rudi,
    assignee: rina,
    last: c1Messages.last,
  );
  final c2 = conversation(
    'c2',
    requester: siti,
    assignee: rina,
    last: c2Messages.first,
    unread: 1,
  );
  return {
    '/api/chat/config': {'max_body': 4000},
    '/api/chat/conversations': {
      'data': [c1],
      'has_more': false,
    },
    '/api/chat/agent/desks': {
      'data': [
        if (agent) {...helpDesk, 'open': 2, 'unread': 1},
      ],
    },
    '/api/chat/agent/conversations': {
      'data': [c2, c1],
      'has_more': false,
    },
    '/api/chat/conversations/c1': {
      ...c1,
      'viewer_role': agent ? 'agent' : 'requester',
      'can': {'reply': true, 'close': agent, 'note': agent},
    },
    '/api/chat/conversations/c1/messages': {
      'data': c1Messages,
      'has_more': false,
    },
    '/api/chat/conversations/c2': {
      ...c2,
      'viewer_role': 'agent',
      'can': {'reply': true, 'note': true, 'close': true, 'see_internal': true},
    },
    '/api/chat/conversations/c2/messages': {
      'data': c2Messages,
      'has_more': false,
    },
    'POST /api/chat/conversations/c1/read': <String, Object?>{},
    'POST /api/chat/conversations/c2/read': <String, Object?>{},
    // A typed message comes back as sent
    'POST /api/chat/conversations/c1/messages': (Object? body) =>
        _echo('c1', body, agent ? rina : rudi),
    'POST /api/chat/conversations/c2/messages': (Object? body) =>
        _echo('c2', body, rina),
    '/api/help': helpData,
  };
}

var _nextId = 100;

Map<String, Object?> _echo(
  String conversation,
  Object? body,
  Map<String, Object?> from,
) {
  final sent = (body! as Map).cast<String, Object?>();
  return {
    ...message(
      _nextId++,
      conversation,
      sent['body'] as String? ?? '',
      from: from,
      kind: sent['kind'] as String? ?? 'text',
      at: DateTime.now().toUtc().toIso8601String(),
    ),
    'client_id': sent['client_id'],
  };
}

/// The help bot's topics and answers, in English and Indonesian. Icons as in
/// the dashboard categories (lock, barchart, ...). [desk] is the call center
/// an unhelpful answer leads to.
Map<String, Object?> get helpData => {
  'bot': {
    'name': {'en': 'MIZAN Assistant', 'id': 'Asisten MIZAN'},
  },
  'topics': [
    {
      'id': 1,
      'name': {'en': 'Account', 'id': 'Akun'},
      'icon': 'lock',
      'desk': 'Human Agent',
      'articles': [
        {
          'id': 10,
          'question': {
            'en': 'I forgot my password',
            'id': 'Saya lupa password',
          },
          'answer': {
            'en': '<p>Tap <b>Forgot password</b> on the login screen.</p>',
            'id': '<p>Ketuk <b>Lupa password</b> di layar login.</p>',
          },
          'keywords': 'sandi login',
        },
        {
          'id': 11,
          'question': {
            'en': 'How do I change my photo?',
            'id': 'Bagaimana mengganti foto?',
          },
          'answer': {
            'en': '<p>Open My Profile and tap your photo.</p>',
            'id': '<p>Buka My Profile lalu ketuk foto Anda.</p>',
          },
        },
      ],
    },
    {
      'id': 2,
      'name': {'en': 'Dashboards', 'id': 'Dashboard'},
      'icon': 'barchart',
      'desk': 'Human Agent',
      'articles': [
        {
          'id': 20,
          'question': {
            'en': 'Why is my dashboard empty?',
            'id': 'Kenapa dashboard saya kosong?',
          },
          'answer': {
            'en': '<p>Check that your branch is set in My Profile.</p>',
            'id': '<p>Pastikan cabang Anda sudah benar di My Profile.</p>',
          },
        },
      ],
    },
  ],
};
