import 'package:flutter/foundation.dart';

import '../../../core/utils/localized_text.dart';
import '../../../core/l10n/l10n.dart';

enum ConversationStatus {
  waiting,
  active,
  closed;

  static ConversationStatus parse(Object? value) => switch (value) {
    'active' => active,
    'closed' => closed,
    _ => waiting,
  };

  String get label => switch (this) {
    waiting => l10nNow.chatStatusWaiting,
    active => l10nNow.chatStatusActive,
    closed => l10nNow.chatStatusClosed,
  };
}

enum MessageKind {
  text,
  image,
  system,
  note;

  static MessageKind parse(Object? value) => switch (value) {
    'image' => image,
    'system' => system,
    'note' => note,
    _ => text,
  };
}

/// A photo in a message. Only the id comes from the server; the app builds
/// the download path itself (see `ChatApi.imageBytes`).
@immutable
class ChatImageRef {
  const ChatImageRef({
    required this.id,
    required this.width,
    required this.height,
  });

  static ChatImageRef? maybe(Object? json) {
    if (json is! Map) return null;
    final id = json['id'];
    // Only a UUID can end up in the download path
    if (id is! String || !_uuid.hasMatch(id)) return null;
    return ChatImageRef(
      id: id,
      width: (json['width'] as num?)?.toInt() ?? 1,
      height: (json['height'] as num?)?.toInt() ?? 1,
    );
  }

  static final _uuid = RegExp(
    r'^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$',
  );

  final String id;
  final int width;
  final int height;

  double get aspectRatio => height <= 0 ? 1 : width / height;
}

/// Where a message the user typed is on its way to the server.
enum SendState { sending, failed, sent }

@immutable
class ChatPerson {
  const ChatPerson({
    required this.id,
    required this.name,
    this.avatarUrl,
    this.division,
    this.jobTitle,
  });

  factory ChatPerson.fromJson(Map<String, Object?> json) => ChatPerson(
    id: (json['id']! as num).toInt(),
    name: json['name']! as String,
    avatarUrl: json['avatar_url'] as String?,
    division: json['division'] as String?,
    jobTitle: json['job_title'] as String?,
  );

  static ChatPerson? maybe(Object? json) =>
      json is Map ? ChatPerson.fromJson(json.cast<String, Object?>()) : null;

  final int id;
  final String name;
  final String? avatarUrl;
  final String? division;
  final String? jobTitle;

  String get initials {
    final words = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty);
    return words.take(2).map((w) => w[0].toUpperCase()).join();
  }
}

@immutable
class ChatDeskRef {
  const ChatDeskRef({required this.id, required this.code, required this.name});

  factory ChatDeskRef.fromJson(Map<String, Object?> json) => ChatDeskRef(
    id: (json['id']! as num).toInt(),
    code: json['code'] as String? ?? '',
    name: json['name']! as String,
  );

  final int id;
  final String code;
  final String name;
}

@immutable
class ChatMessage {
  const ChatMessage({
    required this.id,
    required this.conversationId,
    required this.kind,
    required this.body,
    required this.createdAt,
    this.sender,
    this.clientId,
    this.meta = const {},
    this.image,
    this.localImage,
    this.sendError,
    this.sendState = SendState.sent,
  });

  factory ChatMessage.fromJson(Map<String, Object?> json) => ChatMessage(
    id: (json['id']! as num).toInt(),
    conversationId: json['conversation_id']! as String,
    kind: MessageKind.parse(json['kind']),
    body: json['body'] as String? ?? '',
    sender: ChatPerson.maybe(json['sender']),
    clientId: json['client_id'] as String?,
    meta: (json['meta'] as Map?)?.cast<String, Object?>() ?? const {},
    image: ChatImageRef.maybe(json['image']),
    createdAt:
        DateTime.tryParse(json['created_at'] as String? ?? '')?.toLocal() ??
        DateTime.now(),
  );

  /// Server id; 0 while the message has not reached the server yet.
  final int id;
  final String conversationId;
  final MessageKind kind;
  final String body;
  final ChatPerson? sender;
  final String? clientId;
  final Map<String, Object?> meta;
  final ChatImageRef? image;

  /// The photo picked on this phone, shown until the server has it. Kept in
  /// memory only.
  final Uint8List? localImage;

  /// Why the server refused this message, when it did.
  final String? sendError;
  final DateTime createdAt;
  final SendState sendState;

  bool get isPending => id == 0;

  /// One line for lists, banners and notifications.
  String get preview => switch (kind) {
    MessageKind.image => body.isEmpty ? '📷 Photo' : '📷 $body',
    _ => body,
  };

