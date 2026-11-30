import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/widgets/option_picker.dart';

void main() {
  testWidgets('the sheet fits a phone on its side and scrolls', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(852, 393) * 3;
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    String? picked;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => TextButton(
            onPressed: () async => picked = await showOptionSheet<String>(
              context: context,
              title: 'Language',
              options: const ['', 'en', 'id', 'ar', 'ms'],
              selected: 'en',
              labelOf: (o) => o.isEmpty ? 'Same as phone' : o,
            ),
            child: const Text('open'),
          ),
        ),
      ),
    );
    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);

    await tester.scrollUntilVisible(find.text('ms'), 50);
    await tester.tap(find.text('ms'));
    await tester.pumpAndSettle();
    expect(picked, 'ms');
  });
}
