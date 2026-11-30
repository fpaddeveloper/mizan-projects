import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uuid/uuid.dart';

import '../data/chat_api.dart';
import '../data/chat_image_cache.dart';
import '../data/chat_realtime.dart';
import '../domain/chat_models.dart';

/// A new message for a chat that is not on screen, for the in-app banner.
class ChatBanner {
  const ChatBanner({
    required this.conversationId,
    required this.title,
    required this.body,
  });

  final String conversationId;
  final String title;
  final String body;
}

/// App-wide chat state: my conversations, the helpdesk's desk when this user
/// is the helpdesk, the unread badge, the real-time socket and the outbox of
/// messages still to send.
class ChatController extends ChangeNotifier {
  ChatController({
    required this.api,
    required this.realtime,
    required this.userId,
  });

  final ChatApi api;
  final ChatRealtime realtime;
  final int userId;

  /// Photos downloaded this session (memory only).
  late final images = ChatImageCache(api);

  static const _outboxKey = 'chat.outbox';
  static const _uuid = Uuid();

  List<ChatConversation>? myConversations;
  bool myHasMore = false;
  String? myError;

  /// Set when the admin made this user the helpdesk, who answers every chat.
  AgentDesk? helpdesk;

  final List<ChatMessage> _outbox = [];
  bool _flushing = false;

  /// The chat on screen right now; its messages count as read.
  String? openConversationId;

  final _banners = StreamController<ChatBanner>.broadcast();
  StreamSubscription<ChatSignal>? _signalSub;
  Timer? _agentReload;
  bool _started = false;
  bool _disposed = false;

  Stream<ChatBanner> get banners => _banners.stream;
  bool get isAgent => helpdesk != null;
  int get maxBody => _maxBody;
  int _maxBody = 4000;

  /// Largest photo the server accepts, in bytes.
  int get maxImageBytes => _maxImageKb * 1024;
  int _maxImageKb = 10240;

  /// Unread agent replies in my own help chats.
  int get myUnread =>
      (myConversations ?? const []).fold(0, (sum, c) => sum + c.unread);

  /// Number on the Call Center tab: open chats with a message not read yet.
  int get agentBadge => helpdesk?.unread ?? 0;

  Future<void> start() async {
    if (_started) return;
    _started = true;
    await _restoreOutbox();
    _signalSub = realtime.signals.listen(_onSignal);
    await Future.wait([loadMine(), loadAgentDesks()]);
    try {
      final config = await api.config();
      _maxBody = (config['max_body'] as num?)?.toInt() ?? _maxBody;
      _maxImageKb = (config['image_max_kb'] as num?)?.toInt() ?? _maxImageKb;
    } catch (error) {
      debugPrint('Chat config not loaded: $error');
    }
    if (!_disposed) {
      realtime.connect(userId: userId, deskId: helpdesk?.id);
    }
    unawaited(flushOutbox());
  }

  Future<void> loadMine() async {
    try {
      final page = await api.myConversations();
      myConversations = page.items;
      myHasMore = page.hasMore;
      myError = null;
    } on ChatApiException catch (error) {
      if (myConversations == null) myError = error.message;
    }
    _notify();
  }

  bool _loadingMore = false;

  Future<void> loadMoreMine(int page) async {
    if (_loadingMore || !myHasMore) return;
    _loadingMore = true;
    try {
      final next = await api.myConversations(page: page);
      myConversations = [...?myConversations, ...next.items];
      myHasMore = next.hasMore;
      _notify();
    } on ChatApiException catch (error) {
      debugPrint('More chats failed: $error');
    } finally {
      _loadingMore = false;
    }
  }

  /// Whether this user is the helpdesk now, and their counts.
  Future<void> loadAgentDesks() async {
    try {
      helpdesk = (await api.agentDesks()).firstOrNull;
      realtime.setDesk(helpdesk?.id);
      _notify();
    } on ChatApiException catch (error) {
      debugPrint('Helpdesk counts failed: $error');
    }
  }

