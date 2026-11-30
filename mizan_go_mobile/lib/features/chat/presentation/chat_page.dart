import 'dart:async';

import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../application/chat_controller.dart';
import '../data/chat_api.dart';
import '../data/chat_realtime.dart';
import '../domain/chat_models.dart';
import 'chat_room_page.dart';
import 'widgets/chat_widgets.dart';
import '../../../core/l10n/l10n.dart';

/// Opens a conversation screen.
Future<void> openChatRoom(
  BuildContext context,
  ChatController controller, {
  String? conversationId,
  HelpEscalation? newHelp,
}) {
  return Navigator.of(context).push(
    MaterialPageRoute<void>(
      builder: (_) => ChatRoomPage(
        controller: controller,
        conversationId: conversationId,
        newHelp: newHelp,
      ),
    ),
  );
}

/// Call Center tab, for the helpdesk only: every chat they answer. People
/// asking for help use the help bot.
class CallCenterPage extends StatefulWidget {
  const CallCenterPage({
    super.key,
    required this.controller,
    required this.active,
  });

  final ChatController controller;

  /// Whether this tab is on screen.
  final bool active;

  @override
  State<CallCenterPage> createState() => _CallCenterPageState();
}

class _CallCenterPageState extends State<CallCenterPage> {
  ChatController get _chat => widget.controller;

