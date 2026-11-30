import 'dart:async';

import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/rive/mizan_rive.dart';
import '../../../core/rive/rive_artboard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/scroll_hint.dart';
import '../data/dashboard_repository.dart';
import '../domain/dashboard_models.dart';
import '../domain/dashboard_search.dart';
import 'category_path.dart';
import 'dashboard_category_page.dart';
import 'dashboard_search_button.dart';
import 'dashboard_unavailable.dart';
import 'dashboard_viewer_page.dart';
import 'staggered_entrance.dart';
import '../../../core/l10n/l10n.dart';

/// Dashboard tab: first the categories as a winding path of tiles; a tile
/// opens the reports of that category. Without categories it lists the
/// reports right away. Reloads every time the tab is opened, when the app
/// comes back to the front and after leaving a category or report, so admin
/// changes show up.
class DashboardPage extends StatefulWidget {
  const DashboardPage({
    super.key,
    required this.repository,
    required this.active,
  });

  final DashboardRepository repository;

  /// Whether this tab is the one on screen.
  final bool active;

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  final _scroll = ScrollController();
  late final _lifecycle = AppLifecycleListener(
    onResume: () {
      if (widget.active) _load();
    },
  );
  List<Dashboard>? _dashboards;
  List<CategoryLook> _looks = const [];
  List<int> _recentIds = const [];
  String? _error;
  bool _loaded = false;

  /// Submitted search; `null` = no search.
  String? _query;

  @override
  void dispose() {
    widget.repository.revision.removeListener(_changed);
    _lifecycle.dispose();
    _scroll.dispose();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _lifecycle;
    widget.repository.revision.addListener(_changed);
    if (widget.active) _load();
  }

  // Off screen it loads when the tab opens again
  void _changed() {
    if (widget.active) _load();
  }

