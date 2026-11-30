import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/features/chat/application/chat_controller.dart';
import 'package:mizan_go_mobile/features/chat/data/chat_api.dart';
import 'package:mizan_go_mobile/core/realtime/realtime_socket.dart';
import 'package:mizan_go_mobile/features/chat/data/chat_realtime.dart';
import 'package:mizan_go_mobile/features/help/application/help_bot.dart';
import 'package:mizan_go_mobile/features/help/data/help_api.dart';
import 'package:mizan_go_mobile/features/help/domain/help_models.dart';
import 'package:mizan_go_mobile/features/help/domain/help_search.dart';
import 'package:mizan_go_mobile/features/help/presentation/help_page.dart';
import 'package:shared_preferences/shared_preferences.dart';

final _data = HelpData.fromJson({
  'bot': {
    'name': {'en': 'Mizan Assistant', 'id': 'Asisten Mizan'},
  },
  'topics': [
    {
      'id': 1,
      'name': {'en': 'Account', 'id': 'Akun'},
      'icon': 'lock',
      'desk': 'Call Center IT',
      'articles': [
        {
          'id': 10,
          'question': {
            'en': 'I forgot my password',
            'id': 'Saya lupa password',
          },
          'answer': {'en': '<p>Reset it.</p>', 'id': '<p>Atur ulang.</p>'},
          'keywords': 'sandi login',
        },
        {
          'id': 11,
          'question': {'en': 'How do I change my photo?', 'id': ''},
          'answer': {'en': '<p>Open My Profile.</p>', 'id': ''},
        },
      ],
    },
    {
      'id': 2,
      'name': {'en': 'Dashboards', 'id': 'Dashboard'},
      'icon': 'barchart',
      'desk': 'Call Center FPAD',
      'articles': [
        {
          'id': 20,
          'question': {'en': 'Why is my dashboard empty?', 'id': ''},
          'answer': {'en': '<p>Check your branch.</p>', 'id': ''},
        },
      ],
    },
  ],
});

class _FakeApi extends HelpApi {
  _FakeApi() : super(AuthSession());

  final events = <String>[];

  @override
  Future<HelpData> load() async => _data;

  @override
  Future<void> viewed(int articleId) async => events.add('viewed $articleId');

  @override
  Future<void> feedback(int articleId, {required bool helpful}) async =>
      events.add('${helpful ? 'helpful' : 'not helpful'} $articleId');
}

HelpBot _bot(_FakeApi api) => HelpBot(api: api, typingDelay: Duration.zero);

void main() {
  setUpAll(() => RiveArtboard.enabled = false);
  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('search matches either language and the search words', () {
    expect(searchHelp(_data.topics, 'lupa').single.id, 10);
    expect(searchHelp(_data.topics, 'sandi').single.id, 10);
    expect(searchHelp(_data.topics, 'dashboard empty').single.id, 20);
    expect(searchHelp(_data.topics, 'payroll'), isEmpty);
  });

  test('a call center is offered only after No on an answer', () async {
    final api = _FakeApi();
    final bot = _bot(api);
    await bot.start();
    final account = _data.topics.first;

    bot.pickTopic(account);
    expect(bot.step, isA<AtTopic>());
    bot.pickArticle(account.articles.first);
    expect(bot.step, isA<AtAnswer>());
    bot.notHelpful();
    final step = bot.step as AtEscalate;
    expect(step.desk, 'Call Center IT');
    await Future<void>.delayed(Duration.zero);
    expect(api.events, ['viewed 10', 'not helpful 10']);
  });

  test('back walks up one step at a time, then lets the page close', () async {
    final bot = _bot(_FakeApi());
    await bot.start();
    final account = _data.topics.first;

    bot.pickTopic(account);
    bot.pickArticle(account.articles.first);
    expect(bot.back(), isTrue);
    expect(bot.step, isA<AtTopic>());
    expect(bot.back(), isTrue);
    expect(bot.step, isA<AtMenu>());
    expect(bot.back(), isFalse);
  });

  test('main menu and start over both return to the topics', () async {
    final bot = _bot(_FakeApi());
    await bot.start();
    bot.pickTopic(_data.topics.first);
    bot.pickArticle(_data.topics.first.articles.first);
    bot.mainMenu();
    expect(bot.step, isA<AtMenu>());

    bot.search('photo');
    expect((bot.step as AtResults).results.single.id, 11);
    bot.restart();
    expect(bot.step, isA<AtMenu>());
    expect(bot.entries, hasLength(1));
    expect(bot.canGoBack, isFalse);
  });

  test('Help speaks the app language', () async {
    final bot = _bot(_FakeApi());
    await bot.start();
    expect(bot.language, 'en');
    expect(bot.data!.botName.of(bot.language), 'Mizan Assistant');

    await AppLocale.instance.choose(const Locale('id'));
    expect(bot.language, 'id');
    expect(bot.data!.botName.of(bot.language), 'Asisten Mizan');
    await AppLocale.instance.choose(null);
  });

  testWidgets('the page walks from a topic to the call center button', (
    tester,
  ) async {
    final session = AuthSession(apiBaseUrl: 'http://127.0.0.1:9');
    final chat = ChatController(
      api: ChatApi(session),
      realtime: ChatRealtime(socket: RealtimeSocket.offline()),
      userId: 1,
    );
    final bot = _bot(_FakeApi());
    addTearDown(() => AppLocale.instance.choose(null));
    await tester.pumpWidget(
      ListenableBuilder(
        listenable: AppLocale.instance,
        builder: (context, _) => MaterialApp(
          locale: AppLocale.instance.current,
          supportedLocales: AppLocalizations.supportedLocales,
          localizationsDelegates: const [
            AppLocalizations.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          home: HelpPage(chat: chat, bot: bot),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Mizan Assistant'), findsOneWidget);
    expect(find.textContaining('What do you need help with?'), findsOneWidget);
    // No way to a call center from the topic list
    expect(find.textContaining('Write to'), findsNothing);

    await tester.tap(find.text('Account'));
    await tester.pumpAndSettle();
    expect(find.text('Pick another topic'), findsOneWidget);
    expect(find.textContaining('Write to'), findsNothing);

    await tester.tap(find.text('I forgot my password'));
    await tester.pumpAndSettle();
    expect(find.text('Reset it.'), findsOneWidget);
    expect(find.text('Main menu'), findsOneWidget);

    await tester.tap(find.text('No'));
    await tester.pumpAndSettle();
    expect(find.text('Write to Call Center IT'), findsOneWidget);
    expect(find.text('Back to the answers'), findsOneWidget);

    // Indonesian from the app's language picker: the conversation switches
    await tester.tap(find.byTooltip('Language'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Bahasa Indonesia'));
    await tester.pumpAndSettle();
    expect(find.text('Tulis ke Call Center IT'), findsOneWidget);
    expect(find.text('Atur ulang.'), findsOneWidget);

    await tester.tap(find.text('Menu utama'));
    await tester.pumpAndSettle();
    expect(find.text('Akun'), findsWidgets);
  });
}