  @override
  void didUpdateWidget(CallCenterPage old) {
    super.didUpdateWidget(old);
    if (widget.active && !old.active) {
      unawaited(_chat.loadAgentDesks());
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _chat,
      builder: (context, _) {
        return SafeArea(
          bottom: false,
          child: MaxWidth(
            maxWidth: ContentWidth.medium,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(
                    AppSpacing.page,
                    AppSpacing.page,
                    AppSpacing.page,
                    AppSpacing.md,
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          context.l10n.navCallCenter,
                          style: AppText.display,
                        ),
                      ),
                      ValueListenableBuilder(
                        valueListenable: _chat.realtime.connected,
                        builder: (context, connected, _) => connected
                            ? const SizedBox.shrink()
                            : Text(
                                context.l10n.chatConnecting,
                                style: AppText.label,
                              ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: _CallCenter(controller: _chat, active: widget.active),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _CallCenter extends StatefulWidget {
  const _CallCenter({required this.controller, required this.active});

  final ChatController controller;
  final bool active;

  @override
  State<_CallCenter> createState() => _CallCenterState();
}

class _CallCenterState extends State<_CallCenter> {
  ChatController get _chat => widget.controller;

  var _box = AgentBox.open;
  List<ChatConversation>? _items;
  bool _hasMore = false;
  int _page = 1;
  String? _error;
  bool _loadingMore = false;
  StreamSubscription<ChatSignal>? _signals;
  Timer? _reload;

  @override
  void initState() {
    super.initState();
    _signals = _chat.signals.listen((signal) {
      final relevant = switch (signal) {
        ConversationSignal() => true,
        MessageSignal(:final message) =>
          _items?.any((c) => c.id == message.conversationId) ?? false,
        ResyncSignal() => true,
        ReceiptSignal() => false,
      };
      if (relevant) _reloadSoon();
    });
    _load();
  }

  @override
  void didUpdateWidget(_CallCenter old) {
    super.didUpdateWidget(old);
    if (widget.active && !old.active) _load();
  }

  @override
  void dispose() {
    _signals?.cancel();
    _reload?.cancel();
    super.dispose();
  }

  void _reloadSoon() {
    _reload?.cancel();
    _reload = Timer(const Duration(milliseconds: 500), _load);
  }

  Future<void> _load() async {
    if (!_chat.isAgent) return;
    try {
      final page = await _chat.api.agentConversations(_box);
      if (!mounted) return;
      setState(() {
        _items = page.items;
        _hasMore = page.hasMore;
        _page = 1;
        _error = null;
      });
    } on ChatApiException catch (error) {
      if (mounted && _items == null) setState(() => _error = error.message);
    }
  }

  Future<void> _more() async {
    if (!_hasMore || _loadingMore) return;
    _loadingMore = true;
    try {
      final page = await _chat.api.agentConversations(_box, page: _page + 1);
      if (!mounted) return;
      setState(() {
        _items = [...?_items, ...page.items];
        _hasMore = page.hasMore;
        _page++;
      });
    } on ChatApiException catch (error) {
      debugPrint('More helpdesk chats failed: $error');
    } finally {
      _loadingMore = false;
    }
  }

  void _pickBox(AgentBox box) {
    if (box == _box) return;
    setState(() {
      _box = box;
      _items = null;
    });
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final desk = _chat.helpdesk;
    if (desk == null) return const SizedBox.shrink();
    final items = _items;

    int? countOf(AgentBox box) => box == AgentBox.open ? desk.open : null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.page,
            0,
            AppSpacing.page,
            AppSpacing.sm,
          ),
          child: Text(
            context.l10n.chatAnsweringAs(desk.name),
            style: AppText.caption,
          ),
        ),
        SizedBox(
          height: 40,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
            children: [
              for (final box in AgentBox.values)
                Padding(
                  padding: const EdgeInsets.only(right: AppSpacing.sm),
                  child: ChoiceChip(
                    label: Text(
                      countOf(box) != null && countOf(box)! > 0
                          ? '${box.label} ${countOf(box)}'
                          : box.label,
                    ),
                    selected: box == _box,
                    onSelected: (_) => _pickBox(box),
                    showCheckmark: false,
                    labelStyle: AppText.label.copyWith(
                      color: box == _box
                          ? AppColors.onDark
                          : AppColors.inkMuted,
                    ),
                    selectedColor: AppColors.navy,
                    backgroundColor: AppColors.surface,
                    side: const BorderSide(color: AppColors.line),
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.sm),
        Expanded(
          child: _error != null
              ? _Message(
                  text: _error!,
                  action: context.l10n.commonTryAgain,
                  onAction: _load,
                )
              : items == null
              ? const Center(child: CircularProgressIndicator())
              : items.isEmpty
              ? _Message(
                  icon: Icons.inbox_outlined,
                  text: switch (_box) {
                    AgentBox.open => context.l10n.chatNoneMine,
                    AgentBox.closed => context.l10n.chatNoneClosed,
                  },
                )
              : RefreshIndicator(
                  onRefresh: () async {
                    await Future.wait([_load(), _chat.loadAgentDesks()]);
                  },
                  child: _PagedList(
                    itemCount: items.length,
                    hasMore: _hasMore,
                    onMore: _more,
                    itemBuilder: (context, i) => ConversationTile(
                      conversation: items[i],
                      agentView: true,
                      myId: _chat.userId,
                      onTap: () async {
                        await openChatRoom(
                          context,
                          _chat,
                          conversationId: items[i].id,
                        );
                        _load();
                      },
                    ),
                  ),
                ),
        ),
      ],
    );
  }
}

class _PagedList extends StatelessWidget {
  const _PagedList({
    required this.itemCount,
    required this.hasMore,
    required this.onMore,
    required this.itemBuilder,
  });

  final int itemCount;
  final bool hasMore;
  final VoidCallback onMore;
  final IndexedWidgetBuilder itemBuilder;

  @override
  Widget build(BuildContext context) {
    return ListView.separated(
      physics: const AlwaysScrollableScrollPhysics(),
      itemCount: itemCount + (hasMore ? 1 : 0),
      separatorBuilder: (_, _) =>
          const Divider(height: 1, indent: 76, color: AppColors.line),
      itemBuilder: (context, i) {
        if (i == itemCount) {
          onMore();
          return const Padding(
            padding: EdgeInsets.all(AppSpacing.lg),
            child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
          );
        }
        return itemBuilder(context, i);
      },
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.icon, this.action, this.onAction});

  final String text;
  final IconData? icon;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.page * 2),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) Icon(icon, size: 48, color: AppColors.inkFaint),
            const SizedBox(height: AppSpacing.md),
            Text(text, style: AppText.caption, textAlign: TextAlign.center),
            if (action != null) ...[
              const SizedBox(height: AppSpacing.lg),
              FilledButton(onPressed: onAction, child: Text(action!)),
            ],
          ],
        ),
      ),
    );
  }
}
