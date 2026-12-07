import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/security/screen_guard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../data/dashboard_repository.dart';
import '../domain/dashboard_models.dart';
import 'category_path.dart';
import 'dashboard_page.dart';
import 'dashboard_viewer_page.dart';
import 'staggered_entrance.dart';
import '../../../core/l10n/l10n.dart';

/// The dashboards of one category, opened from its tile on the Dashboard tab.
/// Pull down to reload, so admin changes show up here too.
class DashboardCategoryPage extends StatefulWidget {
  const DashboardCategoryPage({
    super.key,
    required this.tile,
    required this.repository,
  });

  final CategoryTile tile;
  final DashboardRepository repository;

  @override
  State<DashboardCategoryPage> createState() => _DashboardCategoryPageState();
}

class _DashboardCategoryPageState extends State<DashboardCategoryPage> {
  late List<Dashboard> _dashboards = widget.tile.dashboards;

  @override
  void initState() {
    super.initState();
    widget.repository.revision.addListener(_reload);
  }

  @override
  void dispose() {
    widget.repository.revision.removeListener(_reload);
    super.dispose();
  }

  Future<void> _reload() async {
    try {
      final all = await widget.repository.fetchAll();
      if (!mounted) return;
      setState(() {
        _dashboards = [
          for (final d in all)
            if (d.category == widget.tile.category) d,
        ];
      });
    } catch (error) {
      debugPrint('Category reload failed: $error');
    }
  }

  Future<void> _open(Dashboard dashboard) => Navigator.of(context).push(
    MaterialPageRoute<void>(
      builder: (_) => DashboardViewerPage(
        dashboard: dashboard,
        repository: widget.repository,
      ),
    ),
  );

  @override
  Widget build(BuildContext context) {
    final tile = widget.tile;
    final accent = categoryTileColor(tile.color);
    return SecureArea(
      child: Scaffold(
        backgroundColor: AppColors.background,
        body: SafeArea(
          bottom: false,
          child: LayoutBuilder(
            builder: (context, constraints) {
              final gutter = sideGutter(
                constraints.maxWidth,
                ContentWidth.wide,
              );
              return RefreshIndicator(
                onRefresh: _reload,
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    SliverPadding(
                      padding: EdgeInsets.fromLTRB(
                        gutter - AppSpacing.md,
                        AppSpacing.sm,
                        gutter,
                        AppSpacing.lg,
                      ),
                      sliver: SliverToBoxAdapter(
                        child: Row(
                          children: [
                            const BackButton(),
                            CategoryTileButton(tile: tile, size: 64),
                            const SizedBox(width: AppSpacing.sm),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    tile.label,
                                    style: AppText.title,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  Text(
                                    reportCount(_dashboards.length),
                                    style: AppText.caption,
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    if (_dashboards.isEmpty)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: Center(
                          child: Text(
                            context.l10n.dashCategoryEmpty,
                            style: AppText.caption,
                          ),
                        ),
                      )
                    else
                      SliverPadding(
                        padding: EdgeInsets.fromLTRB(
                          gutter,
                          0,
                          gutter,
                          AppSpacing.xxl,
                        ),
                        sliver: SliverToBoxAdapter(
                          child: ResponsiveGrid(
                            children: [
                              for (final (i, dashboard) in _dashboards.indexed)
                                StaggeredEntrance(
                                  key: ValueKey(dashboard.id),
                                  index: i,
                                  child: DashboardCard(
                                    dashboard: dashboard,
                                    accent: accent,
                                    onTap: () => _open(dashboard),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
              );
            },
          ),
        ),
      ),
    );
  }
}
