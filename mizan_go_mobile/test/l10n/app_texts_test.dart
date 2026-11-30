import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/l10n/app_texts.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';
import 'package:mizan_go_mobile/core/l10n/message_format.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../tool/gen_app_texts.dart' as gen;

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => SharedPreferences.setMockInitialValues({}));
  tearDown(() async {
    AppTexts.instance.debugUse(null);
    await AppLocale.instance.choose(null);
  });

  void serverSends(Map<String, Map<String, String>> texts) =>
      AppTexts.instance.debugUse({
        'version': '${texts.hashCode}',
        'languages': [
          {'code': 'en', 'name': 'English'},
          {'code': 'id', 'name': 'Bahasa Indonesia'},
          {'code': 'ms', 'name': 'Bahasa Melayu'},
          // Flutter's own widgets can't speak it, so the app doesn't offer it
          {'code': 'xx', 'name': 'Nowhere'},
        ],
        'texts': texts,
      });

  test('the overlay is up to date with the .arb files', () {
    String squeeze(String s) =>
        s.replaceAll(RegExp(r'\s+'), '').replaceAll(RegExp(r',(?=[)\]}])'), '');
    final made = gen.generate(File(gen.source).readAsStringSync());
    expect(
      squeeze(File(gen.target).readAsStringSync()),
      squeeze(made),
      reason: 'Run: dart run tool/gen_app_texts.dart',
    );
  });

  group('formatMessage', () {
    test('fills names, plurals and selects', () {
      expect(formatMessage('Halo {name}!', {'name': 'Ani'}, 'id'), 'Halo Ani!');
      const replies =
          '{count, plural, =1{1 balasan} other{{count} balasan, # semua}}';
      expect(formatMessage(replies, {'count': 1}, 'id'), '1 balasan');
      expect(formatMessage(replies, {'count': 4}, 'id'), '4 balasan, 4 semua');
      expect(
        formatMessage('{n, plural, one{one} other{many}}', {'n': 1}, 'en'),
        'one',
      );
      expect(
        formatMessage('{s, select, open{Buka} other{Lain}}', {'s': 'x'}, 'id'),
        'Lain',
      );
    });

    test('a broken message throws', () {
      for (final broken in ['Halo {name', 'Halo }', '{count, plural, =1{x}}']) {
        expect(
          () => formatMessage(broken, {'name': 'A', 'count': 2}, 'id'),
          throwsFormatException,
          reason: broken,
        );
      }
      expect(() => formatMessage('{other}', {}, 'id'), throwsFormatException);
    });
  });

  test('a text set in the admin replaces the app own', () {
    serverSends({
      'id': {
        'homeDashboards': 'Dashboard Saya',
        'homeNewReplies':
            '{count, plural, =1{Satu balasan} other{{count} balasan masuk}}',
        // Broken: the app keeps its own
        'dashResults': '{count} hasil untuk {query',
      },
    });
    final id = AppLocale.instance.stringsFor(const Locale('id'));
    expect(id.homeDashboards, 'Dashboard Saya');
    expect(id.homeNewReplies(1), 'Satu balasan');
    expect(id.homeNewReplies(3), '3 balasan masuk');
    expect(id.dashResults(2, 'casa'), contains('casa'));
    expect(id.loginButton, 'Masuk');
    // English untouched
    expect(
      AppLocale.instance.stringsFor(const Locale('en')).homeDashboards,
      'Dashboards',
    );
  });

  test('a language added in the admin shows in English until set', () async {
    serverSends({
      'ms': {'loginButton': 'Log masuk'},
    });
    expect(AppLocale.supported.map((l) => l.languageCode), ['en', 'id', 'ms']);
    final ms = AppLocale.instance.stringsFor(const Locale('ms'));
    expect(ms.loginButton, 'Log masuk');
    expect(ms.homeDashboards, 'Dashboards');
    expect(ms.languageName, 'Bahasa Melayu');

    await AppLocale.instance.choose(const Locale('ms'));
    expect(AppLocale.instance.strings.loginButton, 'Log masuk');

    // Removed in the admin: back to the phone's language
    AppTexts.instance.debugUse({'version': 'v2', 'languages': [], 'texts': {}});
    expect(AppLocale.instance.chosen, isNull);
  });

  testWidgets('widgets get the new texts when they change', (tester) async {
    await AppLocale.instance.choose(const Locale('id'));
    await tester.pumpWidget(
      ListenableBuilder(
        listenable: AppLocale.instance,
        builder: (context, _) => MaterialApp(
          locale: AppLocale.instance.current,
          supportedLocales: AppLocale.supported,
          localizationsDelegates: [
            AppTextsDelegate(AppLocale.instance.revision),
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          home: Builder(
            builder: (context) => Text(context.l10n.homeDashboards),
          ),
        ),
      ),
    );
    expect(find.text('Dashboard'), findsOneWidget);

    serverSends({
      'id': {'homeDashboards': 'Dashboard Saya'},
    });
    await tester.pumpAndSettle();
    expect(find.text('Dashboard Saya'), findsOneWidget);
  });
}
