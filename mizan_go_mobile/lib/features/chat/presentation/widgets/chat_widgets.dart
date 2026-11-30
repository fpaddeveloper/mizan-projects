import 'dart:math' as math;
import 'dart:typed_data';

import 'package:flutter/material.dart';

import '../../../../core/layout/responsive.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_dimens.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../core/widgets/person_avatar.dart';
import '../../domain/chat_models.dart';
import '../../../../core/l10n/l10n.dart';

/// `13:05` today, `Yesterday`, otherwise `5 Nov`.
String chatTimeLabel(DateTime time) {
  final now = DateTime.now();
  final today = DateTime(now.year, now.month, now.day);
  final day = DateTime(time.year, time.month, time.day);
  final diff = today.difference(day).inDays;
  if (diff == 0) return formatTime(time);
  if (diff == 1) return l10nNow.chatYesterday;
  return '${time.day} ${monthShort(time.month)}';
}

class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key});

  final ConversationStatus status;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (status) {
      ConversationStatus.waiting => (
        AppColors.gold.withValues(alpha: 0.16),
        AppColors.warning,
      ),
      ConversationStatus.active => (AppColors.primarySoft, AppColors.primary),
      ConversationStatus.closed => (AppColors.background, AppColors.inkMuted),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Text(status.label, style: AppText.label.copyWith(color: fg)),
    );
  }
}

class UnreadBadge extends StatelessWidget {
  const UnreadBadge(this.count, {super.key});

  final int count;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: const BoxConstraints(minWidth: 20),
      height: 20,
      padding: const EdgeInsets.symmetric(horizontal: 6),
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Text(
        count > 99 ? '99+' : '$count',
        style: AppText.label.copyWith(color: AppColors.onDark, fontSize: 11),
      ),
    );
  }
}

/// One row of a conversation list. [agentView] shows the person asking
/// instead of the helpdesk's name.
class ConversationTile extends StatelessWidget {
  const ConversationTile({
    super.key,
    required this.conversation,
    required this.agentView,
    required this.onTap,
    this.myId,
  });

  final ChatConversation conversation;
  final bool agentView;
  final VoidCallback onTap;
  final int? myId;

