import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/dashboard/data/dashboard_repository.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';

void main() {
  test('parses the /api/dashboards reply', () {
    final dashboards = parseDashboards([
      {
        'id': 3,
        'title': 'Penjualan',
        'description': null,
        'category': 'Funding',
        'thumbnailUrl': 'http://localhost:8080/storage/dashboards/a.png',
        'url': 'https://lookerstudio.google.com/embed/reporting/x?params=y',
        'filters': [
          {
            'paramId': 'df25',
            'label': 'Branch',
            'values': ['Bogor', 'Jakarta Pusat'],
            'selected': null,
          },
        ],
      },
      {
        'id': 4,
        'title': 'Funding',
        'category': '  ',
        'url': 'https://example.com',
        'filters': [],
      },
    ]);

    expect(dashboards, hasLength(2));
    final first = dashboards.first;
    expect(first.id, 3);
    expect(first.description, isNull);
    expect(first.category, 'Funding');
    expect(dashboards.last.category, isNull);
    expect(first.thumbnailUrl, endsWith('a.png'));
    expect(first.filters.single.paramId, 'df25');
    expect(first.filters.single.values, ['Bogor', 'Jakarta Pusat']);
    expect(first.filters.single.selected, isNull);
    expect(dashboards.last.thumbnailUrl, isNull);
    expect(dashboards.last.filters, isEmpty);
  });

  test('no dashboards', () {
    expect(parseDashboards([]), isEmpty);
  });

  test('groups by category in admin order, without a category last', () {
    Dashboard d(int id, String? category) =>
        Dashboard(id: id, title: '$id', url: 'u', category: category);

    final groups = groupByCategory([
      d(1, 'CASA Lock'),
      d(2, null),
      d(3, 'Funding'),
      d(4, 'CASA Lock'),
    ]);

    expect(groups.map((g) => g.category), ['CASA Lock', 'Funding', null]);
    expect(groups.first.dashboards.map((d) => d.id), [1, 4]);
    expect(groups.last.dashboards.single.id, 2);
  });

  test('parses the /api/dashboards/categories reply', () {
    final looks = parseCategoryLooks([
      {'name': 'Funding', 'icon': 'moneybag', 'color': 'green', 'count': 8},
    ]);
    expect(looks.single.name, 'Funding');
    expect(looks.single.icon, 'moneybag');
    expect(looks.single.color, 'green');
  });

  test('category tiles follow the admin order; unknown categories and '
      'Other come last', () {
    Dashboard d(int id, String? category) =>
        Dashboard(id: id, title: '$id', url: 'u', category: category);

    final tiles = categoryTiles(
      [
        d(1, 'New one'),
        d(2, null),
        d(3, 'Funding'),
        d(4, 'CASA Lock'),
        d(5, 'Funding'),
      ],
      const [
        CategoryLook(name: 'CASA Lock', icon: 'lock', color: 'red'),
        CategoryLook(name: 'Funding', icon: 'moneybag', color: 'green'),
      ],
    );

    expect(
      [for (final t in tiles) t.label],
      ['CASA Lock', 'Funding', 'New one', 'Other'],
    );
    expect(tiles[1].icon, 'moneybag');
    expect(tiles[1].dashboards.map((d) => d.id), [3, 5]);
    expect(tiles[2].icon, 'star');
    expect(tiles[3].category, isNull);
  });

  test('a taken-down dashboard keeps its card but cannot be opened', () {
    final dashboards = parseDashboards([
      {
        'id': 5,
        'title': 'Funding',
        'url': '',
        'filters': [],
        'available': false,
        'downSince': '2026-11-11T23:00:00Z',
      },
      {
        'id': 6,
        'title': 'Lending',
        'url': 'https://example.com',
        'filters': [],
        'available': false,
        'downSince': '2026-11-11T23:00:00Z',
      },
      // Older servers send neither field
      {'id': 7, 'title': 'Old', 'url': 'https://example.com', 'filters': []},
    ]);

    final down = dashboards[0];
    expect(down.available, isFalse);
    expect(down.canOpen, isFalse);
    expect(down.downSince, DateTime.utc(2026, 11, 11, 23));
    // Its maintainer still gets the URL to check it
    expect(dashboards[1].available, isFalse);
    expect(dashboards[1].canOpen, isTrue);
    expect(dashboards[2].available, isTrue);
    expect(dashboards[2].downSince, isNull);
  });
}