  @override
  void didUpdateWidget(DashboardPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.active && !oldWidget.active) _load();
  }

  Future<void> _load() async {
    if (!_loaded) setState(() => _error = null);
    unawaited(_loadRecent());
    try {
      final (dashboards, looks) = await (
        widget.repository.fetchAll(),
        _fetchLooks(),
      ).wait;
      if (mounted) {
        setState(() {
          _dashboards = dashboards;
          _looks = looks;
          _error = null;
          _loaded = true;
        });
      }
    } catch (error) {
      debugPrint('Dashboards failed: $error');
      // Keep showing the last list when a background reload fails
      if (mounted && _dashboards == null) {
        setState(() => _error = l10nNow.dashNotLoaded);
      }
    }
  }

  /// Without the looks the tiles still show, with a default icon and color.
  Future<List<CategoryLook>> _fetchLooks() async {
    try {
      return await widget.repository.fetchCategoryLooks();
    } catch (error) {
      debugPrint('Category looks failed: $error');
      return _looks;
    }
  }

  Future<void> _loadRecent() async {
    try {
      final ids = await widget.repository.recentIds();
      if (mounted) setState(() => _recentIds = ids);
    } catch (error) {
      debugPrint('Recent dashboards failed: $error');
    }
  }

  Future<void> _open(Dashboard dashboard) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => DashboardViewerPage(
          dashboard: dashboard,
          repository: widget.repository,
        ),
      ),
    );
    await _load();
  }

  Future<void> _openCategory(CategoryTile tile) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) =>
            DashboardCategoryPage(tile: tile, repository: widget.repository),
      ),
    );
    await _load();
  }

  void _openCategoryNamed(String category) {
    final tiles = categoryTiles(_dashboards ?? const [], _looks);
    for (final tile in tiles) {
      if (tile.category == category) {
        _openCategory(tile);
        return;
      }
    }
  }

  void _searchFor(String query) {
    setState(() => _query = query);
    if (_scroll.hasClients) _scroll.jumpTo(0);
  }

  /// Recently opened dashboards that still exist, newest first.
  List<Dashboard> _recent(List<Dashboard> all) {
    final byId = {for (final d in all) d.id: d};
    return [for (final id in _recentIds) ?byId[id]];
  }

  /// The tile holding the dashboard opened last, if it is still there.
  int? _lastOpenedTile(List<Dashboard> all, List<CategoryTile> tiles) {
    final recent = _recent(all);
    if (recent.isEmpty) return null;
    final index = tiles.indexWhere((t) => t.category == recent.first.category);
    return index < 0 ? null : index;
  }

  /// Every match of a submitted search, best first, with a way back.
  List<Widget> _results(
    List<Dashboard> dashboards,
    String query,
    double gutter,
  ) {
    final matches = searchDashboards(dashboards, query);
    final hint = matches.isEmpty ? closestWord(dashboards, query) : null;
    return [
      SliverPadding(
        padding: EdgeInsets.fromLTRB(
          gutter,
          0,
          gutter - AppSpacing.md,
          AppSpacing.sm,
        ),
        sliver: SliverToBoxAdapter(
          child: Row(
            children: [
              Expanded(
                child: Text(
                  matches.isEmpty
                      ? context.l10n.dashNoResults(query)
                      : context.l10n.dashResults(matches.length, query),
                  style: AppText.subtitle,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              TextButton.icon(
                onPressed: () => setState(() => _query = null),
                icon: const Icon(Icons.close_rounded, size: 18),
                label: Text(context.l10n.dashClear),
              ),
            ],
          ),
        ),
      ),
      if (matches.isEmpty)
        SliverFillRemaining(
          hasScrollBody: false,
          child: _Message(
            text: hint != null
                ? context.l10n.dashTryHint(hint)
                : context.l10n.dashTryAnother,
            action: context.l10n.dashShowAll,
            onAction: () => setState(() => _query = null),
          ),
        )
      else
        _cards([for (final m in matches) m.dashboard], gutter),
    ];
  }

  /// Report cards in a grid on wide screens, one column on phones.
  Widget _cards(List<Dashboard> dashboards, double gutter) {
    return SliverPadding(
      padding: EdgeInsets.fromLTRB(
        gutter,
        AppSpacing.sm,
        gutter,
        AppSpacing.xxl,
      ),
      sliver: SliverToBoxAdapter(
        child: ResponsiveGrid(
          children: [
            for (final (i, dashboard) in dashboards.indexed)
              StaggeredEntrance(
                key: ValueKey('${_query ?? 'all'}-${dashboard.id}'),
                index: i,
                child: DashboardCard(
                  dashboard: dashboard,
                  onTap: () => _open(dashboard),
                ),
              ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      bottom: false,
      child: LayoutBuilder(
        builder: (context, constraints) => _scrollView(
          _dashboards,
          sideGutter(constraints.maxWidth, ContentWidth.wide),
        ),
      ),
    );
  }

  Widget _scrollView(List<Dashboard>? dashboards, double gutter) {
    final tiles = categoryTiles(dashboards ?? const [], _looks);
    // One group only (or none): the tiles would add a step for nothing
    final showPath = tiles.length > 1;
    // Always a Stack, so the list keeps its state when the hint comes and goes
    return Stack(
      children: [
        _list(dashboards, tiles, showPath, gutter),
        if (showPath && _query == null && _error == null)
          Positioned(
            left: 0,
            right: 0,
            bottom: AppSpacing.lg,
            child: ScrollHint(
              controller: _scroll,
              label: context.l10n.dashMoreCategories,
            ),
          ),
      ],
    );
  }

  Widget _list(
    List<Dashboard>? dashboards,
    List<CategoryTile> tiles,
    bool showPath,
    double gutter,
  ) {
    return RefreshIndicator(
      onRefresh: _load,
      child: CustomScrollView(
        controller: _scroll,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverPadding(
            padding: EdgeInsets.fromLTRB(
              gutter,
              AppSpacing.page,
              gutter,
              AppSpacing.lg,
            ),
            sliver: SliverToBoxAdapter(
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(context.l10n.navDashboard, style: AppText.display),
                        if (dashboards != null && showPath)
                          Text(
                            '${tiles.length} categories · '
                            '${reportCount(dashboards.length)}',
                            style: AppText.caption,
                          ),
                      ],
                    ),
                  ),
                  if (dashboards != null && dashboards.isNotEmpty) ...[
                    const SizedBox(width: AppSpacing.md),
                    DashboardSearchButton(
                      dashboards: dashboards,
                      recent: _recent(dashboards),
                      onOpen: _open,
                      onCategory: _openCategoryNamed,
                      onSubmit: _searchFor,
                    ),
                  ],
                ],
              ),
            ),
          ),
          if (_error != null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _Message(
                text: _error!,
                action: context.l10n.commonTryAgain,
                onAction: _load,
              ),
            )
          else if (dashboards == null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: SizedBox(
                  width: 160,
                  child: Semantics(
                    label: context.l10n.dashLoading,
                    child: const RiveArtboard(
                      asset: RiveAssets.dashboardLoading,
                      aspectRatio: 160 / 120,
                    ),
                  ),
                ),
              ),
            )
          else if (dashboards.isEmpty)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: _EmptyState(),
            )
          else if (_query != null)
            ..._results(dashboards, _query!, gutter)
          else if (showPath) ...[
            if (_recent(dashboards).firstOrNull case final last?)
              SliverPadding(
                padding: EdgeInsets.fromLTRB(gutter, 0, gutter, AppSpacing.xl),
                sliver: SliverToBoxAdapter(
                  child: _ContinueCard(
                    dashboard: last,
                    onTap: () => _open(last),
                  ),
                ),
              ),
            SliverPadding(
              padding: EdgeInsets.symmetric(horizontal: gutter),
              sliver: SliverToBoxAdapter(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.l10n.dashCategories, style: AppText.subtitle),
                    Text(
                      context.l10n.dashCategoriesHint,
                      style: AppText.caption,
                    ),
                  ],
                ),
              ),
            ),
            SliverPadding(
              padding: EdgeInsets.fromLTRB(
                gutter,
                AppSpacing.xxl,
                gutter,
                AppSpacing.xxl,
              ),
              // Knows how much of the screen is left under the header, so a
              // short path can stretch to fill it
              sliver: SliverLayoutBuilder(
                builder: (context, constraints) => SliverToBoxAdapter(
                  child: CategoryPath(
                    tiles: tiles,
                    lastOpened: _lastOpenedTile(dashboards, tiles),
                    onOpen: _openCategory,
                    minHeight:
                        constraints.viewportMainAxisExtent -
                        constraints.precedingScrollExtent -
                        AppSpacing.xxl,
                  ),
                ),
              ),
            ),
          ] else
            _cards(dashboards, gutter),
        ],
      ),
    );
  }
}

