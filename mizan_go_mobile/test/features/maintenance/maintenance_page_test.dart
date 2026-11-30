import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/dashboard/data/dashboard_repository.dart';
import 'package:mizan_go_mobile/features/maintenance/application/maintenance_controller.dart';
import 'package:mizan_go_mobile/features/maintenance/presentation/maintenance_page.dart';
import 'package:mizan_go_mobile/previews/maintenance_preview.dart';
import 'package:mizan_go_mobile/previews/preview_kit.dart';

Future<MaintenanceController> _open(WidgetTester tester) async {
  final session = PreviewSession(server: maintenanceServer);
  final controller = MaintenanceController(session);
  await tester.pumpWidget(
    MaterialApp(
      home: MaintenancePage(
        controller: controller,
        dashboardRepository: DashboardRepository(session),
      ),
    ),
  );
  await tester.pump(const Duration(milliseconds: 400));
  await tester.pumpAndSettle();
  return controller;
}

void main() {
  Finder inDialog(Finder f) =>
      find.descendant(of: find.byType(AlertDialog), matching: f);

  testWidgets('a report shows on top with its follow-ups and closes with '
      'Finish', (tester) async {
    final c = await _open(tester);
    expect(find.text('Reports (1)'), findsOneWidget);
    expect(find.text('Data looks wrong'), findsOneWidget);
    expect(find.text('Bogor shows zero for November.'), findsOneWidget);
    expect(find.text('Checking with the data team.'), findsOneWidget);
    expect(c.newReports, hasLength(1));

    // Reports come first, so the first Finish text button is the report's
    await tester.tap(find.widgetWithText(TextButton, 'Finish').first);
    await tester.pumpAndSettle();
    expect(
      find.text('Ani Rahma will hear the report is done.'),
      findsOneWidget,
    );
    await tester.enterText(inDialog(find.byType(TextField)), 'Fixed, thanks!');
    await tester.tap(inDialog(find.widgetWithText(FilledButton, 'Finish')));
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(
      find.text('Report closed. Ani Rahma has been told.'),
      findsOneWidget,
    );
    expect(find.text('Reports (1)'), findsNothing);
  });

  testWidgets('a follow-up needs text and shows under the report', (
    tester,
  ) async {
    await _open(tester);
    await tester.tap(find.text('Follow up'));
    await tester.pumpAndSettle();
    expect(find.text('Follow up for Ani Rahma'), findsOneWidget);

    final send = inDialog(find.widgetWithText(FilledButton, 'Send'));
    expect(tester.widget<FilledButton>(send).onPressed, isNull);
    await tester.enterText(
      inDialog(find.byType(TextField)),
      'The source was late, it is fixed tomorrow.',
    );
    await tester.pump();
    await tester.tap(send);
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(find.text('Sent. Ani Rahma has been told.'), findsOneWidget);
    expect(
      find.text('The source was late, it is fixed tomorrow.'),
      findsOneWidget,
    );
    expect(find.textContaining('You ·'), findsOneWidget);
    expect(find.text('Reports (1)'), findsOneWidget);
  });

  testWidgets('taking a reported dashboard down leaves the report waiting', (
    tester,
  ) async {
    final c = await _open(tester);
    await tester.tap(find.text('Take down').first);
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'Take down'));
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(c.reports.single.waiting, isTrue);
    expect(c.newReports, isEmpty);
    expect(find.textContaining('This report closes once'), findsOneWidget);
    // Still open for follow-ups and Finish
    expect(find.text('Follow up'), findsOneWidget);
  });

  testWidgets('a shared dashboard waits for the other maintainer', (
    tester,
  ) async {
    final c = await _open(tester);
    final shared = c.dashboards.firstWhere((d) => d.id == 3);
    expect(c.waiting, 2);

    await tester.scrollUntilVisible(
      find.text('Financing Bulanan'),
      300,
      scrollable: find.byType(Scrollable).first,
    );
    // CASA Lock Overview, then Funding Overview
    final finish = find.widgetWithText(FilledButton, 'Finish').at(1);
    await tester.tap(finish);
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    expect(
      find.text(
        'Checked. "Funding Overview" comes back once Sari also tap Finish.',
      ),
      findsOneWidget,
    );
    expect(c.checkedByMe(shared), isTrue);
    expect(c.waiting, 1);
    expect(c.waitingOnOthers, 1);
    expect(find.text('You checked · waiting for Sari'), findsOneWidget);
  });
}
