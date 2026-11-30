import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:uuid/uuid.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/media/photo_picker.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../application/chat_controller.dart';
import '../data/chat_api.dart';
import '../data/chat_realtime.dart';
import '../domain/chat_models.dart';
import 'chat_sheets.dart';
import 'widgets/chat_widgets.dart';
import '../../../core/l10n/l10n.dart';

/// One conversation. Opened with [conversationId], or with [newHelp] before
/// the first message exists (from a help answer that didn't help); going back
/// before sending leaves nothing behind.
class ChatRoomPage extends StatefulWidget {
  const ChatRoomPage({
    super.key,
    required this.controller,
    this.conversationId,
    this.newHelp,
  }) : assert(conversationId != null || newHelp != null);

  final ChatController controller;
  final String? conversationId;
  final HelpEscalation? newHelp;

  @override
  State<ChatRoomPage> createState() => _ChatRoomPageState();
}

class _ChatRoomPageState extends State<ChatRoomPage> {
  ChatController get _chat => widget.controller;
  ChatApi get _api => _chat.api;

  late String? _id = widget.conversationId;
  ConversationDetail? _detail;
  List<ChatMessage> _messages = const [];
  bool _hasOlder = false;
  bool _loadingOlder = false;
  bool _busy = false;
  String? _error;

  /// First message of a new chat, kept here until the server creates it.
  ChatMessage? _firstMessage;

  StreamSubscription<ChatSignal>? _signals;
  final _scroll = ScrollController();
  int _lastReadSent = 0;

  @override
  void initState() {
    super.initState();
    _signals = _chat.signals.listen(_onSignal);
    _chat.addListener(_onControllerChange);
    _scroll.addListener(_onScroll);
    if (_id != null) {
      _chat.setOpenConversation(_id);
      _load();
    }
  }

  @override
  void dispose() {
    _signals?.cancel();
    _chat.removeListener(_onControllerChange);
    if (_chat.openConversationId == _id) _chat.setOpenConversation(null);
    _scroll.dispose();
    super.dispose();
  }

  // Outbox changed (sending → failed, or sent)
  void _onControllerChange() {
    if (mounted) setState(() {});
  }

  Future<void> _load() async {
    final id = _id!;
    try {
      final results = await Future.wait([
        _api.conversation(id),
        _api.messages(id),
      ]);
      if (!mounted) return;
      final page = results[1] as Paged<ChatMessage>;
      setState(() {
        _detail = results[0] as ConversationDetail;
        _messages = page.items;
        _hasOlder = page.hasMore;
        _error = null;
      });
      _markRead();
    } on ChatApiException catch (error) {
      if (mounted) setState(() => _error = error.message);
    }
  }

  Future<void> _refreshDetail() async {
    final id = _id;
    if (id == null) return;
    try {
      final detail = await _api.conversation(id);
      if (mounted) setState(() => _detail = detail);
    } on ChatApiException catch (error) {
      // Lost access, e.g. the admin picked someone else as the helpdesk
      if (error.status == 404 && mounted) Navigator.of(context).maybePop();
    }
  }

  /// Picks up messages sent while the socket was down.
  Future<void> _catchUp() async {
    final id = _id;
    if (id == null) return;
    final lastId = _messages.isEmpty ? 0 : _messages.last.id;
    try {
      var page = await _api.messages(id, afterId: lastId);
      final fresh = [...page.items];
      while (page.hasMore && fresh.isNotEmpty) {
        page = await _api.messages(id, afterId: fresh.last.id);
        fresh.addAll(page.items);
      }
      for (final m in fresh) {
        _merge(m);
      }
      await _refreshDetail();
      _markRead();
    } on ChatApiException catch (error) {
      debugPrint('Catch-up failed: $error');
    }
  }

  void _onScroll() {
    // The list is reversed: the top of the chat is the end of the scroll
    if (_scroll.position.pixels > _scroll.position.maxScrollExtent - 300) {
      _loadOlder();
    }
  }