  ChatMessage withState(SendState state, {String? error}) => ChatMessage(
    id: id,
    conversationId: conversationId,
    kind: kind,
    body: body,
    sender: sender,
    clientId: clientId,
    meta: meta,
    image: image,
    localImage: localImage,
    sendError: error,
    createdAt: createdAt,
    sendState: state,
  );
}

/// A conversation as lists show it.
@immutable
class ChatConversation {
  const ChatConversation({
    required this.id,
    required this.status,
    required this.desk,
    required this.requester,
    this.assignee,
    this.lastMessage,
    this.lastMessageAt,
    this.unread = 0,
    this.help,
  });

  factory ChatConversation.fromJson(Map<String, Object?> json) =>
      ChatConversation(
        id: json['id']! as String,
        status: ConversationStatus.parse(json['status']),
        desk: ChatDeskRef.fromJson((json['desk']! as Map).cast()),
        requester: ChatPerson.fromJson((json['requester']! as Map).cast()),
        assignee: ChatPerson.maybe(json['assignee']),
        lastMessage: json['last_message'] is Map
            ? ChatMessage.fromJson((json['last_message']! as Map).cast())
            : null,
        lastMessageAt: _date(json['last_message_at']),
        unread: (json['unread'] as num?)?.toInt() ?? 0,
        help: json['help'] is Map
            ? ConversationHelp.fromJson((json['help']! as Map).cast())
            : null,
      );

  final String id;
  final ConversationStatus status;
  final ChatDeskRef desk;
  final ChatPerson requester;
  final ChatPerson? assignee;
  final ChatMessage? lastMessage;
  final DateTime? lastMessageAt;
  final int unread;

  /// The help answer the person read before writing, for the agent.
  final ConversationHelp? help;

  ChatConversation copyWith({
    ChatMessage? lastMessage,
    DateTime? lastMessageAt,
    int? unread,
  }) => ChatConversation(
    id: id,
    status: status,
    desk: desk,
    requester: requester,
    assignee: assignee,
    lastMessage: lastMessage ?? this.lastMessage,
    lastMessageAt: lastMessageAt ?? this.lastMessageAt,
    unread: unread ?? this.unread,
  );

  /// Keeps the viewer's unread count, which update events don't carry.
  ChatConversation updatedFrom(ChatConversation fresh) => ChatConversation(
    id: id,
    status: fresh.status,
    desk: fresh.desk,
    requester: fresh.requester,
    assignee: fresh.assignee,
    lastMessage: fresh.lastMessage ?? lastMessage,
    lastMessageAt: fresh.lastMessageAt ?? lastMessageAt,
    unread: unread,
  );
}

/// What the viewer may do in one conversation; the server decides.
@immutable
class ChatPermissions {
  const ChatPermissions({
    this.reply = false,
    this.note = false,
    this.close = false,
    this.seeInternal = false,
  });

  factory ChatPermissions.fromJson(Map<String, Object?> json) =>
      ChatPermissions(
        reply: json['reply'] == true,
        note: json['note'] == true,
        close: json['close'] == true,
        seeInternal: json['see_internal'] == true,
      );

  final bool reply;
  final bool note;
  final bool close;
  final bool seeInternal;
}

@immutable
class ReadMarks {
  const ReadMarks({this.deliveredId = 0, this.readId = 0});

  factory ReadMarks.fromJson(Object? json) {
    final map = (json as Map?)?.cast<String, Object?>() ?? const {};
    return ReadMarks(
      deliveredId: (map['delivered_id'] as num?)?.toInt() ?? 0,
      readId: (map['read_id'] as num?)?.toInt() ?? 0,
    );
  }

  final int deliveredId;
  final int readId;

  ReadMarks merge(int delivered, int read) => ReadMarks(
    deliveredId: delivered > deliveredId ? delivered : deliveredId,
    readId: read > readId ? read : readId,
  );
}

/// The person who asked, or the helpdesk answering.
enum ViewerRole { requester, agent }

/// One conversation for the person looking at it.
@immutable
class ConversationDetail {
  const ConversationDetail({
    required this.conversation,
    required this.viewerRole,
    required this.can,
    required this.requesterMarks,
    required this.agentMarks,
  });

  factory ConversationDetail.fromJson(Map<String, Object?> json) {
    final receipts = (json['receipts'] as Map?)?.cast<String, Object?>();
    return ConversationDetail(
      conversation: ChatConversation.fromJson(json),
      viewerRole: json['viewer_role'] == 'agent'
          ? ViewerRole.agent
          : ViewerRole.requester,
      can: ChatPermissions.fromJson(
        (json['can'] as Map?)?.cast<String, Object?>() ?? const {},
      ),
      requesterMarks: ReadMarks.fromJson(receipts?['requester']),
      agentMarks: ReadMarks.fromJson(receipts?['agent']),
    );
  }

