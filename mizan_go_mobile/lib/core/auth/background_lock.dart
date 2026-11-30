import 'package:flutter/widgets.dart';

import 'auth_session.dart';

/// Locks the session when the app comes back after [after] or more in the
/// background, so the login screen asks for Face ID / fingerprint again. A
/// closed app locks anyway, because [AuthSession.restore] starts locked.
///
/// Only a real trip to the background counts (`hidden` / `paused`), not the
/// short `inactive` of a system sheet such as the Face ID prompt itself.
class BackgroundLock with WidgetsBindingObserver {
  BackgroundLock(this.session, {this.after = const Duration(minutes: 1)});

  final AuthSession session;
  final Duration after;

  final _away = Stopwatch();

  void start() => WidgetsBinding.instance.addObserver(this);

  void dispose() => WidgetsBinding.instance.removeObserver(this);

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    switch (state) {
      case AppLifecycleState.hidden || AppLifecycleState.paused:
        if (!_away.isRunning) {
          _away
            ..reset()
            ..start();
        }
      case AppLifecycleState.resumed:
        if (_away.isRunning && _away.elapsed >= after) session.lock();
        _away
          ..stop()
          ..reset();
      case AppLifecycleState.inactive || AppLifecycleState.detached:
        break;
    }
  }
}
