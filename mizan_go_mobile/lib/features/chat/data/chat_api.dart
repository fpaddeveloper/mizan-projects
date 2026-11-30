import 'dart:typed_data';

import '../../../core/auth/auth_session.dart';
import '../../../core/net/http_json.dart';
import '../domain/chat_models.dart';
import '../../../core/l10n/l10n.dart';

/// A page of a list plus whether there is more.
class Paged<T> {
  const Paged(this.items, {required this.hasMore});

  final List<T> items;
  final bool hasMore;
}

/// Error the server explains in `detail`, ready to show.
class ChatApiException implements Exception {
  const ChatApiException(this.message, {this.status, this.code});

  factory ChatApiException.from(Object error) {
    if (error is ChatApiException) return error;
    if (error is HttpJsonException) {
      final body = error.body;
      final map = body is Map ? body : const {};
      final detail = map['detail'] ?? map['message'];
      return ChatApiException(
        detail is String && detail.isNotEmpty
            ? detail
            : error.status == null
            ? l10nNow.profileOffline
            : l10nNow.chatError('${error.status}'),
        status: error.status,
        code: map['code'] as String?,
      );
    }
    return ChatApiException('$error');
  }

  final String message;
  final int? status;
  final String? code;

  /// The server never got it, so sending again is safe.
  bool get isNetwork => status == null;

  @override
  String toString() => message;
}

/// REST side of the chat (`/api/chat/...` on mizan_go_server).
class ChatApi {
  ChatApi(this.session);

  final AuthSession session;

  Future<T> _guard<T>(Future<T> Function() call) async {
    try {
      return await call();
    } catch (error) {
      throw ChatApiException.from(error);
    }
  }

  Map<String, Object?> _map(Object? json) =>
      (json! as Map).cast<String, Object?>();

  List<Map<String, Object?>> _list(Object? json) => [
    for (final item in (json as List? ?? const []))
      (item as Map).cast<String, Object?>(),
  ];

  /// Reverb app key and limits.
  Future<Map<String, Object?>> config() =>
      _guard(() async => _map(await session.getJson('/api/chat/config')));

  Future<Paged<ChatConversation>> myConversations({int page = 1}) =>
      _guard(() async {
        final json = _map(
          await session.getJson(
            '/api/chat/conversations',
            query: {'page': '$page'},
          ),
        );
        return Paged(
          _list(json['data']).map(ChatConversation.fromJson).toList(),
          hasMore: json['has_more'] == true,
        );
      });

  /// The help answer [articleId] didn't help: [body] goes to the helpdesk
  /// (joining the open chat, if any).
  Future<(ConversationDetail, ChatMessage)> escalate(
    int articleId,
    String body,
    String clientId,
  ) => _guard(() async {
    final json = _map(
      await session.postJson('/api/help/articles/$articleId/escalate', {
        'body': body,
        'client_id': clientId,
      }),
    );
    return (
      ConversationDetail.fromJson(_map(json['conversation'])),
      ChatMessage.fromJson(_map(json['message'])),
    );
  });

  Future<ConversationDetail> conversation(String id) => _guard(
    () async => ConversationDetail.fromJson(
      _map(await session.getJson('/api/chat/conversations/$id')),
    ),
  );

  /// Latest page, or older than [beforeId], or newer than [afterId].
  /// Always oldest first.
  Future<Paged<ChatMessage>> messages(
    String id, {
    int? beforeId,
    int? afterId,
  }) => _guard(() async {
    final json = _map(
      await session.getJson(
        '/api/chat/conversations/$id/messages',
        query: {
          if (beforeId != null) 'before_id': '$beforeId',
          if (afterId != null) 'after_id': '$afterId',
        },
      ),
    );
    return Paged(
      _list(json['data']).map(ChatMessage.fromJson).toList(),
      hasMore: json['has_more'] == true,
    );
  });

  Future<ChatMessage> send(
    String id,
    String body,
    String clientId, {
    bool note = false,
  }) => _guard(
    () async => ChatMessage.fromJson(
      _map(
        await session.postJson('/api/chat/conversations/$id/messages', {
          'body': body,
          'client_id': clientId,
          if (note) 'kind': 'note',
        }),
      ),
    ),
  );

  /// A photo with an optional [caption]. [contentType] comes from the bytes
  /// (see `photoContentType`); the server checks it again.
  Future<ChatMessage> sendImage(
    String id,
    Uint8List bytes,
    String contentType,
    String caption,
    String clientId,
  ) => _guard(
    () async => ChatMessage.fromJson(
      _map(
        await session.postMultipart(
          '/api/chat/conversations/$id/images',
          fields: {'body': caption, 'client_id': clientId},
          files: [
            UploadFile(
              field: 'image',
              filename: 'photo',
              contentType: contentType,
              bytes: bytes,
            ),
          ],
        ),
      ),
    ),
  );

  /// The photo's bytes, or its small version with [thumb].
  Future<Uint8List> imageBytes(ChatImageRef image, {bool thumb = false}) =>
      _guard(
        () => session.getBytes(
          '/api/chat/images/${image.id}${thumb ? '/thumb' : ''}',
        ),
      );

  Future<void> markRead(String id, {int? deliveredId, int? readId}) =>
      _guard(() async {
        await session.postJson('/api/chat/conversations/$id/read', {
          'delivered_id': ?deliveredId,
          'read_id': ?readId,
        });
      });

  Future<ConversationDetail> _action(
    String id,
    String action, [
    Map<String, Object?> body = const {},
  ]) => _guard(
    () async => ConversationDetail.fromJson(
      _map(await session.postJson('/api/chat/conversations/$id/$action', body)),
    ),
  );

  Future<ConversationDetail> close(String id) => _action(id, 'close');

  Future<List<ChatHistoryEntry>> history(String id) => _guard(() async {
    final json = _map(
      await session.getJson('/api/chat/conversations/$id/events'),
    );
    return _list(json['data']).map(ChatHistoryEntry.fromJson).toList();
  });

  /// The helpdesk's desk with its counts; empty when this user isn't the
  /// helpdesk.
  Future<List<AgentDesk>> agentDesks() => _guard(() async {
    final json = _map(await session.getJson('/api/chat/agent/desks'));
    return _list(json['data']).map(AgentDesk.fromJson).toList();
  });

  /// Every chat the helpdesk answers, open or closed.
  Future<Paged<ChatConversation>> agentConversations(
    AgentBox box, {
    int page = 1,
  }) => _guard(() async {
    final json = _map(
      await session.getJson(
        '/api/chat/agent/conversations',
        query: {'box': box.name, 'page': '$page'},
      ),
    );
    return Paged(
      _list(json['data']).map(ChatConversation.fromJson).toList(),
      hasMore: json['has_more'] == true,
    );
  });

  /// Signature for subscribing to a private or presence channel.
  Future<Map<String, Object?>> authorizeChannel(
    String socketId,
    String channelName,
  ) => _guard(
    () async => _map(
      await session.postJson('/api/broadcasting/auth', {
        'socket_id': socketId,
        'channel_name': channelName,
      }),
    ),
  );
}
