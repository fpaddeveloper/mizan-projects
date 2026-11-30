import 'package:flutter/material.dart';

import '../../core/auth/auth_session.dart';
import '../../core/l10n/l10n.dart';
import '../../core/layout/responsive.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';
import 'home_parts.dart';

/// Opens Arrange Home. [offer] is what this person can have on Home; the
/// other parts keep their place but aren't listed.
Future<void> openHomeParts(
  BuildContext context, {
  required AuthSession session,
  required Set<HomePart> offer,
}) => Navigator.of(context).push(
  MaterialPageRoute<void>(
    builder: (_) => HomePartsPage(session: session, offer: offer),
  ),
);

/// Arrange Home: drag the parts into order and switch off the ones not
/// needed. Each change is saved right away.
class HomePartsPage extends StatefulWidget {
  const HomePartsPage({super.key, required this.session, required this.offer});

  final AuthSession session;
  final Set<HomePart> offer;

  @override
  State<HomePartsPage> createState() => _HomePartsPageState();
}

class _HomePartsPageState extends State<HomePartsPage> {
  late HomeParts _parts = HomeParts.fromJson(widget.session.profile?.home);

  List<HomePart> get _listed =>
      _parts.order.where(widget.offer.contains).toList();

  Future<void> _save(HomeParts parts) async {
    final before = _parts;
    setState(() => _parts = parts);
    try {
      await widget.session.changeHome(parts.toJson());
    } catch (error) {
      debugPrint('Home not arranged: $error');
      if (!mounted) return;
      setState(() => _parts = before);
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(content: Text(context.l10n.homePartsSaveFailed)),
        );
    }
  }

  void _move(int from, int to) {
    final listed = _listed;
    if (to == from) return;
    listed.insert(to, listed.removeAt(from));
    // The listed parts take the listed places in their new order; the
    // others stay where they were
    final moved = listed.iterator;
    final order = [
      for (final part in _parts.order)
        if (widget.offer.contains(part) && moved.moveNext())
          moved.current
        else
          part,
    ];
    _save(HomeParts(order: order, hidden: _parts.hidden));
  }

  void _show(HomePart part, bool on) => _save(
    HomeParts(
      order: _parts.order,
      hidden: on
          ? (_parts.hidden.toSet()..remove(part))
          : {..._parts.hidden, part},
    ),
  );

  @override
  Widget build(BuildContext context) {
    final t = context.l10n;
    final listed = _listed;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(t.profileArrangeHome),
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.ink,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        actions: [
          if (_parts != HomeParts.standard)
            TextButton(
              onPressed: () => _save(HomeParts.standard),
              child: Text(t.homePartsReset),
            ),
        ],
      ),
      body: MaxWidth(
        maxWidth: ContentWidth.narrow,
        child: ReorderableListView(
          padding: const EdgeInsets.all(AppSpacing.page),
          buildDefaultDragHandles: false,
          header: Padding(
            padding: const EdgeInsets.only(bottom: AppSpacing.lg),
            child: Text(t.homePartsHint, style: AppText.caption),
          ),
          onReorderItem: _move,
          children: [
            for (final (i, part) in listed.indexed)
              _PartRow(
                key: ValueKey(part),
                index: i,
                label: _label(t, part),
                icon: _icon(part),
                shown: !_parts.hidden.contains(part),
                first: i == 0,
                last: i == listed.length - 1,
                onShow: (on) => _show(part, on),
              ),
          ],
        ),
      ),
    );
  }

  static String _label(AppLocalizations t, HomePart part) => switch (part) {
    HomePart.prayer => t.homePartsPrayer,
    HomePart.campaigns => t.homePartsCampaigns,
    HomePart.maintenance => t.homeMaintenance,
    HomePart.race => t.homeRaceToday,
    HomePart.help => t.homeHelp,
    HomePart.dashboards => t.homeDashboards,
  };

  static IconData _icon(HomePart part) => switch (part) {
    HomePart.prayer => Icons.mosque_outlined,
    HomePart.campaigns => Icons.campaign_outlined,
    HomePart.maintenance => Icons.build_outlined,
    HomePart.race => Icons.flag_outlined,
    HomePart.help => Icons.support_agent_rounded,
    HomePart.dashboards => Icons.bar_chart_rounded,
  };
}

class _PartRow extends StatelessWidget {
  const _PartRow({
    super.key,
    required this.index,
    required this.label,
    required this.icon,
    required this.shown,
    required this.first,
    required this.last,
    required this.onShow,
  });

  final int index;
  final String label;
  final IconData icon;
  final bool shown;
  final bool first;
  final bool last;
  final ValueChanged<bool> onShow;

  @override
  Widget build(BuildContext context) {
    const radius = Radius.circular(AppRadius.xl);
    return Container(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.vertical(
          top: first ? radius : Radius.zero,
          bottom: last ? radius : Radius.zero,
        ),
        border: Border(
          left: const BorderSide(color: AppColors.line),
          right: const BorderSide(color: AppColors.line),
          top: first
              ? const BorderSide(color: AppColors.line)
              : BorderSide.none,
          bottom: const BorderSide(color: AppColors.line),
        ),
      ),
      padding: const EdgeInsets.only(
        left: AppSpacing.xs,
        right: AppSpacing.md,
        top: AppSpacing.xs,
        bottom: AppSpacing.xs,
      ),
      child: Row(
        children: [
          ReorderableDragStartListener(
            index: index,
            child: Semantics(
              label: context.l10n.homePartsDrag(label),
              child: const Padding(
                padding: EdgeInsets.all(AppSpacing.md),
                child: Icon(
                  Icons.drag_indicator_rounded,
                  size: 20,
                  color: AppColors.inkFaint,
                ),
              ),
            ),
          ),
          Icon(
            icon,
            size: 20,
            color: shown ? AppColors.inkMuted : AppColors.inkFaint,
          ),
          const SizedBox(width: AppSpacing.lg),
          Expanded(
            child: Text(
              label,
              style: AppText.body.copyWith(
                color: shown ? AppColors.ink : AppColors.inkMuted,
              ),
            ),
          ),
          Switch.adaptive(value: shown, onChanged: onShow),
        ],
      ),
    );
  }
}
