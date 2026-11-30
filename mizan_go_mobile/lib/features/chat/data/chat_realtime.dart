import 'dart:async';

import 'package:dart_pusher_channels/dart_pusher_channels.dart';
import 'package:flutter/foundation.dart';

import '../../../core/realtime/realtime_socket.dart';
import '../domain/chat_models.dart';

/// Something the server pushed over the WebSocket.
sealed class ChatSignal {
  const ChatSignal();
}

class MessageSignal extends ChatSignal {
  const MessageSignal(this.message);

  final ChatMessage message;
}

class ConversationSignal extends ChatSignal {
  const ConversationSignal(this.conversation, this.action);

  final ChatConversation conversation;
  final String action;
}

class ReceiptSignal extends ChatSignal {
  const ReceiptSignal({
    required this.conversationId,
    required this.userId,
    required this.isRequester,
    required this.deliveredId,
    required this.readId,
  });

  final String conversationId;
  final int userId;
  final bool isRequester;
  final int deliveredId;
  final int readId;
}

/// Connected again after a drop; events sent meanwhile are gone, so reload.
class ResyncSignal extends ChatSignal {
  const ResyncSignal();
}

/// Chat over the app's [RealtimeSocket]: the user's own channel, plus the
/// desk's channel with every chat when they are the helpdesk.
class ChatRealtime {
  ChatRealtime({required this.socket});

  final RealtimeSocket socket;

  final _signals = StreamController<ChatSignal>.broadcast();
  final _subscriptions = <StreamSubscription<Object?>>[];
  PresenceChannel? _deskChannel;
  int? _joinedDesk;
  StreamSubscription<void>? _reconnects;

  /// Whether the socket is up; the UI can show "menyambungkan…".
  ValueListenable<bool> get connected => socket.connected;

  PrivateChannel? _userChannel;
  int? _userId;
  int? _desk;

  Stream<ChatSignal> get signals => _signals.stream;

  /// Joins [userId]'s channel and the helpdesk's [deskId], now or once the
  /// socket starts.
  void connect({required int userId, int? deskId}) {
    _userId = userId;
    _desk = deskId;
    if (socket.started.value) {
      _join();
    } else {
      socket.started.addListener(_join);
    }
  }

  void _join() {
    final userId = _userId;
    if (userId == null || _userChannel != null || !socket.started.value) {
      return;
    }
    socket.started.removeListener(_join);
    final user = socket.privateChannel('private-chat.user.$userId');
    if (user == null) return;
    _userChannel = user;
    _listen(user);
    _reconnects = socket.reconnected.listen(
      (_) => _signals.add(const ResyncSignal()),
    );
    setDesk(_desk);
  }

  /// Joins the helpdesk's desk [deskId], or leaves it with null (this user
  /// is no longer the helpdesk).
  void setDesk(int? deskId) {
    _desk = deskId;
    if (_userChannel == null || _joinedDesk == deskId) return;
    final old = _deskChannel;
    if (old != null) socket.leave(old);
    _deskChannel = null;
    _joinedDesk = null;
    if (deskId == null) return;
    final channel = socket.presenceChannel('presence-chat.desk.$deskId');
    if (channel == null) return;
    _deskChannel = channel;
    _joinedDesk = deskId;
    _listen(channel);
  }

  /// Leaves the chat channels; the socket stays for the rest of the app.
  Future<void> dispose() async {
    socket.started.removeListener(_join);
    await _reconnects?.cancel();
    for (final sub in _subscriptions) {
      await sub.cancel();
    }
    _subscriptions.clear();
    for (final Channel channel in [?_userChannel, ?_deskChannel]) {
      socket.leave(channel);
    }
    _deskChannel = null;
    _joinedDesk = null;
    _userChannel = null;
  }

  void _listen(Channel channel) {
    void on(String event, ChatSignal? Function(Map<String, Object?>) parse) {
      _subscriptions.add(
        channel.bind(event).listen((e) {
          final data = e.tryGetDataAsMap()?.cast<String, Object?>();
          if (data == null) return;
          try {
            final signal = parse(data);
            if (signal != null) _signals.add(signal);
          } catch (error) {
            debugPrint('Chat event $event not understood: $error');
          }
        }),
      );
    }

    on('message.created', (d) => MessageSignal(ChatMessage.fromJson(d)));
    on(
      'conversation.updated',
      (d) => ConversationSignal(
        ChatConversation.fromJson(d),
        d['action'] as String? ?? '',
      ),
    );
    on(
      'message.receipt',
      (d) => ReceiptSignal(
        conversationId: d['conversation_id']! as String,
        userId: (d['user_id']! as num).toInt(),
        isRequester: d['side'] == 'requester',
        deliveredId: (d['delivered_id'] as num?)?.toInt() ?? 0,
        readId: (d['read_id'] as num?)?.toInt() ?? 0,
      ),
    );
  }
}