/// Blue card that reopens the report opened last.
class _ContinueCard extends StatelessWidget {
  const _ContinueCard({required this.dashboard, required this.onTap});

  final Dashboard dashboard;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final category = dashboard.category;
    return Semantics(
      button: true,
      label: context.l10n.dashContinueTitle(dashboard.title),
      excludeSemantics: true,
      child: Material(
        clipBehavior: Clip.antiAlias,
        borderRadius: BorderRadius.circular(AppRadius.lg),
        child: Ink(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [AppColors.primaryBright, AppColors.primaryDeep],
            ),
          ),
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.all(AppSpacing.lg),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: AppColors.onDark.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(AppRadius.md),
                    ),
                    child: const Icon(
                      Icons.history_rounded,
                      color: AppColors.onDark,
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          context.l10n.dashContinue,
                          style: AppText.label.copyWith(
                            color: AppColors.onDarkMuted,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          dashboard.title,
                          style: AppText.subtitle.copyWith(
                            color: AppColors.onDark,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        if (category != null)
                          Text(
                            category,
                            style: AppText.caption.copyWith(
                              color: AppColors.onDarkMuted,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Container(
                    width: 36,
                    height: 36,
                    decoration: const BoxDecoration(
                      color: AppColors.onDark,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.arrow_forward_rounded,
                      size: 20,
                      color: AppColors.primaryDeep,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Small dashboard cards in a sideways list (Home).
class DashboardMiniStrip extends StatelessWidget {
  const DashboardMiniStrip({
    super.key,
    required this.dashboards,
    required this.onTap,
    this.gutter = AppSpacing.page,
  });

  final List<Dashboard> dashboards;
  final ValueChanged<Dashboard> onTap;

  /// Space before the first and after the last card.
  final double gutter;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 120,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: EdgeInsets.symmetric(horizontal: gutter),
        itemCount: dashboards.length,
        separatorBuilder: (_, _) => const SizedBox(width: AppSpacing.md),
        itemBuilder: (context, i) => SizedBox(
          width: 168,
          child: _MiniCard(
            dashboard: dashboards[i],
            onTap: () => onTap(dashboards[i]),
          ),
        ),
      ),
    );
  }
}

class _MiniCard extends StatelessWidget {
  const _MiniCard({required this.dashboard, required this.onTap});

  final Dashboard dashboard;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final accent = categoryAccent(dashboard.category);
    return Material(
      color: AppColors.surface,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        side: const BorderSide(color: AppColors.line),
      ),
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(AppRadius.sm),
                    ),
                    child: Icon(
                      Icons.bar_chart_rounded,
                      size: 20,
                      color: accent,
                    ),
                  ),
                  const Spacer(),
                  if (!dashboard.available) const NotReadyChip(compact: true),
                ],
              ),
              const Spacer(),
              Text(
                dashboard.title,
                style: AppText.body.copyWith(fontWeight: FontWeight.w600),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              if (dashboard.category != null)
                Text(
                  dashboard.category!,
                  style: AppText.label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
            ],
          ),
        ),
      ),
    );
  }
}

