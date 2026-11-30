import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';
import 'package:mizan_go_mobile/features/legal/privacy_policy_page.dart';

Widget _app(PrivacyPolicyLoader load, {String locale = 'id'}) => MaterialApp(
  locale: Locale(locale),
  supportedLocales: AppLocalizations.supportedLocales,
  localizationsDelegates: const [
    AppLocalizations.delegate,
    GlobalMaterialLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
  ],
  home: PrivacyPolicyPage(load: load),
);

void main() {
  test('reads the policy and falls back to the other language', () {
    final policy = PrivacyPolicy.fromJson({
      'en': '<h1>Privacy</h1>',
      'id': '',
      'updated_at': '2026-11-24T10:00:00+07:00',
    });
    expect(policy.inLanguage('en'), '<h1>Privacy</h1>');
    expect(policy.inLanguage('id'), '<h1>Privacy</h1>');
    expect(policy.updatedAt, isNotNull);
    expect(PrivacyPolicy.fromJson({'en': 'a', 'id': 'b'}).updatedAt, isNull);
  });

  for (final (name, size) in [
    ('phone', const Size(390, 844)),
    ('tablet', const Size(1194, 834)),
  ]) {
    testWidgets('shows the policy in the app language on a $name', (
      tester,
    ) async {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.reset);

      await tester.pumpWidget(
        _app(
          () async => PrivacyPolicy(
            en: '<h1>Mizan Go Privacy Policy</h1>',
            id: '<h1>Kebijakan Privasi Mizan Go</h1><div>Data aman.</div>',
            updatedAt: DateTime(2026, 11, 24),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Kebijakan Privasi'), findsOneWidget);
      expect(find.text('Kebijakan Privasi Mizan Go'), findsOneWidget);
      expect(find.textContaining('Terakhir diperbarui'), findsOneWidget);
      expect(find.text('Mizan Go Privacy Policy'), findsNothing);

      // Text stays in a readable column on a tablet
      final text = tester.getRect(find.text('Data aman.', findRichText: true));
      expect(text.left, size.width > 600 ? greaterThan(200) : lessThan(40));
      expect(tester.takeException(), isNull);
    });
  }

  testWidgets('a failed load can be tried again', (tester) async {
    var calls = 0;
    await tester.pumpWidget(
      _app(() async {
        calls++;
        if (calls == 1) throw Exception('offline');
        return const PrivacyPolicy(en: '<div>Hi</div>', id: '<div>Halo</div>');
      }),
    );
    await tester.pumpAndSettle();

    expect(find.text('Kebijakan privasi tidak bisa dimuat.'), findsOneWidget);
    await tester.tap(find.text('Coba lagi'));
    await tester.pumpAndSettle();
    expect(find.text('Halo', findRichText: true), findsOneWidget);
    expect(calls, 2);
  });
}
