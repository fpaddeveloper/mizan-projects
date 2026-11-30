import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/features/profile/data/portfolio_repository.dart';
import 'package:mizan_go_mobile/features/profile/domain/portfolio_models.dart';
import 'package:mizan_go_mobile/features/profile/presentation/profile_page.dart';

Map<String, Object?> _metric(String name, List<num?> values, {num? season}) => {
  'metric': name,
  'cumulative': name == 'acquisition',
  'as_of': '2026-10-31',
  'season_year': 2026,
  'current': values.last,
  'previous': values[values.length - 2],
  'season': season ?? values.last,
  'rank_role': {'rank': 4, 'of': 101, 'label': 'GBRM'},
  'rank_all': {'rank': 6, 'of': 410},
  'months': [
    for (var i = 0; i < values.length; i++)
      {
        'month':
            '2026-${(10 - values.length + 1 + i).toString().padLeft(2, '0')}',
        'value': values[i],
      },
  ],
};

class _FakeRepository extends PortfolioRepository {
  _FakeRepository(this.json) : super(AuthSession());

  final Map<String, Object?> json;

  @override
  Future<Portfolio> fetch() async => Portfolio.fromJson(json);
}

Future<void> _pump(WidgetTester tester, Map<String, Object?> json) async {
  await tester.pumpWidget(
    MaterialApp(
      home: Scaffold(
        body: ProfilePage(
          session: AuthSession(),
          repository: _FakeRepository(json),
        ),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'shows my position, its change, ranks and the Highest Performance',
    (tester) async {
      await _pump(tester, {
        'marketing_name': '2316',
        'role': 'GBRM',
        'metrics': [
          _metric('acquisition', [1e9, 4e8, 0], season: 1.44e10),
          _metric('position', [4.43e10, 3.16e10, 3.19e10]),
        ],
      });

      // Position comes first
      expect(find.text('Balance at the end of Oct 2026'), findsOneWidget);
      expect(find.text('Rp 31.9B'), findsOneWidget);
      expect(find.text('+Rp 300M vs Sep'), findsOneWidget);
      expect(find.text('Rank in GBRM'), findsOneWidget);
      expect(find.text('Highest Performance'), findsOneWidget);

      await tester.tap(find.text('Acquisition'));
      await tester.pumpAndSettle();
      // A running total for the season, like the race
      expect(find.text('Acquired in 2026 through Oct'), findsOneWidget);
      expect(find.text('Rp 1.4B'), findsOneWidget);
      expect(find.text('Nothing acquired in Oct'), findsOneWidget);
      expect(find.text('Best month'), findsOneWidget);
    },
  );

  test('acquisition chart adds the months up from January', () {
    final data = MetricPortfolio.fromJson({
      ..._metric('acquisition', [5e6, 1e7, 1e7, null]),
      'months': [
        {'month': '2025-12', 'value': 5e6},
        {'month': '2026-01', 'value': 1e7},
        {'month': '2026-02', 'value': 1e7},
        {'month': '2026-03', 'value': null},
      ],
    });

    // December belongs to last season; 10 jt + 10 jt = 20 jt in February
    expect(data.chartMonths.map((m) => m.month.month), [1, 2, 3]);
    expect(data.chartMonths.map((m) => m.value), [1e7, 2e7, 2e7]);
    expect(data.valueIn(DateTime(2026, 2)), 1e7);
  });

  testWidgets('without race data it explains why', (tester) async {
    await _pump(tester, {
      'marketing_name': null,
      'role': null,
      'metrics': [
        _metric('position', [null, null]),
      ],
    });

    expect(find.text('No portfolio yet'), findsOneWidget);
    expect(
      find.text('Ask your admin to add your sales code to see your portfolio.'),
      findsOneWidget,
    );
  });

  testWidgets('on a tablet the RM Workstation scrolls without the profile', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await _pump(tester, {
      'marketing_name': '2316',
      'metrics': [
        _metric('position', [4.43e10, 3.16e10, 3.19e10]),
      ],
      'rm_workstation': {
        'as_of': '2026-11-27',
        'sheets': [
          {
            'name': 'A.RMWFI',
            'columns': [
              {'label': 'Product Type', 'kind': 'text'},
              {'label': 'NoA', 'kind': 'number'},
            ],
            'rows': [
              for (var i = 0; i < 30; i++)
                {
                  'kind': 'line',
                  'cells': ['Product $i', i],
                },
            ],
          },
        ],
      },
    });
    final title = find.text('RM Workstation');
    final card = find.text('Sign out');
    final before = (tester.getTopLeft(title), tester.getTopLeft(card));

    await tester.drag(find.text('Product 3'), const Offset(0, -400));
    await tester.pumpAndSettle();
    expect(tester.getTopLeft(title).dy, lessThan(before.$1.dy));
    expect(tester.getTopLeft(card), before.$2, reason: 'the profile stays');
  });
}