  @override
  Widget build(BuildContext context) {
    final c = conversation;
    final title = agentView ? c.requester.name : c.desk.name;
    final last = c.lastMessage;
    final preview = switch (last) {
      null => '',
      ChatMessage(kind: MessageKind.system) => last.body,
      _ when last.sender?.id == myId => context.l10n.chatYou(last.preview),
      _ => last.preview,
    };
    final sub = agentView ? c.requester.division : null;

    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.page,
          vertical: AppSpacing.md,
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            PersonAvatar(
              initials: agentView
                  ? c.requester.initials
                  : _initials(c.desk.name),
              photoUrl: agentView ? c.requester.avatarUrl : null,
              size: 44,
              background: agentView ? AppColors.primary : AppColors.navy,
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          title,
                          style: AppText.subtitle,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      if (c.lastMessageAt != null)
                        Text(
                          chatTimeLabel(c.lastMessageAt!),
                          style: AppText.caption.copyWith(
                            color: c.unread > 0
                                ? AppColors.primary
                                : AppColors.inkMuted,
                          ),
                        ),
                    ],
                  ),
                  if (sub != null && sub.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      sub,
                      style: AppText.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          preview,
                          style: AppText.caption.copyWith(
                            color: c.unread > 0 ? AppColors.ink : null,
                            fontWeight: c.unread > 0 ? FontWeight.w600 : null,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      if (c.unread > 0)
                        UnreadBadge(c.unread)
                      else
                        StatusChip(c.status),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Loads a chat photo's bytes (memory cache, then the API).
typedef ChatImageLoader = Future<Uint8List> Function(
  ChatImageRef image, {
  bool thumb,
});

/// A chat bubble. Mine sit right in blue, theirs left in white, internal
/// notes in yellow with a label.
class MessageBubble extends StatelessWidget {
  const MessageBubble({
    super.key,
    required this.message,
    required this.mine,
    required this.senderLabel,
    required this.ticks,
    required this.loadImage,
    this.onRetry,
  });

  final ChatMessage message;
  final bool mine;

  /// Shown above other people's bubbles, e.g. "Call Center FPAD · Budi".
  final String? senderLabel;

  /// 0 = none, 1 = sent, 2 = delivered, 3 = read.
  final int ticks;
  final ChatImageLoader loadImage;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final note = message.kind == MessageKind.note;
    final photo = message.kind == MessageKind.image;
    final maxWidth = math.min(MediaQuery.sizeOf(context).width * 0.78, 520.0);
    final bg = note
        ? AppColors.gold.withValues(alpha: 0.18)
        : mine
        ? AppColors.primary
        : AppColors.surface;
    final fg = mine && !note ? AppColors.onDark : AppColors.ink;
    final meta = mine && !note ? AppColors.onDarkMuted : AppColors.inkMuted;

    final bubble = Container(
      constraints: BoxConstraints(maxWidth: maxWidth),
      padding: photo
          ? const EdgeInsets.fromLTRB(4, 4, 4, 6)
          : const EdgeInsets.fromLTRB(12, 8, 12, 6),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.only(
          topLeft: const Radius.circular(AppRadius.lg),
          topRight: const Radius.circular(AppRadius.lg),
          bottomLeft: Radius.circular(mine ? AppRadius.lg : 4),
          bottomRight: Radius.circular(mine ? 4 : AppRadius.lg),
        ),
        border: mine && !note ? null : Border.all(color: AppColors.line),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          if (note)
            Padding(
              padding: const EdgeInsets.only(bottom: 4),
              child: Text(
                mine
                    ? context.l10n.chatInternalNote
                    : context.l10n.chatInternalNoteBy(
                        message.sender?.name ?? '',
                      ),
                style: AppText.label.copyWith(color: AppColors.warning),
              ),
            ),
          if (photo)
            ChatPhoto(
              image: message.image,
              localBytes: message.localImage,
              loadImage: loadImage,
              maxWidth: math.min(maxWidth - 8, 280),
            ),
          if (message.body.isNotEmpty)
            Padding(
              padding: photo
                  ? const EdgeInsets.fromLTRB(8, 6, 8, 0)
                  : EdgeInsets.zero,
              child: Text(
                message.body,
                style: AppText.body.copyWith(color: fg),
              ),
            ),
          const SizedBox(height: 2),
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (photo) const SizedBox(width: 8),
              Text(
                formatTime(message.createdAt),
                style: AppText.label.copyWith(
                  color: meta,
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                ),
              ),
              if (mine && !note) ...[
                const SizedBox(width: 4),
                _Ticks(state: message.sendState, ticks: ticks, color: meta),
              ],
            ],
          ),
        ],
      ),
    );

    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.lg,
        vertical: 3,
      ),
      child: Column(
        crossAxisAlignment: mine
            ? CrossAxisAlignment.end
            : CrossAxisAlignment.start,
        children: [
          if (senderLabel != null)
            Padding(
              padding: const EdgeInsets.only(left: 4, bottom: 2, top: 4),
              child: Text(senderLabel!, style: AppText.label),
            ),
          bubble,
          if (message.sendState == SendState.failed)
            TextButton.icon(
              onPressed: onRetry,
              icon: const Icon(
                Icons.error_outline,
                size: 16,
                color: AppColors.danger,
              ),
              label: Text(
                message.sendError == null
                    ? context.l10n.chatNotSent
                    : context.l10n.chatNotSentBecause('${message.sendError}'),
                style: AppText.label.copyWith(color: AppColors.dangerText),
              ),
            ),
        ],
      ),
    );
  }
}

/// A photo inside a bubble: the small version, or the picked bytes while
/// sending. Tap opens it full screen.
class ChatPhoto extends StatefulWidget {
  const ChatPhoto({
    super.key,
    required this.image,
    required this.localBytes,
    required this.loadImage,
    required this.maxWidth,
  });

  final ChatImageRef? image;
  final Uint8List? localBytes;
  final ChatImageLoader loadImage;
  final double maxWidth;

  @override
  State<ChatPhoto> createState() => _ChatPhotoState();
}

class _ChatPhotoState extends State<ChatPhoto> {
  Future<Uint8List>? _bytes;

  @override
  void initState() {
    super.initState();
    _start();
  }

  @override
  void didUpdateWidget(ChatPhoto old) {
    super.didUpdateWidget(old);
    if (old.image?.id != widget.image?.id ||
        old.localBytes != widget.localBytes) {
      _start();
    }
  }