  /// Called when a chat screen opens or closes.
  void setOpenConversation(String? id) {
    openConversationId = id;
    if (id != null) _setUnread(id, 0);
  }

  /// Queues [body] for [conversationId] and returns the message to show
  /// right away (no server id yet).
  ChatMessage queue(String conversationId, String body, {bool note = false}) {
    final message = ChatMessage(
      id: 0,
      conversationId: conversationId,
      kind: note ? MessageKind.note : MessageKind.text,
      body: body,
      clientId: _uuid.v4(),
      createdAt: DateTime.now(),
      sendState: SendState.sending,
    );
    _outbox.add(message);
    unawaited(_saveOutbox());
    unawaited(flushOutbox());
    _notify();
    return message;
  }

  /// Queues a photo with an optional [caption]. Unlike text it is not saved
  /// for after a restart: the photo stays in memory only.
  ChatMessage queueImage(
    String conversationId,
    Uint8List bytes,
    String contentType,
    String caption,
  ) {
    final message = ChatMessage(
      id: 0,
      conversationId: conversationId,
      kind: MessageKind.image,
      body: caption,
      meta: {'content_type': contentType},
      localImage: bytes,
      clientId: _uuid.v4(),
      createdAt: DateTime.now(),
      sendState: SendState.sending,
    );
    _outbox.add(message);
    unawaited(flushOutbox());
    _notify();
    return message;
  }

  /// Messages typed in [conversationId] that the server has not confirmed.
  List<ChatMessage> pendingFor(String conversationId) =>
      _outbox.where((m) => m.conversationId == conversationId).toList();

  void retry(ChatMessage message) {
    final i = _outbox.indexWhere((m) => m.clientId == message.clientId);
    if (i < 0) return;
    _outbox[i] = _outbox[i].withState(SendState.sending);
    _notify();
    unawaited(flushOutbox());
  }

  void discard(ChatMessage message) {
    _outbox.removeWhere((m) => m.clientId == message.clientId);
    unawaited(_saveOutbox());
    _notify();
  }

  /// Sends queued messages in order. Stops at the first network error and
  /// tries again on reconnect; a refused message is marked failed.
  Future<void> flushOutbox() async {
    if (_flushing) return;
    _flushing = true;
    try {
      for (final message in [..._outbox]) {
        if (message.sendState == SendState.failed) continue;
        try {
          final sent = message.kind == MessageKind.image
              ? await api.sendImage(
                  message.conversationId,
                  message.localImage!,
                  message.meta['content_type']! as String,
                  message.body,
                  message.clientId!,
                )
              : await api.send(
                  message.conversationId,
                  message.body,
                  message.clientId!,
                  note: message.kind == MessageKind.note,
                );
          _outbox.removeWhere((m) => m.clientId == message.clientId);
          await _saveOutbox();
          if (!_localSignals.isClosed) _localSignals.add(MessageSignal(sent));
          _onMessage(sent);
        } on ChatApiException catch (error) {
          if (error.isNetwork) break;
          final i = _outbox.indexWhere((m) => m.clientId == message.clientId);
          if (i >= 0) {
            _outbox[i] = _outbox[i].withState(
              SendState.failed,
              error: error.message,
            );
          }
          await _saveOutbox();
        }
        _notify();
      }
    } finally {
      _flushing = false;
    }
  }

  /// Sent messages also arrive here, so rooms and lists update the same way.
  final _localSignals = StreamController<ChatSignal>.broadcast();

  /// Server events plus messages this phone just sent.
  Stream<ChatSignal> get signals =>
      _mergedSignals ??= _merge(realtime.signals, _localSignals.stream);
  Stream<ChatSignal>? _mergedSignals;

  void _onSignal(ChatSignal signal) {
    switch (signal) {
      case MessageSignal(:final message):
        _onMessage(message);
      case ConversationSignal(:final conversation):
        _onConversation(conversation);
      case ResyncSignal():
        unawaited(loadMine());
        unawaited(loadAgentDesks());
        unawaited(flushOutbox());
      case ReceiptSignal():
        break;
    }
  }

