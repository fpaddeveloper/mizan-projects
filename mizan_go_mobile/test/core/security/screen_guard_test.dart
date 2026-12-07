import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/security/screen_guard.dart';
import 'package:no_screenshot/constants.dart';

void main() {
  final calls = <String>[];

  setUp(() {
    calls.clear();
    ScreenGuard.reset();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          const MethodChannel(screenshotMethodChannel),
          (call) async {
            calls.add(call.method);
            return true;
          },
        );
  });

  // Lets the queued platform calls finish
  Future<void> settle(WidgetTester tester) async {
    for (var i = 0; i < 3; i++) {
      await tester.runAsync(() => Future<void>.delayed(Duration.zero));
      await tester.pump();
    }
  }

  testWidgets('blocks capture until the last secure area goes', (tester) async {
    Widget pages({required bool first, required bool second}) => Column(
      children: [
        if (first) const SecureArea(child: SizedBox()),
        if (second) const SecureArea(child: SizedBox()),
      ],
    );

    await tester.pumpWidget(pages(first: true, second: true));
    await settle(tester);
    expect(calls, [screenShotOffConst]);

    await tester.pumpWidget(pages(first: false, second: true));
    await settle(tester);
    expect(calls, [screenShotOffConst]);

    await tester.pumpWidget(pages(first: false, second: false));
    await settle(tester);
    expect(calls, [screenShotOffConst, screenShotOnConst]);
  });

  testWidgets('follows enabled as a tab is chosen and left', (tester) async {
    Widget tab({required bool enabled}) =>
        SecureArea(enabled: enabled, child: const SizedBox());

    await tester.pumpWidget(tab(enabled: false));
    await settle(tester);
    expect(calls, isEmpty);

    await tester.pumpWidget(tab(enabled: true));
    await settle(tester);
    await tester.pumpWidget(tab(enabled: false));
    await settle(tester);
    expect(calls, [screenShotOffConst, screenShotOnConst]);
  });
}