/// White card: the thumbnail on top when there is one, otherwise a chart
/// icon next to the title. Same look as the card preview on the admin page.
class DashboardCard extends StatelessWidget {
  const DashboardCard({
    super.key,
    required this.dashboard,
    required this.onTap,
    this.accent,
  });

  final Dashboard dashboard;
  final VoidCallback onTap;

  /// Color of the chart icon; `null` = picked from the category name.
  final Color? accent;

  @override
  Widget build(BuildContext context) {
    final accent = this.accent ?? categoryAccent(dashboard.category);
    final thumbnail = dashboard.thumbnailUrl;
    final description = dashboard.description;
    final text = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          dashboard.title,
          style: AppText.subtitle,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        if (description != null && description.isNotEmpty) ...[
          const SizedBox(height: 2),
          Text(
            description,
            style: AppText.caption,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ],
        if (!dashboard.available) ...[
          const SizedBox(height: AppSpacing.xs),
          const NotReadyChip(),
        ],
      ],
    );

    return Material(
      color: AppColors.surface,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        side: const BorderSide(color: AppColors.line),
      ),
      child: InkWell(
        onTap: onTap,
        child: thumbnail == null || thumbnail.isEmpty
            ? Padding(
                padding: const EdgeInsets.all(14),
                child: Row(
                  children: [
                    _ChartIcon(color: accent),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(child: text),
                    const SizedBox(width: AppSpacing.sm),
                    const Icon(
                      Icons.chevron_right_rounded,
                      color: AppColors.inkFaint,
                    ),
                  ],
                ),
              )
            : Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  AspectRatio(
                    aspectRatio: 16 / 9,
                    child: Image.network(
                      thumbnail,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => ColoredBox(
                        color: accent.withValues(alpha: 0.08),
                        child: Center(child: _ChartIcon(color: accent)),
                      ),
                    ),
                  ),
                  Padding(padding: const EdgeInsets.all(14), child: text),
                ],
              ),
      ),
    );
  }
}

class _ChartIcon extends StatelessWidget {
  const _ChartIcon({required this.color});

  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(AppRadius.md),
      ),
      child: Icon(Icons.bar_chart_rounded, color: color),
    );
  }
}

const _accents = [
  AppColors.primary,
  AppColors.teal,
  AppColors.gold,
  AppColors.navy,
  AppColors.success,
  AppColors.primaryBright,
  AppColors.warning,
  AppColors.primaryDeep,
];

/// Accent color of a category; the same name always gets the same color.
Color categoryAccent(String? category) {
  if (category == null) return AppColors.primary;
  var hash = 0;
  for (final unit in category.toLowerCase().codeUnits) {
    hash = (hash * 31 + unit) & 0x7fffffff;
  }
  return _accents[hash % _accents.length];
}

/// No dashboards: the Rive card animation with a short note.
class _EmptyState extends StatelessWidget {
  const _EmptyState();

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: EdgeInsets.symmetric(horizontal: AppSpacing.page),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(
              width: 240,
              child: ExcludeSemantics(
                child: RiveArtboard(
                  asset: RiveAssets.dashboardEmpty,
                  aspectRatio: 240 / 180,
                ),
              ),
            ),
            SizedBox(height: AppSpacing.sm),
            Text(context.l10n.dashEmpty, style: AppText.subtitle),
            SizedBox(height: AppSpacing.xs),
            Text(
              context.l10n.dashEmptyBody,
              style: AppText.caption,
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final action = this.action;
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(text, style: AppText.caption, textAlign: TextAlign.center),
          if (action != null)
            TextButton(onPressed: onAction, child: Text(action)),
        ],
      ),
    );
  }
}
