import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../features/dashboard/data/dashboard_repository.dart';
import '../features/dashboard/domain/dashboard_models.dart';
import '../features/dashboard/presentation/dashboard_category_page.dart';
import '../features/dashboard/presentation/dashboard_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Categories',
  group: 'Dashboard',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget dashboardPreview() => Fresh(
  () => DashboardPage(
    repository: _FakeDashboardRepository(dashboards),
    active: true,
  ),
);

@Preview(
  name: 'No dashboards',
  group: 'Dashboard',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget dashboardEmptyPreview() => Fresh(
  () => DashboardPage(
    repository: _FakeDashboardRepository(const []),
    active: true,
  ),
);

@Preview(
  name: 'One category',
  group: 'Dashboard',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget dashboardCategoryPreview() => Fresh(
  () => DashboardCategoryPage(
    tile: CategoryTile(
      category: 'Funding',
      icon: 'moneybag',
      color: 'green',
      dashboards: [
        for (final d in dashboards)
          if (d.category == 'Funding') d,
      ],
    ),
    repository: fakeDashboards(),
  ),
);

/// The dashboards below; for Home and the pages above.
DashboardRepository fakeDashboards() => _FakeDashboardRepository(dashboards);

/// Each dashboard sits in the group of its [Dashboard.category]; `null` goes
/// to Other. `available: false` shows it as under maintenance.
List<Dashboard> get dashboards => [
  const Dashboard(
    id: 1,
    title: 'CASA Lock Overview',
    description: 'Balance and accounts per branch',
    category: 'CASA Lock',
    url: 'https://example.com',
  ),
  const Dashboard(
    id: 2,
    title: 'CASA Lock Booking',
    category: 'CASA Lock',
    url: 'https://example.com',
  ),
  const Dashboard(
    id: 3,
    title: 'Funding Overview',
    description: 'Position, acquisition and average balance',
    category: 'Funding',
    url: 'https://example.com',
  ),
  const Dashboard(
    id: 4,
    title: 'Funding per Product',
    category: 'Funding',
    url: 'https://example.com',
    available: false,
  ),
  const Dashboard(
    id: 5,
    title: 'Financing Bulanan',
    category: 'Financing',
    url: 'https://example.com',
  ),
  const Dashboard(id: 6, title: 'Loose report', url: 'https://example.com'),
];

/// Icon and color per group, set by the admin. Icons: moneybag, receipt,
/// jar, coinhand, crown, barchart, calculator, lock, growth, flow, bank,
/// wallet, coin, star. Colors: green, teal, blue, purple, pink, orange,
/// yellow, red.
const categoryLooks = [
  CategoryLook(name: 'Funding', icon: 'moneybag', color: 'green'),
  CategoryLook(name: 'CASA Lock', icon: 'lock', color: 'red'),
  CategoryLook(name: 'Financing', icon: 'growth', color: 'blue'),
];

class _FakeDashboardRepository extends DashboardRepository {
  _FakeDashboardRepository(this.rows) : super(PreviewSession());

  final List<Dashboard> rows;

  @override
  Future<List<Dashboard>> fetchAll() async => rows;

  @override
  Future<List<int>> recentIds() async => const [3, 1];

  @override
  Future<void> markViewed(int id) async {}

  @override
  Future<List<CategoryLook>> fetchCategoryLooks() async => categoryLooks;
}
