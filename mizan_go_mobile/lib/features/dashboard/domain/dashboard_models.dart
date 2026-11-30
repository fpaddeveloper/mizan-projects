import 'package:flutter/foundation.dart';

import '../../../core/l10n/l10n.dart';

/// A Looker Studio report from `GET /api/dashboards`. [url] already has the
/// filters for the signed-in user.
@immutable
class Dashboard {
  const Dashboard({
    required this.id,
    required this.title,
    required this.url,
    this.description,
    this.category,
    this.thumbnailUrl,
    this.filters = const [],
    this.available = true,
    this.downSince,
  });

  factory Dashboard.fromJson(Map<String, Object?> json) => Dashboard(
    id: (json['id']! as num).toInt(),
    title: json['title']! as String,
    description: json['description'] as String?,
    category: _blankToNull(json['category'] as String?),
    thumbnailUrl: json['thumbnailUrl'] as String?,
    url: json['url']! as String,
    filters: [
      for (final f in (json['filters'] as List? ?? const []))
        DashboardFilter.fromJson((f as Map).cast<String, Object?>()),
    ],
    available: json['available'] as bool? ?? true,
    downSince: DateTime.tryParse(json['downSince'] as String? ?? ''),
  );

  final int id;
  final String title;
  final String? description;

  /// Group name set by the admin, e.g. "Funding"; `null` = no group.
  final String? category;
  final String? thumbnailUrl;
  final String url;

  /// Filter buttons next to the title; only those this user may change.
  final List<DashboardFilter> filters;

  /// False while the dashboard is taken down for its daily check. The card
  /// stays, but it opens to "not available yet" until a maintainer taps
  /// Finish.
  final bool available;

  /// When it was taken down; `null` while [available].
  final DateTime? downSince;

  /// Whether this user may open the report. The server leaves [url] empty
  /// while the dashboard is down, except for its maintainers.
  bool get canOpen => url.isNotEmpty;
}

String? _blankToNull(String? value) {
  final trimmed = value?.trim();
  return trimmed == null || trimmed.isEmpty ? null : trimmed;
}

/// Dashboards of one category, in admin order.
@immutable
class DashboardGroup {
  const DashboardGroup(this.category, this.dashboards);

  /// `null` = dashboards without a category.
  final String? category;
  final List<Dashboard> dashboards;
}

/// Groups [dashboards] by category, keeping the admin order: groups appear in
/// the order of their first dashboard, and dashboards without a category come
/// last.
List<DashboardGroup> groupByCategory(List<Dashboard> dashboards) {
  final groups = <String, List<Dashboard>>{};
  final other = <Dashboard>[];
  for (final dashboard in dashboards) {
    final category = dashboard.category;
    if (category == null) {
      other.add(dashboard);
    } else {
      groups.putIfAbsent(category, () => []).add(dashboard);
    }
  }
  return [
    for (final entry in groups.entries) DashboardGroup(entry.key, entry.value),
    if (other.isNotEmpty) DashboardGroup(null, other),
  ];
}

/// Icon and color the admin picked for a category, from
/// `GET /api/dashboards/categories` (already in the admin's order).
@immutable
class CategoryLook {
  const CategoryLook({
    required this.name,
    required this.icon,
    required this.color,
  });

  factory CategoryLook.fromJson(Map<String, Object?> json) => CategoryLook(
    name: json['name']! as String,
    icon: json['icon'] as String? ?? '',
    color: json['color'] as String? ?? '',
  );

  final String name;

  /// Key of an icon in the Rive file, e.g. "moneybag".
  final String icon;

  /// Key of a tile color, e.g. "green".
  final String color;
}

/// One tile on the category path: a category and its dashboards.
@immutable
class CategoryTile {
  const CategoryTile({
    required this.category,
    required this.icon,
    required this.color,
    required this.dashboards,
  });

  /// `null` = the "Other" tile for dashboards without a category.
  final String? category;
  final String icon;
  final String color;
  final List<Dashboard> dashboards;

  String get label => category ?? l10nNow.dashOther;
}

/// The tiles of the category path: categories in the admin's order (from
/// [looks]), then categories the admin hasn't set up, then "Other". Counts
/// come from [dashboards], so they always match the lists behind the tiles.
List<CategoryTile> categoryTiles(
  List<Dashboard> dashboards,
  List<CategoryLook> looks,
) {
  final groups = groupByCategory(dashboards);
  final byName = {for (final look in looks) look.name: look};
  final order = {for (final (i, look) in looks.indexed) look.name: i};
  final named = groups.where((g) => g.category != null).toList()
    ..sort(
      (a, b) => (order[a.category] ?? looks.length).compareTo(
        order[b.category] ?? looks.length,
      ),
    );
  return [
    for (final group in named)
      CategoryTile(
        category: group.category,
        icon: byName[group.category]?.icon ?? 'star',
        color: byName[group.category]?.color ?? 'blue',
        dashboards: group.dashboards,
      ),
    for (final group in groups)
      if (group.category == null)
        CategoryTile(
          category: null,
          icon: 'star',
          color: 'purple',
          dashboards: group.dashboards,
        ),
  ];
}

/// A filter button: the user picks one of [values], or all of them.
@immutable
class DashboardFilter {
  const DashboardFilter({
    required this.paramId,
    required this.label,
    required this.values,
    this.selected,
  });

  factory DashboardFilter.fromJson(Map<String, Object?> json) =>
      DashboardFilter(
        paramId: json['paramId']! as String,
        label: json['label']! as String,
        values: [for (final v in (json['values'] as List? ?? const [])) '$v'],
        selected: json['selected'] as String?,
      );

  /// Looker filter id, e.g. "df25".
  final String paramId;
  final String label;
  final List<String> values;

  /// Picked value; `null` = All.
  final String? selected;
}

/// Why the user reports a dashboard; [key] matches ReportReason on the server.
enum ReportReason {
  dataWrong('data_wrong'),
  notLoading('not_loading'),
  filterWrong('filter_wrong'),
  other('other');

  const ReportReason(this.key);

  final String key;

  String get label => switch (this) {
    dataWrong => l10nNow.dashReasonDataWrong,
    notLoading => l10nNow.dashReasonNotLoading,
    filterWrong => l10nNow.dashReasonFilter,
    other => l10nNow.dashReasonOther,
  };
}
