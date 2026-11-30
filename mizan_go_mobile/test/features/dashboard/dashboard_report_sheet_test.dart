import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/media/photo_picker.dart';
import 'package:mizan_go_mobile/core/net/http_json.dart';
import 'package:mizan_go_mobile/features/dashboard/data/dashboard_repository.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/dashboard_report_sheet.dart';

class _FakeRepository extends DashboardRepository {
  _FakeRepository({this.fail}) : super(AuthSession());

  final Object? fail;
  final sent = <(int, ReportReason, String?, Map<String, String>)>[];

  @override
  Future<void> report(
    int id, {
    required ReportReason reason,
    String? note,
    Map<String, String> selections = const {},
    PickedPhoto? screenshot,
  }) async {
    if (fail != null) throw fail!;
    sent.add((id, reason, note, selections));
  }
}

const _dashboard = Dashboard(
  id: 7,
  title: 'Funding Overview',
  url: 'https://x',
  category: 'Funding',
);

Future<bool?> _open(WidgetTester tester, DashboardRepository repository) async {
  bool? result;
  await tester.pumpWidget(
    MaterialApp(
      home: Builder(
        builder: (context) => TextButton(
          onPressed: () async {
            result = await showDashboardReportSheet(
              context: context,
              dashboard: _dashboard,
              repository: repository,
              selections: const {'branch': 'Bogor'},
            );
          },
          child: const Text('open'),
        ),
      ),
    ),
  );
  await tester.tap(find.text('open'));
  await tester.pumpAndSettle();
  return result;
}

void main() {
  testWidgets('send stays off until a reason is picked, then sends it', (
    tester,
  ) async {
    final repository = _FakeRepository();
    await _open(tester, repository);

    expect(find.text('Report a problem'), findsOneWidget);
    final send = find.widgetWithText(FilledButton, 'Send report');
    expect(tester.widget<FilledButton>(send).onPressed, isNull);

    await tester.tap(find.text("Doesn't load"));
    await tester.enterText(find.byType(TextField), 'Blank page');
    await tester.pump();
    await tester.tap(send);
    await tester.pumpAndSettle();

    expect(repository.sent, hasLength(1));
    final (id, reason, note, selections) = repository.sent.single;
    expect((id, reason, note), (7, ReportReason.notLoading, 'Blank page'));
    expect(selections, {'branch': 'Bogor'});
    expect(find.text('Report a problem'), findsNothing);
  });

  testWidgets('too many reports: the sheet stays open with a message', (
    tester,
  ) async {
    final repository = _FakeRepository(
      fail: HttpJsonException(
        Uri.parse('https://x'),
        HttpStatus.tooManyRequests,
        null,
      ),
    );
    await _open(tester, repository);

    await tester.tap(find.text('Data looks wrong'));
    await tester.pump();
    await tester.tap(find.widgetWithText(FilledButton, 'Send report'));
    await tester.pumpAndSettle();

    expect(find.text('Report a problem'), findsOneWidget);
    expect(
      find.text("You've sent several reports already. Try again later."),
      findsOneWidget,
    );
  });

  test('reason keys match the server', () {
    expect(ReportReason.values.map((r) => r.key), [
      'data_wrong',
      'not_loading',
      'filter_wrong',
      'other',
    ]);
  });

  testWidgets('a refused screenshot shows the server\'s reason', (
    tester,
  ) async {
    final repository = _FakeRepository(
      fail: HttpJsonException(Uri.parse('https://x'), 422, {
        'errors': {
          'image': ['The photo dimensions are too large.'],
        },
      }),
    );
    await _open(tester, repository);

    expect(find.text('Add screenshot'), findsOneWidget);
    await tester.tap(find.text('Data looks wrong'));
    await tester.pump();
    await tester.tap(find.widgetWithText(FilledButton, 'Send report'));
    await tester.pumpAndSettle();

    expect(find.text('The photo dimensions are too large.'), findsOneWidget);
  });
}