  Future<void> _loadOlder() async {
    final id = _id;
    if (id == null || !_hasOlder || _loadingOlder || _messages.isEmpty) return;
    _loadingOlder = true;
    try {
      final page = await _api.messages(id, beforeId: _messages.first.id);
      if (mounted) {
        setState(() {
          _messages = [...page.items, ..._messages];
          _hasOlder = page.hasMore;
        });
      }
    } on ChatApiException catch (error) {
      debugPrint('Older messages failed: $error');
    } finally {
      _loadingOlder = false;
    }
  }

  void _onSignal(ChatSignal signal) {
    final id = _id;
    switch (signal) {
      case MessageSignal(:final message) when message.conversationId == id:
        _merge(message);
        _markRead();
      case ConversationSignal(:final conversation) when conversation.id == id:
        _refreshDetail();
      case ReceiptSignal(:final conversationId) when conversationId == id:
        final detail = _detail;
        if (detail == null) return;
        setState(() {
          _detail = signal.isRequester
              ? detail.copyWith(
                  requesterMarks: detail.requesterMarks.merge(
                    signal.deliveredId,
                    signal.readId,
                  ),
                )
              : detail.copyWith(
                  agentMarks: detail.agentMarks.merge(
                    signal.deliveredId,
                    signal.readId,
                  ),
                );
        });
      case ResyncSignal():
        _catchUp();
      default:
        break;
    }
  }

  void _merge(ChatMessage message) {
    if (!mounted) return;
    if (_messages.any((m) => m.id == message.id)) return;
    setState(() {
      _messages = [..._messages, message]..sort((a, b) => a.id.compareTo(b.id));
    });
  }

  void _markRead() {
    final id = _id;
    if (id == null || _messages.isEmpty) return;
    final latest = _messages.last.id;
    if (latest <= _lastReadSent) return;
    _lastReadSent = latest;
    _api
        .markRead(id, deliveredId: latest, readId: latest)
        .catchError((Object e) => debugPrint('Mark read failed: $e'));
  }

  void _send(String text, bool note) {
    final id = _id;
    if (id == null) {
      _startNew(text);
      return;
    }
    _chat.queue(id, text, note: note);
    _jumpToBottom();
  }

  Future<void> _sendPhoto() async {
    final id = _id;
    if (id == null) return;
    final PickedPhoto? photo;
    try {
      photo = await pickPhoto(
        context,
        maxSide: 2048,
        maxBytes: _chat.maxImageBytes,
      );
    } on PhotoPickException catch (error) {
      _toast(error.message);
      return;
    }
    if (photo == null || !mounted) return;
    final caption = await Navigator.of(context).push<String>(
      MaterialPageRoute(
        fullscreenDialog: true,
        builder: (_) =>
            _PhotoPreviewPage(bytes: photo!.bytes, maxLength: _chat.maxBody),
      ),
    );
    if (caption == null) return;
    _chat.queueImage(id, photo.bytes, photo.contentType, caption);
    _jumpToBottom();
  }

  /// First message after a help answer: creates the conversation with the
  /// answer's call center, then this room becomes a normal one.
  Future<void> _startNew(String text, {String? clientId}) async {
    final help = widget.newHelp!;
    final message = ChatMessage(
      id: 0,
      conversationId: '',
      kind: MessageKind.text,
      body: text,
      clientId: clientId ?? const Uuid().v4(),
      createdAt: DateTime.now(),
      sendState: SendState.sending,
    );
    setState(() => _firstMessage = message);
    try {
      final (detail, sent) = await _api.escalate(
        help.articleId,
        text,
        message.clientId!,
      );
      if (!mounted) return;
      setState(() {
        _id = detail.conversation.id;
        _detail = detail;
        _firstMessage = null;
      });
      _chat.setOpenConversation(_id);
      unawaited(_chat.loadMine());
      await _load();
      _merge(sent);
    } on ChatApiException catch (error) {
      if (!mounted) return;
      setState(() => _firstMessage = message.withState(SendState.failed));
      _toast(error.message);
    }
  }

