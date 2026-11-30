import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

import 'core/app_gate/app_gate.dart';
import 'core/auth/auth_session.dart';
import 'core/auth/background_lock.dart';
import 'core/l10n/l10n.dart';
import 'core/realtime/app_realtime.dart';
import 'core/theme/app_scroll_behavior.dart';
import 'core/theme/app_theme.dart';
import 'features/app_lock/app_lock_page.dart';
import 'features/auth/login_page.dart';
import 'features/auth/signup_page.dart';
import 'features/dashboard/data/dashboard_repository.dart';
import 'features/race/data/api_race_repository.dart';
import 'features/race/data/race_repository.dart';
import 'features/shell/home_shell.dart';

class MizanApp extends StatefulWidget {
  /// [raceRepository] overrides the server data, e.g. with
  /// `DummyRaceRepository` for previews.
  const MizanApp({super.key, this.raceRepository, this.prayerRepository});

  final RaceRepository? raceRepository;
  final PrayerRepository? prayerRepository;

  @override
  State<MizanApp> createState() => _MizanAppState();
}

class _MizanAppState extends State<MizanApp> {
  final _session = AuthSession();
  late final _backgroundLock = BackgroundLock(_session);
  late final _gate = AppGate(accessToken: () => _session.accessToken);
  late final _realtime = AppRealtime(
    session: _session,
    onGateChanged: _gate.check,
  );
  final _navigator = GlobalKey<NavigatorState>();
  bool _wasLocked = false;
  late final _prayers = widget.prayerRepository ?? PrayerRepository();
  late final _race = widget.raceRepository ?? ApiRaceRepository(_session);
  late final _dashboards = DashboardRepository(_session);

  @override
  void initState() {
    super.initState();
    _gate.addListener(_onGateChanged);
    _backgroundLock.start();
    _session.addListener(_onSessionChanged);
    _realtime.start();
    // The session is restored only once the app may be used, so a locked app
    // never signs anyone out
    _gate.start().then((_) {
      if (!_gate.status.locked) _session.restore();
      _offerUpdate();
    });
  }

  /// Locked or signed out: close every screen and sheet opened on top, so
  /// nothing of the session stays visible behind the login screen.
  void _onSessionChanged() {
    if (_session.status == AuthStatus.signedIn) {
      _offerBiometric();
      return;
    }
    _navigator.currentState?.popUntil((route) => route.isFirst);
  }

  bool _offering = false;

  /// After a password sign-in on a phone with Face ID / fingerprint, asks
  /// once whether to use it from now on. The answer is kept until sign-out.
  Future<void> _offerBiometric() async {
    if (_offering) return;
    _offering = true;
    try {
      final kind = await _session.biometricToOffer();
      if (kind == null) return;
      await WidgetsBinding.instance.endOfFrame;
      final context = _navigator.currentContext;
      if (context == null || !context.mounted) return;
      final use = await showDialog<bool>(
        context: context,
        barrierDismissible: false,
        builder: (context) => AlertDialog(
          title: Text(
            context.l10n.biometricOfferTitle(kind.label),
            style: AppText.title,
          ),
          content: Text(
            context.l10n.biometricOfferBody(kind.label),
            style: AppText.body,
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: Text(context.l10n.commonNotNow),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: Text(context.l10n.biometricUse(kind.label)),
            ),
          ],
        ),
      );
      await _session.chooseBiometric(use ?? false);
    } finally {
      _offering = false;
    }
  }

  void _onGateChanged() {
    final locked = _gate.status.locked;
    if (_wasLocked && !locked && _session.status == AuthStatus.restoring) {
      _session.restore();
    }
    _wasLocked = locked;
  }

  Future<void> _offerUpdate() async {
    if (!await _gate.shouldOfferUpdate()) return;
    final context = _navigator.currentContext;
    if (context != null && context.mounted && !_gate.status.locked) {
      await showUpdateOffer(context, _gate);
    }
  }

  @override
  void dispose() {
    _backgroundLock.dispose();
    _realtime.dispose();
    _session.removeListener(_onSessionChanged);
    _gate.removeListener(_onGateChanged);
    _gate.dispose();
    _session.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: AppLocale.instance,
      builder: (context, _) => _app(AppLocale.instance.current),
    );
  }

  Widget _app(Locale locale) {
    return MaterialApp(
      navigatorKey: _navigator,
      title: 'MIZAN',
      locale: locale,
      supportedLocales: AppLocale.supported,
      localizationsDelegates: [
        AppTextsDelegate(AppLocale.instance.revision),
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      scrollBehavior: const AppScrollBehavior(),
      // Pushed screens (chat, dashboards) are covered too while the app is locked
      // Dark clock and battery on the light screens by default. Screens with a
      // dark top (login at night, app lock, intros) set their own, and app bars
      // pick theirs from their color; without this, iOS keeps the white icons
      // of the last dark screen on light ones.
      builder: (context, child) => AnnotatedRegion<SystemUiOverlayStyle>(
        value: SystemUiOverlayStyle.dark.copyWith(
          statusBarColor: Colors.transparent,
        ),
        child: ListenableBuilder(
          listenable: _gate,
          builder: (context, _) => Stack(
            children: [
              ?child,
              if (_gate.status.locked)
                Positioned.fill(child: AppLockPage(gate: _gate)),
            ],
          ),
        ),
      ),
      home: ListenableBuilder(
        listenable: Listenable.merge([_session, _gate]),
        builder: (context, _) => switch (_session.status) {
          _ when !_gate.ready => const Scaffold(
            body: Center(child: CircularProgressIndicator()),
          ),
          AuthStatus.restoring => const Scaffold(
            body: Center(child: CircularProgressIndicator()),
          ),
          // Same page for both, so its state survives the switch to the password
          AuthStatus.signedOut ||
          AuthStatus.locked => LoginPage(session: _session),
          // Signed up with Google and not approved yet: only the sign-up
          AuthStatus.signedIn when _session.profile?.isLocked == true =>
            SignupPage(session: _session),
          AuthStatus.signedIn => HomeShell(
            session: _session,
            realtime: _realtime,
            raceRepository: _race,
            prayerRepository: _prayers,
            dashboardRepository: _dashboards,
          ),
        },
      ),
    );
  }
}
