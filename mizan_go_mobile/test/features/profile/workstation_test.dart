import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/widgets/side_scroll_hint.dart';
import 'package:mizan_go_mobile/features/profile/domain/portfolio_models.dart';
import 'package:mizan_go_mobile/features/profile/presentation/profile_page.dart';

Map<String, Object?> _json() => {
  'metrics': const [],
  'rm_workstation': {
    'as_of': '2026-11-27',
    'sheets': [
      {
        'name': 'A.RMWFI',
        'facts': [
          {'label': 'Business Category', 'value': 'Financing'},
        ],
        'columns': [
          {'label': 'Currency Type', 'kind': 'text'},
          {'label': 'Product Type', 'kind': 'text'},
          {'label': 'NoA', 'kind': 'number'},
          {'label': 'Vol (IDR)', 'kind': 'rupiah'},
        ],
        'rows': [
          {
            'kind': 'line',
            'cells': ['IDR', 'CorpBank', 3, 1500000000],
          },
          {
            'kind': 'line',
            'cells': ['IDR', 'PTA', 1045, 250000000],
          },
          {
            'kind': 'subtotal',
            'cells': ['IDR', null, 1048, 1750000000],
          },
          {
            'kind': 'line',
            'cells': ['FCY', 'CorpBank', 1, 900000000],
          },
          {
            'kind': 'total',
            'cells': [null, null, 1049, 2650000000],
          },
        ],
      },
      {
        'name': 'A.RMWCIF',
        'columns': [
          {'label': 'CIFNO', 'kind': 'number'},
          {'label': 'NOA Funding', 'kind': 'number'},
        ],
        'rows': [
          {
            'kind': 'line',
            'cells': [40, 52.5],
          },
        ],
      },
    ],
  },
};

Widget _table(Workstation ws) => MaterialApp(
  home: Scaffold(
    body: SingleChildScrollView(child: WorkstationTable(workstation: ws)),
  ),
);

