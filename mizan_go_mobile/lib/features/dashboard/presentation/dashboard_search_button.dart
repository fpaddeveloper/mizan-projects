import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../domain/dashboard_models.dart';
import '../domain/dashboard_search.dart';
import 'dashboard_unavailable.dart';
import '../../../core/l10n/l10n.dart';

/// Search icon that opens a full search view with suggestions as you type:
/// recent dashboards and categories first, then the best matches with the
/// matched part in bold, and "Did you mean" when nothing matches.
class DashboardSearchButton extends StatefulWidget {
  const DashboardSearchButton({
    super.key,
    required this.dashboards,
    required this.recent,
    required this.onOpen,
    required this.onCategory,
    required this.onSubmit,
  });

  final List<Dashboard> dashboards;
  final List<Dashboard> recent;
  final ValueChanged<Dashboard> onOpen;
  final ValueChanged<String> onCategory;

  /// Enter: show every match in the list.
  final ValueChanged<String> onSubmit;

  @override
  State<DashboardSearchButton> createState() => _DashboardSearchButtonState();
}

class _DashboardSearchButtonState extends State<DashboardSearchButton> {
  final _search = SearchController();

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  void _pick(VoidCallback action) {
    _search.closeView('');
    // After the view's closing animation starts
    WidgetsBinding.instance.addPostFrameCallback((_) => action());
  }

  void _submit(String text) {
    final query = text.trim();
    _search.closeView('');
    if (query.isNotEmpty) widget.onSubmit(query);
  }

  Iterable<Widget> _suggestions(BuildContext context, SearchController c) {
    final query = c.text.trim();
    if (query.isEmpty) return _idle();

    final matches = searchDashboards(widget.dashboards, query);
    final categories = matchingCategories(widget.dashboards, query);
    if (matches.isEmpty && categories.isEmpty) {
      final hint = closestWord(widget.dashboards, query);
      return [
        _Note(context.l10n.dashSearchNoMatch(query)),
        if (hint != null)
          ListTile(
            leading: const Icon(
              Icons.auto_fix_high_rounded,
              color: AppColors.primary,
            ),
            title: Text.rich(
              TextSpan(
                text: context.l10n.dashDidYouMean,
                style: AppText.body,
                children: [
                  TextSpan(
                    text: hint,
                    style: AppText.body.copyWith(
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                  const TextSpan(text: '?'),
                ],
              ),
            ),
            onTap: () => c.text = hint,
          ),
      ];
    }

    return [
      for (final m in matches.take(8))
        _DashboardTile(
          dashboard: m.dashboard,
          range: m.titleRange,
          onTap: () => _pick(() => widget.onOpen(m.dashboard)),
        ),
      for (final category in categories.take(3))
        ListTile(
          leading: const Icon(Icons.folder_outlined, color: AppColors.inkMuted),
          title: Text(context.l10n.dashAllIn(category), style: AppText.body),
          trailing: const Icon(
            Icons.chevron_right_rounded,
            color: AppColors.inkFaint,
          ),
          onTap: () => _pick(() => widget.onCategory(category)),
        ),
      if (matches.length > 1)
        ListTile(
          leading: const Icon(Icons.search_rounded, color: AppColors.primary),
          title: Text(
            context.l10n.dashSeeAllResults(matches.length, query),
            style: AppText.body.copyWith(color: AppColors.primary),
          ),
          onTap: () => _submit(query),
        ),
    ];
  }

  Iterable<Widget> _idle() {
    final categories = {for (final d in widget.dashboards) ?d.category}.toList()
      ..sort();
    return [
      if (widget.recent.isNotEmpty) ...[
        _Heading(context.l10n.dashRecentlyViewed),
        for (final d in widget.recent.take(5))
          _DashboardTile(
            dashboard: d,
            icon: Icons.history_rounded,
            onTap: () => _pick(() => widget.onOpen(d)),
          ),
      ],
      if (categories.isNotEmpty) ...[
        _Heading(context.l10n.dashCategories),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.lg,
            0,
            AppSpacing.lg,
            AppSpacing.lg,
          ),
          child: Wrap(
            spacing: AppSpacing.sm,
            runSpacing: AppSpacing.sm,
            children: [
              for (final category in categories)
                ActionChip(
                  label: Text(category),
                  labelStyle: AppText.label.copyWith(color: AppColors.ink),
                  backgroundColor: AppColors.surface,
                  side: const BorderSide(color: AppColors.line),
                  onPressed: () => _pick(() => widget.onCategory(category)),
                ),
            ],
          ),
        ),
      ],
      if (widget.recent.isEmpty && categories.isEmpty)
        _Note(context.l10n.dashSearchHint),
    ];
  }

  @override
  Widget build(BuildContext context) {
    return SearchAnchor(
      searchController: _search,
      viewHintText: context.l10n.dashSearch,
      viewOnSubmitted: _submit,
      viewBackgroundColor: AppColors.surface,
      viewSurfaceTintColor: Colors.transparent,
      headerTextStyle: AppText.body,
      headerHintStyle: AppText.body.copyWith(color: AppColors.inkFaint),
      builder: (context, controller) => Tooltip(
        message: context.l10n.dashSearch,
        child: Material(
          color: AppColors.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppRadius.md),
            side: const BorderSide(color: AppColors.line),
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(AppRadius.md),
            onTap: controller.openView,
            child: const SizedBox.square(
              dimension: 44,
              child: Icon(Icons.search_rounded, size: 22, color: AppColors.ink),
            ),
          ),
        ),
      ),
      suggestionsBuilder: _suggestions,
    );
  }
}

class _DashboardTile extends StatelessWidget {
  const _DashboardTile({
    required this.dashboard,
    required this.onTap,
    this.range,
    this.icon = Icons.bar_chart_rounded,
  });

  final Dashboard dashboard;
  final VoidCallback onTap;
  final (int, int)? range;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final title = dashboard.title;
    final r = range;
    final bold = AppText.body.copyWith(
      fontWeight: FontWeight.w700,
      color: AppColors.primary,
    );
    return ListTile(
      leading: Icon(icon, color: AppColors.inkMuted),
      title: r == null || r.$2 > title.length
          ? Text(title, style: AppText.body)
          : Text.rich(
              TextSpan(
                style: AppText.body,
                children: [
                  TextSpan(text: title.substring(0, r.$1)),
                  TextSpan(text: title.substring(r.$1, r.$2), style: bold),
                  TextSpan(text: title.substring(r.$2)),
                ],
              ),
            ),
      subtitle: dashboard.category == null
          ? null
          : Text(dashboard.category!, style: AppText.caption),
      trailing: dashboard.available ? null : const NotReadyChip(),
      onTap: onTap,
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(
      AppSpacing.lg,
      AppSpacing.lg,
      AppSpacing.lg,
      AppSpacing.sm,
    ),
    child: Text(text, style: AppText.label),
  );
}

class _Note extends StatelessWidget {
  const _Note(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.all(AppSpacing.xl),
    child: Text(text, style: AppText.caption, textAlign: TextAlign.center),
  );
}
