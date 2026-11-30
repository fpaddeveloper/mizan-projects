import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/features/dashboard/data/dashboard_repository.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/category_path.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/dashboard_page.dart';

class _FakeRepository extends DashboardRepository {
  _FakeRepository(this.dashboards, {this.recent = const []})
    : super(AuthSession());

  final List<Dashboard> dashboards;
  final List<int> recent;

  @override
  Future<List<Dashboard>> fetchAll() async => dashboards;

  @override
  Future<List<int>> recentIds() async => recent;

  @override
  Future<List<CategoryLook>> fetchCategoryLooks() async => const [
    CategoryLook(name: 'Funding', icon: 'moneybag', color: 'green'),
    CategoryLook(name: 'CASA Lock', icon: 'lock', color: 'red'),
  ];
}

Dashboard _d(int id, String title, String? category) =>
    Dashboard(id: id, title: title, url: 'https://x', category: category);

Future<void> _pump(
  WidgetTester tester,
  List<Dashboard> dashboards, {
  List<int> recent = const [],
}) async {
  await tester.pumpWidget(
    MaterialApp(
      home: Scaffold(
        body: DashboardPage(
          repository: _FakeRepository(dashboards, recent: recent),
          active: true,
        ),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  setUpAll(() => RiveArtboard.enabled = false);

  final dashboards = [
    _d(1, 'CASA Lock Overview', 'CASA Lock'),
    _d(2, 'CASA Lock Booking', 'CASA Lock'),
    _d(3, 'Funding Overview', 'Funding'),
    _d(4, 'Loose report', null),
  ];

  testWidgets('shows the categories first, in the admin order, with Other '
      'last; a tile opens only its dashboards', (tester) async {
    await _pump(tester, dashboards);

    expect(find.text('3 categories · 4 reports'), findsOneWidget);
    expect(find.text('Funding Overview'), findsNothing);
    expect(
      tester.getTopLeft(find.text('Funding')).dy,
      lessThan(tester.getTopLeft(find.text('CASA Lock')).dy),
    );
    expect(
      tester.getTopLeft(find.text('CASA Lock')).dy,
      lessThan(tester.getTopLeft(find.text('Other')).dy),
    );
    expect(find.text('2 reports'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('CASA Lock, 2 reports'));
    // The tile shows its press before the page opens
    await tester.pump(const Duration(milliseconds: 200));
    await tester.pumpAndSettle();

    expect(find.text('CASA Lock Overview'), findsOneWidget);
    expect(find.text('CASA Lock Booking'), findsOneWidget);
    expect(find.text('Funding Overview'), findsNothing);
    expect(find.text('Loose report'), findsNothing);
  });

  testWidgets('no categories: the reports right away', (tester) async {
    await _pump(tester, [_d(1, 'A', null), _d(2, 'B', null)]);

    expect(find.text('Other'), findsNothing);
    expect(find.text('A'), findsOneWidget);
    expect(find.text('B'), findsOneWidget);
  });

  testWidgets('no dashboards: empty state', (tester) async {
    await _pump(tester, []);

    expect(find.text('No dashboards yet'), findsOneWidget);
    expect(find.byType(RiveArtboard), findsOneWidget);
  });

  testWidgets('the category of the dashboard opened last gets a badge', (
    tester,
  ) async {
    await _pump(tester, dashboards, recent: [99, 3, 1]);

    final tileLabel = find.descendant(
      of: find.byType(CategoryPath),
      matching: find.text('Funding'),
    );
    expect(find.text('Last opened'), findsOneWidget);
    expect(
      (tester.getCenter(find.text('Last opened')).dy -
              tester.getTopLeft(tileLabel).dy)
          .abs(),
      lessThan(130),
    );
  });

  testWidgets('the card on top reopens the dashboard opened last', (
    tester,
  ) async {
    await _pump(tester, dashboards, recent: [99, 3, 1]);

    expect(find.text('Continue where you left off'), findsOneWidget);
    expect(find.text('Funding Overview'), findsOneWidget);
  });

  testWidgets('nothing opened yet: no badge and no continue card', (
    tester,
  ) async {
    await _pump(tester, dashboards);
    expect(find.text('Last opened'), findsNothing);
    expect(find.text('Continue where you left off'), findsNothing);
  });

  testWidgets('search suggests as you type and Enter lists the results', (
    tester,
  ) async {
    await _pump(tester, dashboards);

    await tester.tap(find.byIcon(Icons.search_rounded));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'overv');
    await tester.pumpAndSettle();

    expect(find.text('See all 2 results for "overv"'), findsOneWidget);

    await tester.testTextInput.receiveAction(TextInputAction.search);
    await tester.pumpAndSettle();

    expect(find.text('2 results for "overv"'), findsOneWidget);
    expect(find.text('CASA Lock Overview'), findsOneWidget);
    expect(find.text('Funding Overview'), findsOneWidget);
    expect(find.text('CASA Lock Booking'), findsNothing);

    await tester.tap(find.text('Clear'));
    await tester.pumpAndSettle();
    expect(find.text('CASA Lock Booking'), findsNothing);
    expect(find.text('3 categories · 4 reports'), findsOneWidget);
  });

  testWidgets('a typo gets a "Did you mean" suggestion', (tester) async {
    await _pump(tester, dashboards);

    await tester.tap(find.byIcon(Icons.search_rounded));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'xasa lokc');
    await tester.pumpAndSettle();

    expect(find.text('No dashboards match "xasa lokc".'), findsOneWidget);
    expect(
      find.textContaining('Did you mean', findRichText: true),
      findsOneWidget,
    );
  });
}
