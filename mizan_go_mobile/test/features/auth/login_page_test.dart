import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/auth/background_lock.dart';
import 'package:mizan_go_mobile/core/auth/biometric_unlock.dart';
import 'package:mizan_go_mobile/core/utils/hijri.dart';
import 'package:mizan_go_mobile/features/auth/login_page.dart';
import 'package:mizan_go_mobile/features/auth/login_screen/hijri_calendar.dart';
import 'package:mizan_go_mobile/features/auth/login_screen/login_look.dart';
import 'package:mizan_go_mobile/features/auth/login_screen/login_screen_repository.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';

class _FakeBiometrics implements BiometricUnlock {
  _FakeBiometrics(this.kind, {this.succeed = true});

  final BiometricKind? kind;
  bool succeed;
  int prompts = 0;

  @override
  Future<BiometricKind?> available() async => kind;

  @override
  Future<bool> authenticate() async {
    prompts++;
    return succeed;
  }
}

class _FakeScreen implements LoginScreenRepository {
  @override
  String get apiBaseUrl => 'http://api.test';

  @override
  Future<LoginScreenConfig> cached() async => LoginScreenConfig.empty;

  @override
  Future<LoginScreenConfig?> fetch() async => LoginScreenConfig.empty;
}

class _FakeCalendar implements HijriCalendar {
  _FakeCalendar([this.value]);

  final String? value;

  @override
  String get baseUrl => '';

  @override
  Future<String?> cached(DateTime day, int offset) async => null;

  @override
  Future<String?> fetch(DateTime day, int offset) async => value;
}

class _CountingSession extends AuthSession {
  _CountingSession() : super(biometrics: _FakeBiometrics(null));

  int locks = 0;

  @override
  Future<void> lock() async => locks++;
}

/// A server deployed with these ways in.
class _OptionsSession extends AuthSession {
  _OptionsSession(this.options) : super(biometrics: _FakeBiometrics(null));

  final LoginOptions options;
  final opened = <String>[];
  final signIns = <(String, String, String?, LoginForm)>[];

  @override
  Future<void> signIn(
    String username,
    String password, {
    String? code,
    LoginForm form = LoginForm.keycloak,
  }) async {
    signIns.add((username, password, code, form));
    throw const AuthException('stop');
  }

  @override
  Future<LoginOptions> loginOptions() async => options;

  @override
  Future<bool> signInWith(String idp) async {
    opened.add(idp);
    return false;
  }
}

const _bank = SignInProvider(alias: 'megasyariah', name: 'Mega Syariah');

LoginScreenConfig _config(Map<String, Object?> json) =>
    LoginScreenConfig.fromJson(json, baseUrl: 'http://api.test');