  void _onMessage(ChatMessage message) {
    final list = myConversations;
    final mine = list?.indexWhere((c) => c.id == message.conversationId) ?? -1;
    final fromMe = message.sender?.id == userId;
    final open = openConversationId == message.conversationId;

    if (mine >= 0 && message.kind != MessageKind.note) {
      final current = list![mine];
      final updated = current.copyWith(
        lastMessage: message,
        lastMessageAt: message.createdAt,
        unread: fromMe || open ? current.unread : current.unread + 1,
      );
      myConversations = [updated, ...list.where((c) => c.id != current.id)];
      if (!fromMe && !open) {
        _banners.add(
          ChatBanner(
            conversationId: message.conversationId,
            title: message.sender?.name ?? current.desk.name,
            body: message.preview,
          ),
        );
      }
      _notify();
    } else if (mine < 0 && !fromMe && list != null) {
      // A chat this list doesn't have yet (started on another phone): reload
      unawaited(loadMine());
    }
    if (isAgent && !fromMe) _reloadAgentSoon();
  }

  void _onConversation(ChatConversation fresh) {
    final list = myConversations;
    if (list != null && fresh.requester.id == userId) {
      final i = list.indexWhere((c) => c.id == fresh.id);
      if (i >= 0) {
        myConversations = [
          for (final c in list) c.id == fresh.id ? c.updatedFrom(fresh) : c,
        ];
        _notify();
      }
    }
    if (isAgent) _reloadAgentSoon();
  }

  void _setUnread(String id, int value) {
    final list = myConversations;
    if (list == null) return;
    myConversations = [
      for (final c in list) c.id == id ? c.copyWith(unread: value) : c,
    ];
    _notify();
  }

  // A burst of events (message + update + receipt) becomes one reload
  void _reloadAgentSoon() {
    _agentReload?.cancel();
    _agentReload = Timer(const Duration(milliseconds: 600), loadAgentDesks);
  }

  Future<void> _restoreOutbox() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString('$_outboxKey.$userId');
      if (raw == null) return;
      for (final item in jsonDecode(raw) as List) {
        final m = (item as Map).cast<String, Object?>();
        _outbox.add(
          ChatMessage(
            id: 0,
            conversationId: m['conversation_id']! as String,
            kind: m['note'] == true ? MessageKind.note : MessageKind.text,
            body: m['body']! as String,
            clientId: m['client_id']! as String,
            createdAt:
                DateTime.tryParse(m['created_at'] as String? ?? '') ??
                DateTime.now(),
            sendState: m['failed'] == true
                ? SendState.failed
                : SendState.sending,
          ),
        );
      }
    } catch (error) {
      debugPrint('Outbox not restored: $error');
    }
  }

  Future<void> _saveOutbox() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      '$_outboxKey.$userId',
      jsonEncode([
        // Photos are never written to the phone
        for (final m in _outbox.where((m) => m.kind != MessageKind.image))
          {
            'conversation_id': m.conversationId,
            'body': m.body,
            'client_id': m.clientId,
            'note': m.kind == MessageKind.note,
            'created_at': m.createdAt.toIso8601String(),
            'failed': m.sendState == SendState.failed,
          },
      ]),
    );
  }

  void _notify() {
    if (!_disposed) notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    _signalSub?.cancel();
    _agentReload?.cancel();
    _banners.close();
    _localSignals.close();
    images.clear();
    unawaited(realtime.dispose());
    super.dispose();
  }
}

Stream<T> _merge<T>(Stream<T> a, Stream<T> b) {
  late final StreamController<T> controller;
  final subs = <StreamSubscription<T>>[];
  controller = StreamController<T>.broadcast(
    onListen: () {
      subs
        ..add(a.listen(controller.add))
        ..add(b.listen(controller.add));
    },
    onCancel: () {
      for (final s in subs) {
        s.cancel();
      }
      subs.clear();
    },
  );
  return controller.stream;
}
