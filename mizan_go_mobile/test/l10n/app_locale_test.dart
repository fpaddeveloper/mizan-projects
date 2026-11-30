import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';
import 'package:mizan_go_mobile/core/utils/formatters.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('AppLocale.resolve', () {
    test('picks the first language the app has', () {
      expect(
        AppLocale.resolve(const [Locale('fr'), Locale('id', 'ID')]),
        const Locale('id'),
      );
    });

    test('falls back to English', () {
      expect(AppLocale.resolve(const [Locale('fr')]), const Locale('en'));
    });
  });

  test('a picked language is kept and can be cleared', () async {
    SharedPreferences.setMockInitialValues({});
    await AppLocale.instance.choose(const Locale('id'));
    expect(AppLocale.instance.current, const Locale('id'));
    expect(AppLocale.instance.strings.loginButton, 'Masuk');

    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('app.locale'), 'id');

    await AppLocale.instance.choose(null);
    expect(AppLocale.instance.chosen, isNull);
    expect(prefs.getString('app.locale'), isNull);
  });

  test('day and month names follow the language', () async {
    SharedPreferences.setMockInitialValues({});
    final date = DateTime(2026, 8, 6);
    expect(formatShortDate(date), 'Thu, 6 Aug');
    await AppLocale.instance.choose(const Locale('id'));
    expect(formatShortDate(date), 'Kam, 6 Agu');
    expect(monthShort(5), 'Mei');
    expect(formatRupiahCompact(98.7e6), 'Rp 98,7 jt');
    expect(formatRupiahCompact(48e9), 'Rp 48 M');
    await AppLocale.instance.choose(null);
  });

  testWidgets('widgets read the app language', (tester) async {
    Widget app(Locale locale) => MaterialApp(
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: Builder(
        builder: (context) => Column(
          children: [
            Text(context.l10n.loginButton),
            Text(context.l10n.navRace),
          ],
        ),
      ),
    );

    await tester.pumpWidget(app(const Locale('id')));
    await tester.pumpAndSettle();
    expect(find.text('Masuk'), findsOneWidget);
    expect(find.text('Race'), findsOneWidget);

    await tester.pumpWidget(app(const Locale('en')));
    await tester.pumpAndSettle();
    expect(find.text('Log in'), findsOneWidget);
  });
}
