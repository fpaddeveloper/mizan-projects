import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/push/push_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../application/inbox_controller.dart';
import '../domain/inbox_models.dart';
import '../../../core/l10n/l10n.dart';

/// Every notification the user got in the last 90 days, newest first.
/// Tapping one marks it read and opens where it points.
class InboxPage extends StatefulWidget {
  const InboxPage({super.key, required this.controller, required this.onOpen});

  final InboxController controller;
  final ValueChanged<PushTarget> onOpen;

  @override
  State<InboxPage> createState() => _InboxPageState();
}

class _InboxPageState extends State<InboxPage> {
  InboxController get _inbox => widget.controller;

  @override
  void initState() {
    super.initState();
    _inbox.load();
  }

  bool _onScroll(ScrollNotification n) {
    if (n.metrics.extentAfter < 400) _inbox.loadMore();
    return false;
  }

  void _open(InboxItem item) {
    _inbox.markRead(item);
    Navigator.of(context).pop();
    widget.onOpen(item.target);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        title: Text(context.l10n.homeNotifications, style: AppText.title),
        actions: [
          ListenableBuilder(
            listenable: _inbox,
            builder: (context, _) => _inbox.unread > 0
                ? TextButton(
                    onPressed: _inbox.markAllRead,
                    child: Text(context.l10n.inboxMarkAllRead),
                  )
                : const SizedBox.shrink(),
          ),
          const SizedBox(width: AppSpacing.xs),
        ],
      ),
      body: ListenableBuilder(
        listenable: _inbox,
        builder: (context, _) {
          final items = _inbox.items;
          if (items == null) {
            return Center(
              child: _inbox.error != null
                  ? _Message(
                      text: _inbox.error!,
                      action: context.l10n.commonTryAgain,
                      onAction: _inbox.load,
                    )
                  : const CircularProgressIndicator(),
            );
          }
          return RefreshIndicator(
            onRefresh: _inbox.load,
            child: NotificationListener<ScrollNotification>(
              onNotification: _onScroll,
              child: items.isEmpty
                  ? ListView(
                      children: [
                        const SizedBox(height: 160),
                        _Message(
                          icon: Icons.notifications_none_rounded,
                          text: context.l10n.inboxEmpty,
                        ),
                      ],
                    )
                  : LayoutBuilder(
                      builder: (context, constraints) => ListView.separated(
                        padding: EdgeInsets.symmetric(
                          horizontal: sideGutter(
                            constraints.maxWidth,
                            ContentWidth.medium,
                            min: 0,
                          ),
                          vertical: AppSpacing.sm,
                        ),
                        itemCount: items.length + (_inbox.hasMore ? 1 : 0),
                        separatorBuilder: (_, _) => const Divider(
                          height: 1,
                          indent: 72,
                          color: AppColors.line,
                        ),
                        itemBuilder: (context, i) => i == items.length
                            ? const Padding(
                                padding: EdgeInsets.all(AppSpacing.lg),
                                child: Center(
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                  ),
                                ),
                              )
                            : _InboxTile(
                                item: items[i],
                                onTap: () => _open(items[i]),
                              ),
                      ),
                    ),
            ),
          );
        },
      ),
    );
  }
}

class _InboxTile extends StatelessWidget {
  const _InboxTile({required this.item, required this.onTap});

  final InboxItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (icon, color) = switch (item.kind) {
      'dashboard_reminder' => (Icons.bar_chart_rounded, AppColors.teal),
      'race' => (Icons.flag_rounded, AppColors.gold),
      'dashboard_updated' => (Icons.verified_rounded, AppColors.success),
      'dashboard_report' => (Icons.flag_outlined, AppColors.warning),
      _ => (Icons.campaign_outlined, AppColors.primary),
    };
    return Material(
      color: item.read ? Colors.transparent : AppColors.primarySoft,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.lg,
            AppSpacing.md,
            AppSpacing.lg,
            AppSpacing.md,
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(AppRadius.md),
                ),
                child: Icon(icon, color: color, size: 22),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Text(
                            item.title,
                            style: AppText.subtitle.copyWith(
                              fontSize: 15,
                              fontWeight: item.read
                                  ? FontWeight.w500
                                  : FontWeight.w700,
                            ),
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        Text(_when(item.createdAt), style: AppText.label),
                        if (!item.read) ...[
                          const SizedBox(width: 6),
                          Padding(
                            padding: const EdgeInsets.only(top: 3),
                            child: Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: AppColors.primary,
                                shape: BoxShape.circle,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(item.body, style: AppText.caption),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// `now`, `5m`, `3h`, `Yesterday`, otherwise `Thu, 5 Nov`.
String _when(DateTime time) {
  final now = DateTime.now();
  final diff = now.difference(time);
  if (diff.inMinutes < 1) return 'now';
  if (diff.inHours < 1) return '${diff.inMinutes}m';
  final today = DateTime(now.year, now.month, now.day);
  if (!time.isBefore(today)) return '${diff.inHours}h';
  if (!time.isBefore(today.subtract(const Duration(days: 1)))) {
    return l10nNow.chatYesterday;
  }
  return formatShortDate(time);
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.icon, this.action, this.onAction});

  final String text;
  final IconData? icon;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(AppSpacing.xxl),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 40, color: AppColors.inkFaint),
            const SizedBox(height: AppSpacing.md),
          ],
          Text(text, style: AppText.caption, textAlign: TextAlign.center),
          if (action != null)
            TextButton(onPressed: onAction, child: Text(action!)),
        ],
      ),
    );
  }
}
