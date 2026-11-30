import 'dart:async';
import 'dart:io' show Platform;

import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:mizan_prayer/mizan_prayer.dart' show AdzanNotifier;
import 'package:timezone/timezone.dart' as tz;

import '../l10n/l10n.dart';

/// Notification channels and sounds that live on the phone itself.
///
/// Android picks a notification's sound from its channel, and a channel's
/// sound can't change once created, so the channels the server pushes to
/// (`general`, `chat`) are made here with the Mizan chime before any push
/// arrives. Adzan gets its own channel so people can mute it separately.
///
/// Sound files: `android/app/src/main/res/raw/{mizan,adzan}.mp3` and
/// `ios/Runner/{mizan,adzan}.caf` (iOS caps notification sounds at 30 s, so
/// its adzan is the opening of the full recording). Sources are in
/// `assets/sound/`.
class LocalNotifications implements AdzanNotifier {
  LocalNotifications._();

  static final instance = LocalNotifications._();

  static const adzanChannel = 'adzan';

  final _plugin = FlutterLocalNotificationsPlugin();
  final _tapped = StreamController<String>.broadcast();
  Future<bool>? _ready;

  /// The payload of a local notification the user tapped while the app was
  /// running (daily reminders carry where they open).
  Stream<String> get tapped => _tapped.stream;

  /// Sets up the plugin and channels. Safe to call more than once; resolves
  /// to `false` where notifications aren't available (tests, desktop).
  @override
  Future<bool> init() => _ready ??= _init();

  Future<bool> _init() async {
    if (kIsWeb || !(Platform.isAndroid || Platform.isIOS)) return false;
    try {
      await _plugin.initialize(
        settings: const InitializationSettings(
          android: AndroidInitializationSettings('@mipmap/ic_launcher'),
          // Permission is asked when it's needed, not on launch
          iOS: DarwinInitializationSettings(
            requestAlertPermission: false,
            requestBadgePermission: false,
            requestSoundPermission: false,
          ),
        ),
        onDidReceiveNotificationResponse: (response) {
          final payload = response.payload;
          if (payload != null) _tapped.add(payload);
        },
      );
      final android = _plugin
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >();
      if (android != null) {
        for (final channel in _channels) {
          await android.createNotificationChannel(channel);
        }
      }
      return true;
    } catch (error) {
      debugPrint('Local notifications are off: $error');
      return false;
    }
  }

  static const _mizan = RawResourceAndroidNotificationSound('mizan');

  static List<AndroidNotificationChannel> get _channels => [
    AndroidNotificationChannel(
      'general',
      'Info MIZAN',
      description: l10nNow.channelGeneral,
      importance: Importance.high,
      sound: _mizan,
    ),
    AndroidNotificationChannel(
      'chat',
      'Chat',
      description: l10nNow.channelChat,
      importance: Importance.high,
      sound: _mizan,
    ),
    AndroidNotificationChannel(
      adzanChannel,
      'Adzan',
      description: l10nNow.channelAdzan,
      importance: Importance.max,
      sound: RawResourceAndroidNotificationSound('adzan'),
    ),
  ];

  /// Asks for permission to notify (Android 13+, iOS) and, on Android, to
  /// ring at the exact minute. Returns whether exact alarms are allowed.
  @override
  Future<bool> requestPermissions() async {
    if (!await init()) return false;
    final android = _plugin
        .resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin
        >();
    if (android != null) {
      await android.requestNotificationsPermission();
      if (await android.canScheduleExactNotifications() ?? false) return true;
      return await android.requestExactAlarmsPermission() ?? false;
    }
    await _plugin
        .resolvePlatformSpecificImplementation<
          IOSFlutterLocalNotificationsPlugin
        >()
        ?.requestPermissions(alert: true, badge: true, sound: true);
    return true;
  }

  /// Whether Android lets the app ring at the exact minute (always on iOS).
  @override
  Future<bool> canRingExactly() async {
    if (!await init()) return false;
    final android = _plugin
        .resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin
        >();
    if (android == null) return true;
    return await android.canScheduleExactNotifications() ?? false;
  }

  /// Plays the adzan with a notification at [at].
  @override
  Future<void> scheduleAdzan({
    required int id,
    required DateTime at,
    required String title,
    required String body,
    required bool exact,
  }) async {
    if (!await init()) return;
    await _plugin.zonedSchedule(
      id: id,
      scheduledDate: tz.TZDateTime.from(at, tz.UTC),
      title: title,
      body: body,
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails(
          adzanChannel,
          'Adzan',
          importance: Importance.max,
          priority: Priority.max,
          category: AndroidNotificationCategory.reminder,
          sound: RawResourceAndroidNotificationSound('adzan'),
        ),
        iOS: DarwinNotificationDetails(sound: 'adzan.caf'),
      ),
      androidScheduleMode: exact
          ? AndroidScheduleMode.exactAllowWhileIdle
          : AndroidScheduleMode.inexactAllowWhileIdle,
    );
  }

  /// The payload of the local notification that launched the app, if any.
  Future<String?> launchPayload() async {
    if (!await init()) return null;
    final details = await _plugin.getNotificationAppLaunchDetails();
    if (details?.didNotificationLaunchApp != true) return null;
    return details?.notificationResponse?.payload;
  }

  /// A notification now with the Mizan chime, e.g. one a push would have
  /// brought; [payload] is where it opens when tapped.
  Future<void> show({
    required int id,
    required String title,
    required String body,
    required String payload,
  }) async {
    if (!await init()) return;
    await _plugin.show(
      id: id,
      title: title,
      body: body,
      payload: payload,
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails(
          'general',
          'Info MIZAN',
          importance: Importance.high,
          priority: Priority.high,
          sound: _mizan,
        ),
        iOS: DarwinNotificationDetails(sound: 'mizan.caf'),
      ),
    );
  }

  /// A daily reminder at [at] with the Mizan chime; [payload] is where it
  /// opens when tapped.
  Future<void> scheduleReminder({
    required int id,
    required DateTime at,
    required String title,
    required String body,
    required String payload,
  }) async {
    if (!await init()) return;
    await _plugin.zonedSchedule(
      id: id,
      scheduledDate: tz.TZDateTime.from(at, tz.UTC),
      title: title,
      body: body,
      payload: payload,
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails(
          'general',
          'Info MIZAN',
          importance: Importance.high,
          priority: Priority.high,
          sound: _mizan,
        ),
        iOS: DarwinNotificationDetails(sound: 'mizan.caf'),
      ),
      androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
    );
  }

  /// Cancels every scheduled notification whose id passes [test].
  @override
  Future<void> cancelWhere(bool Function(int id) test) async {
    if (!await init()) return;
    for (final pending in await _plugin.pendingNotificationRequests()) {
      if (test(pending.id)) await _plugin.cancel(id: pending.id);
    }
  }
}
