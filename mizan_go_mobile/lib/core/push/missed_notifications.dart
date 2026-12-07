import 'dart:io' show Platform;

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:workmanager/workmanager.dart';

import '../auth/auth_session.dart';
import '../l10n/l10n.dart';
import 'local_notifications.dart';

/// One missed notification as the phone shows it.
@immutable
class MissedItem {
  const MissedItem({
    required this.title,
    required this.body,
    required this.payload,
    required this.at,
  });

  final String title;
  final String body;

  /// What a tap opens, see [PushTarget.fromPayload].
  final String payload;
  final DateTime at;
}

/// Rings for what a push would have brought, on phones that get no pushes:
/// iPhones, until Apple push is set up. Asks the server what came since the
/// last ask and is still unread (inbox notifications: reports, maintenance,
/// dashboard updates, sign-ups, the admins' messages; and chat messages),
/// and shows each as the phone's own notification. Late, but none is lost.
///
/// Runs when the app opens or comes back, and in the background whenever
/// iOS allows (Background App Refresh). Stops by itself once this phone has
/// a push token, so nothing rings twice.
class MissedNotifications {
  MissedNotifications({
    required this.fetch,
    LocalNotifications? notifications,
    bool? enabled,
  }) : _notifications = notifications ?? LocalNotifications.instance,
       _enabled = enabled ?? (!kIsWeb && Platform.isIOS);

  /// `GET /api/notifications/missed` with the cursor.
  final Future<Object?> Function(Map<String, String> query) fetch;
  final LocalNotifications _notifications;
  final bool _enabled;

  /// The background task; also in `Info.plist` and `AppDelegate.swift`.
  static const task = 'com.mizan.go.missed';

  static const firstId = 3000;
  static const lastId = 3999;

  /// Past this many at once, the rest ring as one "N more".
  static const maxShown = 5;

  static const _inboxKey = 'missed.inbox';
  static const _chatKey = 'missed.chat';
  static const _nextIdKey = 'missed.next_id';
  static const _pushKey = 'push.ready';

  /// Whether this phone has a push token on the server; set by PushService.
  static Future<void> setPushReady(bool ready) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_pushKey, ready);
  }

  /// True once the server can push to this phone: on an iPhone, after Apple
  /// push (APNs) is set up for the app. Then nothing needs booking here.
  static Future<bool> isPushReady() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_pushKey) ?? false;
  }

  /// Forgets the cursor (on sign-out), so the next person starts fresh.
  static Future<void> reset() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_inboxKey);
    await prefs.remove(_chatKey);
  }

  /// Reads the server's answer into what to show, oldest first.
  static List<MissedItem> parse(Object? json) {
    if (json is! Map) return const [];
    DateTime at(Map item) =>
        DateTime.tryParse('${item['created_at']}') ?? DateTime.now();
    final items = <MissedItem>[
      for (final n in (json['inbox'] as List? ?? const []).whereType<Map>())
        MissedItem(
          title: '${n['title'] ?? ''}',
          body: '${n['body'] ?? ''}',
          payload: [
            'n',
            '${n['target'] ?? 'home'}',
            if (n['target_id'] != null) '${n['target_id']}',
          ].join('|'),
          at: at(n),
        ),
      for (final m in (json['chat'] as List? ?? const []).whereType<Map>())
        MissedItem(
          title: '${m['title'] ?? ''}',
          body: '${m['body'] ?? ''}',
          payload: 'c|${m['conversation_id']}',
          at: at(m),
        ),
    ];
    items.sort((a, b) => a.at.compareTo(b.at));
    return items;
  }

  /// Asks the server and rings for what it missed. Returns how many.
  Future<int> check() async {
    if (!_enabled) return 0;
    final prefs = await SharedPreferences.getInstance();
    // The app and the background task each have their own copy
    await prefs.reload();
    if (prefs.getBool(_pushKey) == true) return 0;

    final inbox = prefs.getInt(_inboxKey);
    final chat = prefs.getInt(_chatKey);
    final Object? json;
    try {
      json = await fetch({
        if (inbox != null) 'inbox_after': '$inbox',
        if (chat != null) 'chat_after': '$chat',
      });
    } catch (error) {
      debugPrint('Missed notifications not checked: $error');
      return 0;
    }
    final cursor = json is Map ? json['cursor'] : null;
    if (cursor is! Map) return 0;
    // Moved on first, so a second check running now doesn't ring again
    await prefs.setInt(_inboxKey, (cursor['inbox'] as num? ?? 0).toInt());
    await prefs.setInt(_chatKey, (cursor['chat'] as num? ?? 0).toInt());

    final items = parse(json);
    if (items.isEmpty || !await _notifications.init()) return 0;

    var next = prefs.getInt(_nextIdKey) ?? firstId;
    Future<void> ring(String title, String body, String payload) async {
      await _notifications.show(
        id: next,
        title: title,
        body: body,
        payload: payload,
      );
      next = next >= lastId ? firstId : next + 1;
    }

    final shown = items.length > maxShown
        ? items.sublist(items.length - (maxShown - 1))
        : items;
    if (shown.length < items.length) {
      await ring(
        'MIZAN',
        l10nNow.missedMore(items.length - shown.length),
        'n|home',
      );
    }
    for (final item in shown) {
      await ring(item.title, item.body, item.payload);
    }
    await prefs.setInt(_nextIdKey, next);
    return items.length;
  }

  /// Asks iOS to run [check] in the background from time to time. iOS
  /// decides when: often for apps used often, seldom otherwise.
  static Future<void> scheduleInBackground() async {
    if (kIsWeb || !Platform.isIOS) return;
    try {
      await Workmanager().initialize(missedNotificationsInBackground);
      await Workmanager().registerPeriodicTask(
        task,
        task,
        frequency: const Duration(minutes: 15),
        initialDelay: const Duration(minutes: 15),
      );
    } catch (error) {
      debugPrint('Background check not scheduled: $error');
    }
  }
}

/// What iOS runs in the background: the saved session, then [MissedNotifications.check].
@pragma('vm:entry-point')
void missedNotificationsInBackground() {
  Workmanager().executeTask((task, _) async {
    WidgetsFlutterBinding.ensureInitialized();
    try {
      await AppLocale.instance.load();
      final session = AuthSession();
      if (!await session.resumeQuietly()) return true;
      await MissedNotifications(
        fetch: (query) =>
            session.getJson('/api/notifications/missed', query: query),
      ).check();
    } catch (error) {
      debugPrint('Background check failed: $error');
    }
    return true;
  });
}
