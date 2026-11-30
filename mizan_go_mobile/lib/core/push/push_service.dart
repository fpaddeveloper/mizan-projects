import 'dart:async';
import 'dart:io' show Platform;

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../auth/auth_session.dart';
import 'missed_notifications.dart';

/// Where a notification leads in the app.
class PushTarget {
  const PushTarget({required this.tab, this.dashboardId, this.conversationId});

  /// `home`, `dashboard`, `race`, `chat` or `maintenance`.
  final String tab;
  final int? dashboardId;
  final String? conversationId;

  /// Reads the `data` the server puts in every push.
  factory PushTarget.fromData(Map<String, Object?> data) {
    final conversation = data['conversation_id'] as String?;
    if (conversation != null) {
      return PushTarget(tab: 'chat', conversationId: conversation);
    }
    final tab = data['target'] as String? ?? 'home';
    final id = int.tryParse('${data['target_id'] ?? ''}');
    return PushTarget(tab: tab, dashboardId: tab == 'dashboard' ? id : null);
  }

  /// Reads the payload of a notification booked on the phone: a daily
  /// reminder's tab (`dashboard`), a missed notification (`n|dashboard|12`)
  /// or a missed chat message (`c|<conversation id>`).
  factory PushTarget.fromPayload(String payload) {
    final parts = payload.split('|');
    return switch (parts) {
      ['c', final conversation, ...] => PushTarget.fromData({
        'conversation_id': conversation,
      }),
      ['n', final tab, ...] => PushTarget.fromData({
        'target': tab,
        'target_id': parts.length > 2 ? parts[2] : null,
      }),
      _ => PushTarget(tab: payload),
    };
  }
}

/// A notification that arrived while the app was open.
class PushArrival {
  const PushArrival({
    required this.title,
    required this.body,
    required this.target,
    required this.isChat,
  });

  final String title;
  final String body;
  final PushTarget target;

  /// Chat already shows its own banner from the live connection.
  final bool isChat;
}

/// Firebase Cloud Messaging for the signed-in user: asks permission, keeps
/// this phone's token on the server, and reports notifications that arrive
/// or get tapped.
///
/// Does nothing when Firebase isn't configured for this build (no
/// `google-services.json` / `GoogleService-Info.plist`).
class PushService {
  PushService(this.session);

  final AuthSession session;

  final _opened = StreamController<PushTarget>.broadcast();
  final _arrived = StreamController<PushArrival>.broadcast();
  final _subscriptions = <StreamSubscription<Object?>>[];
  String? _token;
  bool _started = false;

  /// Notifications the user tapped, including the one that launched the app.
  Stream<PushTarget> get opened => _opened.stream;

  /// Notifications received while the app is in the foreground.
  Stream<PushArrival> get arrived => _arrived.stream;

  Future<void> start() async {
    if (_started) return;
    _started = true;
    session.addSignOutHook(_unregister);
    try {
      if (Firebase.apps.isEmpty) await Firebase.initializeApp();
    } catch (error) {
      debugPrint('Push is off, Firebase is not set up: $error');
      return;
    }

    final messaging = FirebaseMessaging.instance;
    _subscriptions
      ..add(FirebaseMessaging.onMessage.listen(_onForeground))
      ..add(
        FirebaseMessaging.onMessageOpenedApp.listen(
          (m) => _opened.add(PushTarget.fromData(m.data)),
        ),
      );

    try {
      final launch = await messaging.getInitialMessage();
      if (launch != null) _opened.add(PushTarget.fromData(launch.data));

      final settings = await messaging.requestPermission();
      if (settings.authorizationStatus == AuthorizationStatus.denied) {
        debugPrint('Push permission denied');
        return;
      }
      // The app shows its own banner while open
      await messaging.setForegroundNotificationPresentationOptions(
        alert: false,
        badge: true,
        sound: false,
      );
      // register()/onRegistered give an installation ID instead, which the
      // server's FCM v1 sender doesn't use; keep the classic token for now
      // ignore: deprecated_member_use
      _subscriptions.add(messaging.onTokenRefresh.listen(_register));
      final token = await _fetchToken(messaging);
      if (token != null) await _register(token);
    } catch (error) {
      debugPrint('Push setup failed: $error');
    }
  }

  Future<void> dispose() async {
    session.removeSignOutHook(_unregister);
    for (final s in _subscriptions) {
      await s.cancel();
    }
    await _opened.close();
    await _arrived.close();
  }

  // iOS hands out an FCM token only after APNs has given one
  Future<String?> _fetchToken(FirebaseMessaging messaging) async {
    if (Platform.isIOS) {
      for (var i = 0; i < 10; i++) {
        if (await messaging.getAPNSToken() != null) break;
        await Future<void>.delayed(const Duration(seconds: 1));
      }
      if (await messaging.getAPNSToken() == null) {
        debugPrint('No APNs token (simulator, or push not enabled)');
        return null;
      }
    }
    // ignore: deprecated_member_use
    return messaging.getToken();
  }

  Future<void> _register(String token) async {
    _token = token;
    try {
      await session.postJson('/api/devices', {
        'token': token,
        'platform': Platform.isIOS ? 'ios' : 'android',
      });
      // Pushes reach this phone now; the missed-notification check stops
      await MissedNotifications.setPushReady(true);
    } catch (error) {
      debugPrint('Push token not saved: $error');
    }
  }

  Future<void> _unregister() async {
    final token = _token;
    if (token == null) return;
    _token = null;
    await MissedNotifications.setPushReady(false);
    await session.deleteJson('/api/devices', {'token': token});
  }

  void _onForeground(RemoteMessage message) {
    final n = message.notification;
    _arrived.add(
      PushArrival(
        title: n?.title ?? '',
        body: n?.body ?? '',
        target: PushTarget.fromData(message.data),
        isChat: message.data.containsKey('conversation_id'),
      ),
    );
  }
}