  void _start() {
    final local = widget.localBytes;
    final image = widget.image;
    _bytes = local != null
        ? Future.value(local)
        : image != null
        ? widget.loadImage(image, thumb: true)
        : null;
  }

  void _open() {
    final image = widget.image;
    final local = widget.localBytes;
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        fullscreenDialog: true,
        builder: (_) => ChatPhotoViewer(
          bytes: local != null
              ? Future.value(local)
              : widget.loadImage(image!, thumb: false),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ratio = (widget.image?.aspectRatio ?? 4 / 3).clamp(0.5, 2.0);
    final width = widget.maxWidth;
    return Semantics(
      label: context.l10n.chatPhoto,
      image: true,
      button: true,
      child: GestureDetector(
        onTap: _bytes == null ? null : _open,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(AppRadius.lg - 2),
          child: SizedBox(
            width: width,
            height: width / ratio,
            child: FutureBuilder<Uint8List>(
              future: _bytes,
              builder: (context, snap) {
                if (snap.hasData) {
                  return Image.memory(
                    snap.data!,
                    fit: BoxFit.cover,
                    gaplessPlayback: true,
                  );
                }
                return ColoredBox(
                  color: AppColors.line,
                  child: Center(
                    child: snap.hasError
                        ? IconButton(
                            tooltip: context.l10n.chatLoadAgain,
                            onPressed: () => setState(_start),
                            icon: const Icon(
                              Icons.refresh,
                              color: AppColors.inkMuted,
                            ),
                          )
                        : const SizedBox.square(
                            dimension: 22,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          ),
                  ),
                );
              },
            ),
          ),
        ),
      ),
    );
  }
}

/// Full-screen photo with pinch to zoom. On purpose there is no save or
/// share: chat photos may contain customer data.
class ChatPhotoViewer extends StatelessWidget {
  const ChatPhotoViewer({super.key, required this.bytes});

  final Future<Uint8List> bytes;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
      ),
      body: FutureBuilder<Uint8List>(
        future: bytes,
        builder: (context, snap) {
          if (snap.hasError) {
            return Center(
              child: Text(
                context.l10n.chatPhotoNotLoaded,
                style: TextStyle(color: Colors.white70),
              ),
            );
          }
          if (!snap.hasData) {
            return const Center(
              child: CircularProgressIndicator(color: Colors.white),
            );
          }
          return InteractiveViewer(
            maxScale: 5,
            child: Center(child: Image.memory(snap.data!)),
          );
        },
      ),
    );
  }
}

class _Ticks extends StatelessWidget {
  const _Ticks({required this.state, required this.ticks, required this.color});

  final SendState state;
  final int ticks;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final (icon, label, tint) = switch ((state, ticks)) {
      (SendState.sending, _) => (
        Icons.schedule,
        context.l10n.chatTickSending,
        color,
      ),
      (SendState.failed, _) => (
        Icons.error_outline,
        context.l10n.chatTickFailed,
        AppColors.errorOnDark,
      ),
      (_, >= 3) => (
        Icons.done_all,
        context.l10n.chatTickRead,
        AppColors.primaryLight,
      ),
      (_, 2) => (Icons.done_all, context.l10n.chatTickDelivered, color),
      _ => (Icons.done, context.l10n.chatTickSent, color),
    };
    return Semantics(
      label: label,
      child: Icon(icon, size: 14, color: tint),
    );
  }
}

/// Centered grey line for system messages and day breaks.
class CenterNote extends StatelessWidget {
  const CenterNote(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.page * 2,
        vertical: AppSpacing.sm,
      ),
      child: Center(
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
          decoration: BoxDecoration(
            color: AppColors.line.withValues(alpha: 0.6),
            borderRadius: BorderRadius.circular(AppRadius.pill),
          ),
          child: Text(
            text,
            textAlign: TextAlign.center,
            style: AppText.label.copyWith(fontWeight: FontWeight.w500),
          ),
        ),
      ),
    );
  }
}

/// Text field with a send button. Agents can switch to internal-note mode.
class ChatComposer extends StatefulWidget {
  const ChatComposer({
    super.key,
    required this.onSend,
    required this.maxLength,
    this.onPhoto,
    this.canNote = false,
    this.canReply = true,
    this.lockedReason,
  });

  final void Function(String text, bool note) onSend;