  void _jumpToBottom() {
    if (_scroll.hasClients) {
      _scroll.animateTo(
        0,
        duration: const Duration(milliseconds: 200),
        curve: Curves.easeOut,
      );
    }
  }

  Future<void> _run(
    Future<ConversationDetail> Function() action, {
    String? done,
  }) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final detail = await action();
      if (!mounted) return;
      setState(() => _detail = detail);
      if (done != null) _toast(done);
      unawaited(_chat.loadAgentDesks());
    } on ChatApiException catch (error) {
      _toast(error.message);
      unawaited(_refreshDetail());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _toast(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _close() async {
    final requester = _detail?.viewerRole == ViewerRole.requester;
    final ok = await confirm(
      context,
      title: requester ? l10nNow.chatDoneTitle : l10nNow.chatCloseTitle,
      body: requester ? l10nNow.chatDoneBody : l10nNow.chatCloseBody,
      action: requester ? l10nNow.chatMarkDone : l10nNow.chatClose,
    );
    if (ok) await _run(() => _api.close(_id!), done: l10nNow.chatClosed);
  }

  void _failedOptions(ChatMessage message) {
    showModalBottomSheet<void>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.refresh),
              title: Text(context.l10n.chatSendAgain),
              onTap: () {
                Navigator.pop(context);
                if (message.conversationId.isEmpty) {
                  _startNew(message.body, clientId: message.clientId);
                } else {
                  _chat.retry(message);
                }
              },
            ),
            ListTile(
              leading: const Icon(Icons.delete_outline),
              title: Text(context.l10n.chatDelete),
              onTap: () {
                Navigator.pop(context);
                if (message.conversationId.isEmpty) {
                  setState(() => _firstMessage = null);
                } else {
                  _chat.discard(message);
                }
              },
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final detail = _detail;
    final c = detail?.conversation;
    final isRequester =
        detail == null || detail.viewerRole == ViewerRole.requester;
    final title = c == null
        ? widget.newHelp?.deskName ?? context.l10n.chatTitle
        : isRequester
        ? c.desk.name
        : c.requester.name;
    final subtitle = c == null
        ? context.l10n.chatFirstMessage
        : isRequester
        ? c.status.label
        : [
            if (c.requester.division != null) c.requester.division!,
            c.status.label,
          ].join(' · ');

    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        titleSpacing: 0,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: AppText.subtitle,
              overflow: TextOverflow.ellipsis,
            ),
            Text(
              subtitle,
              style: AppText.label,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
        actions: [
          ValueListenableBuilder(
            valueListenable: _chat.realtime.connected,
            builder: (context, connected, _) => connected
                ? const SizedBox.shrink()
                : Padding(
                    padding: EdgeInsets.only(right: 4),
                    child: Tooltip(
                      message: context.l10n.chatConnecting,
                      child: Icon(Icons.cloud_off, color: AppColors.inkFaint),
                    ),
                  ),
          ),
          if (detail != null) _menu(detail),
        ],
        bottom: _busy
            ? const PreferredSize(
                preferredSize: Size.fromHeight(2),
                child: LinearProgressIndicator(minHeight: 2),
              )
            : null,
      ),
      body: Column(
        children: [
          if (detail != null) ..._banners(detail),
          Expanded(child: _body()),
          _composer(detail),
        ],
      ),
    );
  }

  Widget _menu(ConversationDetail detail) {
    final can = detail.can;
    final items = <PopupMenuEntry<VoidCallback>>[
      if (can.close)
        PopupMenuItem(
          value: _close,
          child: Text(
            detail.viewerRole == ViewerRole.requester
                ? context.l10n.chatMarkDone
                : context.l10n.chatCloseMenu,
          ),
        ),
      if (can.seeInternal)
        PopupMenuItem(
          value: () => showHistorySheet(
            context: context,
            api: _api,
            conversationId: detail.conversation.id,
          ),
          child: Text(context.l10n.chatHistory),
        ),
    ];
    if (items.isEmpty) return const SizedBox.shrink();
    return PopupMenuButton<VoidCallback>(
      enabled: !_busy,
      onSelected: (action) => action(),
      itemBuilder: (_) => items,
    );
  }

  List<Widget> _banners(ConversationDetail detail) {
    final help = detail.conversation.help;
    return [
      if (help?.question != null && detail.viewerRole != ViewerRole.requester)
        _Banner(
          icon: Icons.help_outline_rounded,
          text: context.l10n.chatFromHelpBot(
            [
              if (help!.topic != null) help.topic!.now,
              help.question!.now,
            ].join(' · '),
          ),
          actions: const [],
        ),
    ];
  }

  Widget _composer(ConversationDetail? detail) {
    final c = detail?.conversation;
    final lockedReason =
        detail?.viewerRole == ViewerRole.agent &&
            c?.status == ConversationStatus.closed
        ? context.l10n.chatIsClosed
        : null;
    return ChatComposer(
      onSend: _send,
      // A photo needs an existing chat; the first message is text
      onPhoto: _id == null ? null : _sendPhoto,
      maxLength: _chat.maxBody,
      canReply: detail == null || detail.can.reply,
      canNote: detail?.can.note ?? false,
      lockedReason: lockedReason,
    );
  }

  Widget _body() {
    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.page),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, style: AppText.body, textAlign: TextAlign.center),
              const SizedBox(height: AppSpacing.md),
              OutlinedButton(
                onPressed: _load,
                child: Text(context.l10n.commonTryAgain),
              ),
            ],
          ),
        ),
      );
    }
    if (_id != null && _detail == null) {
      return const Center(child: CircularProgressIndicator());
    }

    final known = _messages.map((m) => m.clientId).whereType<String>().toSet();
    final pending = [
      ?_firstMessage,
      if (_id != null)
        ..._chat.pendingFor(_id!).where((m) => !known.contains(m.clientId)),
    ];
    final all = [..._messages, ...pending];

    if (all.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.page * 2),
          child: Text(
            widget.newHelp != null
                ? context.l10n.chatAfterHelp(widget.newHelp!.question)
                : context.l10n.chatWriteQuestion,
            textAlign: TextAlign.center,
            style: AppText.caption,
          ),
        ),
      );
    }

    // Newest first because the list is reversed (starts at the bottom)
    final items = <Widget>[];
    for (var i = all.length - 1; i >= 0; i--) {
      final m = all[i];
      final prev = i > 0 ? all[i - 1] : null;
      items.add(_messageWidget(m, prev));
      if (prev == null || !_sameDay(prev.createdAt, m.createdAt)) {
        items.add(CenterNote(_dayLabel(m.createdAt)));
      }
    }
    if (_hasOlder) {
      items.add(
        const Padding(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
        ),
      );
    }

    return ColoredBox(
      color: AppColors.background,
      child: LayoutBuilder(
        builder: (context, constraints) => ListView(
          controller: _scroll,
          reverse: true,
          padding: EdgeInsets.symmetric(
            vertical: AppSpacing.md,
            horizontal: sideGutter(
              constraints.maxWidth,
              ContentWidth.medium,
              min: 0,
            ),
          ),
          children: items,
        ),
      ),
    );
  }

  Widget _messageWidget(ChatMessage m, ChatMessage? prev) {
    if (m.kind == MessageKind.system) return CenterNote(m.body);

    final myId = _chat.userId;
    final mine = m.isPending || m.sender?.id == myId;
    final detail = _detail;
    final c = detail?.conversation;

    String? label;
    final sameSender =
        prev != null &&
        prev.kind != MessageKind.system &&
        prev.sender?.id == m.sender?.id &&
        prev.kind == m.kind;
    if (!mine && !sameSender && m.kind != MessageKind.note && c != null) {
      final fromRequester = m.sender?.id == c.requester.id;
      label = detail!.viewerRole == ViewerRole.requester
          ? m.sender?.name ?? c.desk.name
          : fromRequester
          ? null
          : m.sender?.name;
    }

    var ticks = 0;
    if (mine && !m.isPending && detail != null) {
      final marks = detail.otherSideMarks;
      ticks = m.id <= marks.readId
          ? 3
          : m.id <= marks.deliveredId
          ? 2
          : 1;
    }

    return MessageBubble(
      key: ValueKey(m.isPending ? m.clientId : m.id),
      message: m,
      mine: mine,
      senderLabel: label,
      ticks: ticks,
      loadImage: _chat.images.load,
      onRetry: m.sendState == SendState.failed ? () => _failedOptions(m) : null,
    );
  }
}