  final ChatConversation conversation;
  final ViewerRole viewerRole;
  final ChatPermissions can;
  final ReadMarks requesterMarks;
  final ReadMarks agentMarks;

  /// Ticks for my own messages come from the other side's marks.
  ReadMarks get otherSideMarks =>
      viewerRole == ViewerRole.requester ? agentMarks : requesterMarks;

  ConversationDetail copyWith({
    ReadMarks? requesterMarks,
    ReadMarks? agentMarks,
  }) => ConversationDetail(
    conversation: conversation,
    viewerRole: viewerRole,
    can: can,
    requesterMarks: requesterMarks ?? this.requesterMarks,
    agentMarks: agentMarks ?? this.agentMarks,
  );
}

/// The help topic and question someone read before asking the helpdesk.
@immutable
class ConversationHelp {
  const ConversationHelp({this.topic, this.question});

  factory ConversationHelp.fromJson(Map<String, Object?> json) =>
      ConversationHelp(
        topic: json['topic'] == null
            ? null
            : LocalizedText.fromJson(json['topic']),
        question: json['question'] == null
            ? null
            : LocalizedText.fromJson(json['question']),
      );

  final LocalizedText? topic;
  final LocalizedText? question;
}

/// A chat about to start from a help answer that didn't help: the first
/// message goes to the helpdesk, shown as [deskName].
@immutable
class HelpEscalation {
  const HelpEscalation({
    required this.articleId,
    required this.deskName,
    required this.question,
  });

  final int articleId;
  final String deskName;
  final String question;
}

/// The helpdesk's own desk, when the signed-in user is the helpdesk.
@immutable
class AgentDesk {
  const AgentDesk({
    required this.id,
    required this.name,
    this.open = 0,
    this.unread = 0,
  });

  factory AgentDesk.fromJson(Map<String, Object?> json) => AgentDesk(
    id: (json['id']! as num).toInt(),
    name: json['name']! as String,
    open: (json['open'] as num?)?.toInt() ?? 0,
    unread: (json['unread'] as num?)?.toInt() ?? 0,
  );

  final int id;

  /// What employees see instead of the helpdesk's own name.
  final String name;

  /// Chats not closed yet.
  final int open;

  /// Open chats with a message not read yet.
  final int unread;
}

/// One line of the handling history.
@immutable
class ChatHistoryEntry {
  const ChatHistoryEntry({
    required this.action,
    required this.createdAt,
    this.actor,
    this.fromAgent,
    this.toAgent,
    this.note,
  });

  factory ChatHistoryEntry.fromJson(Map<String, Object?> json) {
    String? name(Object? v) => (v as Map?)?['name'] as String?;
    return ChatHistoryEntry(
      action: json['action']! as String,
      createdAt: _date(json['created_at']) ?? DateTime.now(),
      actor: name(json['actor']),
      fromAgent: name(json['from_agent']),
      toAgent: name(json['to_agent']),
      note: json['note'] as String?,
    );
  }

  final String action;
  final DateTime createdAt;
  final String? actor;
  final String? fromAgent;
  final String? toAgent;
  final String? note;

  String get description {
    final t = l10nNow;
    final who = actor ?? t.chatSystem;
    return switch (action) {
      'opened' => t.chatLogOpened(who),
      'claimed' => t.chatLogClaimed(who),
      'transfer_requested' => t.chatLogTransferRequested(who, toAgent ?? '-'),
      'transfer_accepted' => t.chatLogTransferAccepted(who, fromAgent ?? '-'),
      'transfer_declined' => t.chatLogTransferDeclined(who),
      'transfer_expired' => t.chatLogTransferExpired(toAgent ?? '-'),
      'transfer_cancelled' => t.chatLogTransferCancelled(toAgent ?? '-'),
      'released' => t.chatLogReleased(who),
      'closed' => t.chatLogClosed(who),
      'reopened' => t.chatLogReopened(who),
      'reassigned' => t.chatLogReassigned(who, toAgent ?? '-'),
      _ => action,
    };
  }
}

/// The helpdesk's lists.
enum AgentBox {
  open,
  closed;

  String get label => switch (this) {
    open => l10nNow.chatBoxOpen,
    closed => l10nNow.chatBoxClosed,
  };
}

DateTime? _date(Object? value) =>
    value is String ? DateTime.tryParse(value)?.toLocal() : null;