  /// Attach a photo. Null hides the button (e.g. before the chat exists).
  final VoidCallback? onPhoto;
  final int maxLength;
  final bool canNote;
  final bool canReply;

  /// Shown instead of the field when nobody here may write.
  final String? lockedReason;

  @override
  State<ChatComposer> createState() => _ChatComposerState();
}

class _ChatComposerState extends State<ChatComposer> {
  final _text = TextEditingController();
  late bool _note = !widget.canReply && widget.canNote;

  @override
  void didUpdateWidget(ChatComposer old) {
    super.didUpdateWidget(old);
    if (!widget.canReply && widget.canNote) _note = true;
    if (!widget.canNote) _note = false;
  }

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  void _send() {
    final text = _text.text.trim();
    if (text.isEmpty) return;
    widget.onSend(text, _note);
    _text.clear();
  }

  @override
  Widget build(BuildContext context) {
    final locked = widget.lockedReason;
    if (locked != null && !widget.canReply && !widget.canNote) {
      return _Bar(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: AppSpacing.md),
          child: Text(
            locked,
            textAlign: TextAlign.center,
            style: AppText.caption,
          ),
        ),
      );
    }
    return _Bar(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (widget.canNote && widget.canReply)
            Align(
              alignment: Alignment.centerLeft,
              child: Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: _NoteToggle(
                  note: _note,
                  onChanged: (v) => setState(() => _note = v),
                ),
              ),
            ),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (widget.onPhoto != null && widget.canReply && !_note)
                Padding(
                  padding: const EdgeInsets.only(right: 2),
                  child: IconButton(
                    onPressed: widget.onPhoto,
                    tooltip: context.l10n.chatSendAPhoto,
                    color: AppColors.inkMuted,
                    icon: const Icon(Icons.add_photo_alternate_outlined),
                  ),
                ),
              Expanded(
                child: TextField(
                  controller: _text,
                  minLines: 1,
                  maxLines: 5,
                  maxLength: widget.maxLength,
                  textCapitalization: TextCapitalization.sentences,
                  style: AppText.body,
                  decoration: InputDecoration(
                    counterText: '',
                    hintText: _note
                        ? context.l10n.chatWriteNote
                        : context.l10n.chatWriteMessage,
                    hintStyle: AppText.body.copyWith(color: AppColors.inkFaint),
                    filled: true,
                    fillColor: _note
                        ? AppColors.gold.withValues(alpha: 0.14)
                        : AppColors.background,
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
                tooltip: _note
                    ? context.l10n.chatSaveNote
                    : context.l10n.chatSend,
                style: IconButton.styleFrom(
                  backgroundColor: _note
                      ? AppColors.warning
                      : AppColors.primary,
                  fixedSize: const Size(44, 44),
                ),
                icon: Icon(
                  _note ? Icons.sticky_note_2_outlined : Icons.send_rounded,
                  size: 20,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _NoteToggle extends StatelessWidget {
  const _NoteToggle({required this.note, required this.onChanged});

  final bool note;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    Widget option(String label, bool value) {
      final selected = note == value;
      return GestureDetector(
        onTap: () => onChanged(value),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
          decoration: BoxDecoration(
            color: selected
                ? (value
                      ? AppColors.gold.withValues(alpha: 0.2)
                      : AppColors.primarySoft)
                : Colors.transparent,
            borderRadius: BorderRadius.circular(AppRadius.pill),
          ),
          child: Text(
            label,
            style: AppText.label.copyWith(
              color: selected
                  ? (value ? AppColors.warning : AppColors.primary)
                  : AppColors.inkMuted,
            ),
          ),
        ),
      );
    }

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        option(context.l10n.chatReply, false),
        option(context.l10n.chatInternalNote, true),
      ],
    );
  }
}

class _Bar extends StatelessWidget {
  const _Bar({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(top: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        top: false,
        child: MaxWidth(
          maxWidth: ContentWidth.medium,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.lg,
              AppSpacing.sm,
              AppSpacing.sm,
              AppSpacing.sm,
            ),
            child: child,
          ),
        ),
      ),
    );
  }
}

/// Up to two letters of [name], e.g. "HA" for "Human Agent".
String _initials(String name) => name
    .trim()
    .split(RegExp(r'\s+'))
    .where((w) => w.isNotEmpty)
    .take(2)
    .map((w) => w[0].toUpperCase())
    .join();