void main() {
  test('the portfolio carries a tab per uploaded sheet', () {
    final ws = Portfolio.fromJson(_json()).workstation!;
    expect(ws.asOf, DateTime(2026, 11, 27));
    expect(ws.sheets.map((s) => s.name), ['A.RMWFI', 'A.RMWCIF']);
    final fin = ws.sheets.first;
    expect(fin.facts.single, ('Business Category', 'Financing'));
    expect(fin.columns.last.kind, WorkstationColumnKind.rupiah);
    expect(fin.rows[2].kind, WorkstationRowKind.subtotal);
    expect(fin.isFigures, isFalse);
    expect(ws.sheets.last.isFigures, isTrue);
    // Only rm_workstation is read
    expect(
      Portfolio.fromJson({
        'metrics': const [],
        'workstation': {'products': const []},
      }).workstation,
      isNull,
    );
  });

  test('numbers keep the Indonesian thousands dot', () {
    expect(
      WorkstationTable.format(1045, WorkstationColumnKind.number),
      '1.045',
    );
    expect(
      WorkstationTable.format(-1200, WorkstationColumnKind.number),
      '-1.200',
    );
    expect(
      WorkstationTable.format(2650000000, WorkstationColumnKind.rupiah),
      'Rp 2.6B',
    );
    expect(WorkstationTable.format('PTA', WorkstationColumnKind.text), 'PTA');
  });

  testWidgets('a sheet shows as a pivot with subtotals and a total', (
    tester,
  ) async {
    await tester.pumpWidget(_table(Portfolio.fromJson(_json()).workstation!));
    expect(find.text('A.RMWFI'), findsOneWidget);
    expect(
      find.textContaining('Financing', findRichText: true),
      findsOneWidget,
      reason: 'the fact',
    );
    expect(find.text('Currency Type'), findsOneWidget);
    // IDR is written once for its two rows, then in its subtotal
    expect(find.text('IDR'), findsOneWidget);
    expect(find.text('Total IDR'), findsOneWidget);
    expect(find.text('1.045'), findsOneWidget);
    expect(find.text('Total'), findsOneWidget);
    expect(find.text('Rp 2.6B'), findsOneWidget);
    expect(find.text('As of 27 Nov 2026'), findsOneWidget);
  });

  testWidgets('a sheet of only numbers shows as tiles', (tester) async {
    await tester.pumpWidget(_table(Portfolio.fromJson(_json()).workstation!));
    await tester.tap(find.text('A.RMWCIF'));
    await tester.pump();
    expect(find.text('CIFNO'), findsOneWidget);
    expect(find.text('40'), findsOneWidget);
    expect(find.text('52.50'), findsOneWidget);
    expect(find.text('Currency Type'), findsNothing);
  });

  testWidgets('the table fits the phone; a tapped column opens in full', (
    tester,
  ) async {
    // The test font draws every letter as a square, so this is a narrow phone
    tester.view.physicalSize = const Size(380, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final json = _json();
    final sheet =
        ((json['rm_workstation']! as Map)['sheets'] as List).first as Map;
    (sheet['rows'] as List).first['cells'][1] = 'Consumer Financing Syariah';
    await tester.pumpWidget(_table(Portfolio.fromJson(json).workstation!));
    expect(tester.takeException(), isNull);
    expect(find.text('Tap a column with » to see it in full.'), findsOneWidget);
    expect(find.byType(SingleChildScrollView), findsNWidgets(2));

    await tester.tap(find.text('Product Type'));
    await tester.pump();
    expect(find.textContaining('Swipe the table'), findsOneWidget);
    // The page scroll, the tabs, and now the table
    expect(find.byType(SingleChildScrollView), findsNWidgets(3));

    await tester.tap(find.text('Product Type'));
    await tester.pump();
    expect(find.textContaining('Swipe the table'), findsNothing);
  });

  testWidgets('tabs cut off at the edge show an arrow that scrolls on', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(380, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final json = _json();
    final sheets = (json['rm_workstation']! as Map)['sheets'] as List;
    for (final name in ['A.RMWFBI', 'A.RMWRKSD', 'A.RMWBNC', 'A.RMWEXTRA']) {
      sheets.add(<String, Object>{
        ...sheets.last as Map<String, Object>,
        'name': name,
      });
    }
    await tester.pumpWidget(_table(Portfolio.fromJson(json).workstation!));
    await tester.pumpAndSettle();

    final tabs = find.byType(SideScrollHint).first;
    double shown(IconData icon) => tester
        .widget<AnimatedOpacity>(
          find
              .ancestor(
                of: find.descendant(of: tabs, matching: find.byIcon(icon)),
                matching: find.byType(AnimatedOpacity),
              )
              .first,
        )
        .opacity;
    expect(shown(Icons.chevron_right_rounded), 1, reason: 'more to the right');
    expect(shown(Icons.chevron_left_rounded), 0, reason: 'nothing to the left');

    await tester.tap(find.byIcon(Icons.chevron_right_rounded).first);
    await tester.pumpAndSettle();
    expect(
      shown(Icons.chevron_left_rounded),
      1,
      reason: 'now some to the left',
    );

    // A tab cut off at the right edge slides fully into view when tapped
    final names = [
      'A.RMWCIF',
      'A.RMWFBI',
      'A.RMWRKSD',
      'A.RMWBNC',
      'A.RMWEXTRA',
    ];
    final cut = names.firstWhere((n) {
      final r = tester.getRect(find.text(n));
      return r.left < 330 && r.right > 380;
    });
    await tester.tapAt(
      Offset(
        tester.getRect(find.text(cut)).left + 8,
        tester.getCenter(find.text(cut)).dy,
      ),
    );
    await tester.pumpAndSettle();
    expect(tester.getRect(find.text(cut)).right, lessThanOrEqualTo(380));
  });
}