bool _sameDay(DateTime a, DateTime b) =>
    a.year == b.year && a.month == b.month && a.day == b.day;

String _dayLabel(DateTime d) {
  final now = DateTime.now();
  if (_sameDay(d, now)) return l10nNow.chatToday;
  if (_sameDay(d, now.subtract(const Duration(days: 1)))) {
    return l10nNow.chatYesterday;
  }
  return formatShortDate(d);
}

class _Banner extends StatelessWidget {
  const _Banner({
    required this.icon,
    required this.text,
    required this.actions,
  });

  final IconData icon;
  final String text;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: AppColors.primarySoft,
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.lg,
        AppSpacing.md,
        AppSpacing.sm,
        AppSpacing.xs,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, size: 20, color: AppColors.primary),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: Text(
                  text,
                  style: AppText.caption.copyWith(color: AppColors.ink),
                ),
              ),
            ],
          ),
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            spacing: AppSpacing.sm,
            children: actions,
          ),
        ],
      ),
    );
  }
}

/// The picked photo before sending, with an optional caption. Pops with the
/// caption ('' for none), or null when cancelled.
class _PhotoPreviewPage extends StatefulWidget {
  const _PhotoPreviewPage({required this.bytes, required this.maxLength});

  final Uint8List bytes;
  final int maxLength;