void main() {
  group('Hijri date', () {
    test('matches the design', () {
      expect(
        HijriDate.from(DateTime(2026, 11, 16)).toString(),
        '5 Jumadil Akhir 1448',
      );
    });

    test('the calendar API date wins over the own sum', () {
      final look = LoginScreenConfig.empty.lookAt(
        DateTime(2026, 11, 17, 7),
        hijri: '7 Jumadilakhir 1448',
      );
      expect(look.dateValue, '7 Jumadilakhir 1448');
      expect(
        LoginScreenConfig.empty.lookAt(DateTime(2026, 11, 17, 7)).dateValue,
        '6 Jumadil Akhir 1448',
      );
    });

    test('server offset moves the day', () {
      expect(
        HijriDate.from(DateTime(2027, 2, 9), offsetDays: -1).toString(),
        '1 Ramadan 1448',
      );
    });
  });

  group('LoginScreenConfig.lookAt', () {
    test('follows the time of day', () {
      LoginArt at(int hour) =>
          LoginScreenConfig.empty.lookAt(DateTime(2026, 11, 16, hour)).art;
      expect(at(4), LoginArt.morning);
      expect(at(10), LoginArt.morning);
      expect(at(11), LoginArt.noon);
      expect(at(15), LoginArt.dusk);
      expect(at(18), LoginArt.night);
      expect(at(3), LoginArt.night);
    });

    test('built-in looks show the built-in banners', () {
      final look = LoginScreenConfig.empty.lookAt(DateTime(2026, 11, 16, 7));
      expect(look.headline, 'Good\nmorning.');
      expect(look.message, 'New week. Make every sale count.');
      expect(look.dateLabel, 'HIJRI');
      expect(look.dateValue, '5 Jumadil Akhir 1448');
      expect(look.banners, hasLength(3));
      expect(look.banners.every((b) => b.isAsset), isTrue);
    });

    test('a live event wins over the time of day, with its own date row', () {
      final config = _config({
        'themes': [
          {
            'preset': 'nyepi',
            'starts_at': '2027-03-08T00:00:00+07:00',
            'ends_at': '2027-03-09T00:00:00+07:00',
          },
        ],
      });
      final during = config.lookAt(DateTime(2027, 3, 8, 7));
      expect(during.art, LoginArt.nyepi);
      expect(during.headline, 'Happy\nNyepi.');
      final indonesian = config.lookAt(
        DateTime(2027, 3, 8, 7),
        strings: lookupAppLocalizations(const Locale('id')),
      );
      expect(indonesian.headline, 'Selamat\nNyepi.');
      expect(during.dateLabel, 'SAKA');
      expect(during.dateValue, '1949');
      expect(config.lookAt(DateTime(2027, 3, 10, 7)).art, LoginArt.morning);
    });

    test('an admin template arrives as a plain color with its image', () {
      final config = _config({
        'data': {
          'themes': [
            {
              'preset': 'plain',
              'starts_at': '2026-11-10T00:00:00+07:00',
              'ends_at': '2026-11-11T00:00:00+07:00',
              'headline': 'Selamat Hari\nPahlawan.',
              'background': '#7A1F1F',
              'date_label': 'HARI PAHLAWAN',
              'date_value': 'Ke-81',
              'hero_image_url': '/storage/login/pahlawan.jpg',
            },
          ],
        },
      });
      final look = config.lookAt(DateTime(2026, 11, 10, 9));
      expect(look.art, LoginArt.plain);
      expect(look.headline, 'Selamat Hari\nPahlawan.');
      expect(look.heroImage, 'http://api.test/storage/login/pahlawan.jpg');
      expect(look.ink, const Color(0xFFFFFFFF));
      expect(look.dateValue, 'Ke-81');
      expect(config.lookAt(DateTime(2026, 11, 11, 9)).art, LoginArt.morning);
    });

    test('Imlek names the Chinese year', () {
      final look = LoginScreenConfig.empty.lookAt(
        DateTime(2027, 2, 6, 9),
        forceArt: LoginArt.imlek,
      );
      expect(look.dateValue, '2578 · Fire Goat');
      final indonesian = LoginScreenConfig.empty.lookAt(
        DateTime(2027, 2, 6, 9),
        forceArt: LoginArt.imlek,
        strings: lookupAppLocalizations(const Locale('id')),
      );
      expect(indonesian.dateValue, '2578 · Kambing Api');
    });

    test('the admin replaces text, colors, illustration and banners', () {
      final config = _config({
        'data': {
          'themes': [
            {
              'preset': 'morning',
              'headline': 'Selamat\npagi.',
              'message': 'Closing hari ini!',
              'background': '#0b1f44',
              'hero_image_url': '/storage/hero.png',
            },
          ],
          'banners': [
            {'image_url': '/storage/a.png', 'alt_text': 'A', 'priority': 1},
            {'image_url': 'https://cdn.test/b.png', 'priority': 5},
            {
              'image_url': '/storage/old.png',
              'ends_at': '2026-01-01T00:00:00+07:00',
            },
            {'image_url': 'javascript:alert(1)'},
          ],
        },
      });
      final look = config.lookAt(DateTime(2026, 11, 16, 7));
      expect(look.headline, 'Selamat\npagi.');
      expect(look.message, 'Closing hari ini!');
      expect(look.heroImage, 'http://api.test/storage/hero.png');
      // Dark background from the admin: white text
      expect(look.ink, const Color(0xFFFFFFFF));
      expect(look.banners.map((b) => b.image), [
        'https://cdn.test/b.png',
        'http://api.test/storage/a.png',
      ]);
    });
  });

  group('LoginPage', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
      PackageInfo.setMockInitialValues(
        appName: 'Mizan',
        packageName: 'com.mizan.go',
        version: '1.0.0',
        buildNumber: '1',
        buildSignature: '',
      );
    });

    Future<void> pump(
      WidgetTester tester,
      AuthSession session, {
      Size size = const Size(393, 852),
      double textScale = 1,
    }) async {
      tester.view.physicalSize = size * 3;
      tester.view.devicePixelRatio = 3;
      addTearDown(tester.view.reset);
      await tester.pumpWidget(
        MaterialApp(
          home: MediaQuery(
            data: MediaQueryData(
              size: size,
              textScaler: TextScaler.linear(textScale),
            ),
            child: ListenableBuilder(
              listenable: session,
              builder: (context, _) => LoginPage(
                session: session,
                screen: _FakeScreen(),
                calendar: _FakeCalendar('7 Jumadilakhir 1448'),
              ),
            ),
          ),
        ),
      );
      await tester.pump();
      await tester.pump();
    }

    for (final (name, size, scale) in [
      ('small phone', const Size(320, 568), 1.0),
      ('phone', const Size(393, 852), 1.0),
      ('large text', const Size(375, 667), 1.6),
      ('landscape', const Size(852, 393), 1.0),
      ('tablet', const Size(1024, 1366), 1.0),
    ]) {
      testWidgets('lays out without overflow on a $name', (tester) async {
        await pump(
          tester,
          AuthSession(biometrics: _FakeBiometrics(null)),
          size: size,
          textScale: scale,
        );
        expect(tester.takeException(), isNull);
        expect(find.text('Continue with Mega Syariah'), findsOneWidget);
        expect(find.text('Username'), findsNothing);
      });
    }

    testWidgets('the portal alone opens the bank page in the browser', (
      tester,
    ) async {
      final session = _OptionsSession(
        const LoginOptions(password: false, portal: _bank),
      );
      await pump(tester, session);
      expect(find.text('Continue with Mega Syariah'), findsNothing);
      await tester.ensureVisible(
        find.text('Sign in through the Mega Syariah portal'),
      );
      await tester.tap(find.text('Sign in through the Mega Syariah portal'));
      await tester.pump();
      expect(session.opened, ['megasyariah']);
    });

    testWidgets('with both, each button says which way it is', (tester) async {
      final session = _OptionsSession(
        const LoginOptions(password: true, portal: _bank),
      );
      await pump(tester, session);
      expect(tester.takeException(), isNull);
      expect(find.text('Sign in with username and password'), findsOneWidget);
      expect(
        find.text('Sign in through the Mega Syariah portal'),
        findsOneWidget,
      );
      await tester.ensureVisible(
        find.text('Sign in with username and password'),
      );
      await tester.tap(find.text('Sign in with username and password'));
      await tester.pumpAndSettle();
      expect(
        find.text('Sign in with your Mega Syariah account'),
        findsOneWidget,
      );
    });

    testWidgets(
      'through the bank the form asks the NIP and what its version needs',
      (tester) async {
        // v3: NIP and the authenticator code, no password
        final session = _OptionsSession(
          const LoginOptions(
            form: LoginForm(viaBank: true, password: false, code: true),
          ),
        );
        await pump(tester, session);
        await tester.ensureVisible(find.text('Continue with Mega Syariah'));
        await tester.tap(find.text('Continue with Mega Syariah'));
        await tester.pumpAndSettle();
        expect(find.text('NIP'), findsOneWidget);
        expect(find.text('Authenticator code'), findsOneWidget);
        expect(find.text('Password'), findsNothing);

        await tester.tap(find.text('Log in'));
        await tester.pump();
        expect(find.text('Enter your NIP.'), findsOneWidget);
        expect(
          find.text('Enter the code from your authenticator app.'),
          findsOneWidget,
        );

        await tester.enterText(find.byType(TextField).at(0), '22.0072.1.79');
        await tester.enterText(find.byType(TextField).at(1), '123456');
        await tester.tap(find.text('Log in'));
        await tester.pump();
        final (username, _, code, form) = session.signIns.single;
        expect(
          (username, code, form.viaBank),
          ('22.0072.1.79', '123456', true),
        );
      },
    );

    testWidgets(
      'with board accounts, one form takes a NIP or a Mizan username',
      (tester) async {
        // v3: the bank asks only the code, the board their password
        final session = _OptionsSession(
          const LoginOptions(
            form: LoginForm(
              viaBank: true,
              password: false,
              code: true,
              accounts: true,
            ),
          ),
        );
        await pump(tester, session);
        await tester.ensureVisible(find.text('Continue with Mega Syariah'));
        await tester.tap(find.text('Continue with Mega Syariah'));
        await tester.pumpAndSettle();
        expect(find.text('NIP or username'), findsOneWidget);
        expect(find.text('Password'), findsOneWidget);
        expect(find.text('Authenticator code'), findsOneWidget);
        expect(
          find.byKey(const ValueKey('login-account-switch')),
          findsNothing,
        );

        await tester.tap(find.text('Log in'));
        await tester.pump();
        expect(find.text('Enter your NIP or username.'), findsOneWidget);
        // Neither is asked here: the server knows which one the username needs
        expect(find.text('Enter your password.'), findsNothing);
        expect(
          find.text('Enter the code from your authenticator app.'),
          findsNothing,
        );

        await tester.enterText(find.byType(TextField).at(0), 'direktur.utama');
        await tester.enterText(find.byType(TextField).at(1), 'rahasia-123');
        await tester.tap(find.text('Log in'));
        await tester.pump();
        final (username, password, code, form) = session.signIns.single;
        expect(
          (username, password, code, form.viaBank),
          ('direktur.utama', 'rahasia-123', '', true),
        );
      },
    );

    testWidgets('without board accounts the bank form asks for the NIP', (
      tester,
    ) async {
      final session = _OptionsSession(
        const LoginOptions(form: LoginForm(viaBank: true)),
      );
      await pump(tester, session);
      await tester.ensureVisible(find.text('Continue with Mega Syariah'));
      await tester.tap(find.text('Continue with Mega Syariah'));
      await tester.pumpAndSettle();
      expect(find.text('NIP'), findsOneWidget);
      expect(find.text('NIP or username'), findsNothing);
    });

    test('the bank form follows the login version', () {
      final v1 = LoginForm.fromJson({
        'via': 'bank',
        'password': true,
        'code': false,
      });
      expect((v1.viaBank, v1.password, v1.code), (true, true, false));
      final v2 = LoginForm.fromJson({
        'via': 'bank',
        'password': true,
        'code': true,
      });
      expect((v2.password, v2.code), (true, true));
      final v3 = LoginForm.fromJson({
        'via': 'bank',
        'password': false,
        'code': true,
      });
      expect((v3.password, v3.code), (false, true));
      expect(v1.accounts, isFalse);
      final boardV3 = LoginForm.fromJson({
        'via': 'bank',
        'password': false,
        'code': true,
        'accounts': true,
      });
      expect(
        (boardV3.accounts, boardV3.showsPassword, boardV3.needsCode),
        (true, true, false),
      );
      expect((v3.showsPassword, v3.needsCode), (false, true));
      expect(LoginForm.fromJson({'via': 'keycloak'}).viaBank, isFalse);
      expect(LoginForm.fromJson(null).viaBank, isFalse);
      // Never neither: the password comes back
      expect(
        LoginForm.fromJson({'via': 'bank', 'password': false, 'code': false})
            .password,
        isTrue,
      );
      expect(
        LoginOptions.fromJson({
          'login': {
            'password': true,
            'form': {'via': 'bank', 'password': false, 'code': true},
          },
        }).form.code,
        isTrue,
      );
    });

    test('reads the deploy settings, and never leaves no way in', () {
      final both = LoginOptions.fromJson({
        'providers': [
          {'alias': 'megasyariah', 'name': 'Mega Syariah'},
        ],
        'login': {
          'password': true,
          'portal': {'alias': 'megasyariah', 'name': 'Mega Syariah'},
        },
      });
      expect((both.password, both.portal?.alias), (true, 'megasyariah'));
      final portalOnly = LoginOptions.fromJson({
        'login': {
          'password': false,
          'portal': {'alias': 'megasyariah', 'name': 'Mega Syariah'},
        },
      });
      expect(portalOnly.password, isFalse);
      // No settings, or both switched off: the form
      expect(LoginOptions.fromJson({'providers': []}).password, isTrue);
      final none = LoginOptions.fromJson({
        'login': {'password': false, 'portal': null},
      });
      expect((none.password, none.portal), (true, null));
    });

    testWidgets('the bank button opens the sheet that asks for both', (
      tester,
    ) async {
      await pump(tester, AuthSession(biometrics: _FakeBiometrics(null)));
      await tester.ensureVisible(find.text('Continue with Mega Syariah'));
      await tester.tap(find.text('Continue with Mega Syariah'));
      await tester.pumpAndSettle();
      expect(
        find.text('Sign in with your Mega Syariah account'),
        findsOneWidget,
      );
      await tester.tap(find.text('Log in'));
      await tester.pump();
      expect(find.text('Enter your username.'), findsOneWidget);
      expect(find.text('Enter your password.'), findsOneWidget);
    });

    testWidgets('a saved session opens with biometrics, or the password', (
      tester,
    ) async {
      SharedPreferences.setMockInitialValues({
        'auth.refresh_token': 'refresh',
        'auth.last_name': 'Sinta',
        'auth.biometric': true,
      });
      final biometrics = _FakeBiometrics(BiometricKind.face, succeed: false);
      final session = AuthSession(
        apiBaseUrl: 'http://api.test',
        biometrics: biometrics,
      );
      await session.restore();
      expect(session.status, AuthStatus.locked);

      await pump(tester, session);
      await tester.pumpAndSettle();
      // Nothing opens by itself: the person taps the button
      expect(biometrics.prompts, 0);
      expect(find.text('Welcome back, Sinta'), findsOneWidget);
      expect(find.text('Username'), findsNothing);
      await tester.ensureVisible(find.textContaining('Log in with'));
      await tester.tap(find.textContaining('Log in with'));
      await tester.pumpAndSettle();
      // Cancelling keeps the session locked
      expect(biometrics.prompts, 1);
      expect(session.status, AuthStatus.locked);

      await tester.ensureVisible(find.text('Use password instead'));
      await tester.tap(find.text('Use password instead'));
      await tester.pump();
      expect(find.text('Continue with Mega Syariah'), findsOneWidget);

      await tester.ensureVisible(find.textContaining('Use '));
      await tester.tap(find.textContaining('Use '));
      await tester.pump();
      expect(find.text('Continue with Mega Syariah'), findsNothing);
      expect(biometrics.prompts, 1);
    });

    test('biometrics are used only after the person agreed', () async {
      SharedPreferences.setMockInitialValues({'auth.refresh_token': 'r'});
      final notAsked = AuthSession(
        biometrics: _FakeBiometrics(BiometricKind.face),
      );
      await notAsked.restore();
      expect(notAsked.unlockWith, isNull);

      SharedPreferences.setMockInitialValues({
        'auth.refresh_token': 'r',
        'auth.biometric': false,
      });
      final declined = AuthSession(
        biometrics: _FakeBiometrics(BiometricKind.face),
      );
      await declined.restore();
      expect(declined.unlockWith, isNull);

      SharedPreferences.setMockInitialValues({
        'auth.refresh_token': 'r',
        'auth.biometric': true,
      });
      final agreed = AuthSession(
        biometrics: _FakeBiometrics(BiometricKind.face),
      );
      await agreed.restore();
      expect(agreed.unlockWith, BiometricKind.face);
      await agreed.signOut();
      final prefs = await SharedPreferences.getInstance();
      // The next person is asked again
      expect(prefs.containsKey('auth.biometric'), isFalse);
    });

    testWidgets('signing out removes the saved session', (tester) async {
      SharedPreferences.setMockInitialValues({
        'auth.refresh_token': 'refresh',
        'auth.last_name': 'Sinta',
      });
      final session = AuthSession(
        apiBaseUrl: 'http://api.test',
        biometrics: _FakeBiometrics(BiometricKind.fingerprint),
      );
      await session.restore();
      expect(session.status, AuthStatus.locked);
      await session.signOut();
      expect(session.status, AuthStatus.signedOut);
      final prefs = await SharedPreferences.getInstance();
      expect(prefs.getString('auth.refresh_token'), isNull);
      expect(prefs.getString('auth.last_name'), isNull);

      await session.restore();
      expect(session.status, AuthStatus.signedOut);
    });
  });

  group('Locking', () {
    setUp(() {
      SharedPreferences.setMockInitialValues({});
      PackageInfo.setMockInitialValues(
        appName: 'Mizan',
        packageName: 'com.mizan.go',
        version: '1.0.0',
        buildNumber: '1',
        buildSignature: '',
      );
    });

    test('a closed app opens locked, even without biometrics', () async {
      SharedPreferences.setMockInitialValues({'auth.refresh_token': 'r'});
      final session = AuthSession(biometrics: _FakeBiometrics(null));
      await session.restore();
      expect(session.status, AuthStatus.locked);
      expect(session.unlockWith, isNull);
      // Nothing to unlock with: the password is the way in
      expect(await session.unlock(), isFalse);
    });

    testWidgets(
      'without biometrics the locked screen shows the password form',
      (tester) async {
        SharedPreferences.setMockInitialValues({'auth.refresh_token': 'r'});
        final session = AuthSession(biometrics: _FakeBiometrics(null));
        await session.restore();
        await tester.pumpWidget(
          MaterialApp(
            home: LoginPage(
              session: session,
              screen: _FakeScreen(),
              calendar: _FakeCalendar(),
            ),
          ),
        );
        await tester.pump();
        expect(find.text('Continue with Mega Syariah'), findsOneWidget);
        expect(find.textContaining('Log in with'), findsNothing);
      },
    );

    test('lock only applies to a signed-in session', () async {
      final session = AuthSession(
        biometrics: _FakeBiometrics(BiometricKind.face),
      );
      await session.lock();
      expect(session.status, AuthStatus.restoring);
    });

    test(
      'a minute or more in the background locks, a system sheet does not',
      () {
        final session = _CountingSession();
        final now = BackgroundLock(session, after: Duration.zero);
        now.didChangeAppLifecycleState(AppLifecycleState.inactive);
        now.didChangeAppLifecycleState(AppLifecycleState.resumed);
        expect(session.locks, 0);

        now.didChangeAppLifecycleState(AppLifecycleState.inactive);
        now.didChangeAppLifecycleState(AppLifecycleState.hidden);
        now.didChangeAppLifecycleState(AppLifecycleState.paused);
        now.didChangeAppLifecycleState(AppLifecycleState.resumed);
        expect(session.locks, 1);

        final later = BackgroundLock(session);
        later.didChangeAppLifecycleState(AppLifecycleState.paused);
        later.didChangeAppLifecycleState(AppLifecycleState.resumed);
        expect(session.locks, 1);
      },
    );
  });
}