  @override
  State<_PhotoPreviewPage> createState() => _PhotoPreviewPageState();
}

class _PhotoPreviewPageState extends State<_PhotoPreviewPage> {
  final _caption = TextEditingController();

  @override
  void dispose() {
    _caption.dispose();
    super.dispose();
  }

  void _send() => Navigator.pop(context, _caption.text.trim());

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        title: Text(context.l10n.chatSendPhoto),
      ),
      body: Column(
        children: [
          Expanded(
            child: InteractiveViewer(
              maxScale: 5,
              child: Center(child: Image.memory(widget.bytes)),
            ),
          ),
          SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.all(AppSpacing.md),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Expanded(
                    child: TextField(
                      controller: _caption,
                      minLines: 1,
                      maxLines: 4,
                      maxLength: widget.maxLength,
                      textCapitalization: TextCapitalization.sentences,
                      style: AppText.body.copyWith(color: Colors.white),
                      decoration: InputDecoration(
                        counterText: '',
                        hintText: context.l10n.chatCaption,
                        hintStyle: AppText.body.copyWith(color: Colors.white54),
                        filled: true,
                        fillColor: Colors.white12,
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 10,
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(AppRadius.xl),
                          borderSide: BorderSide.none,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  IconButton.filled(
                    onPressed: _send,
                    tooltip: context.l10n.chatSend,
                    style: IconButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      fixedSize: const Size(44, 44),
                    ),
                    icon: const Icon(Icons.send_rounded, size: 20),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
