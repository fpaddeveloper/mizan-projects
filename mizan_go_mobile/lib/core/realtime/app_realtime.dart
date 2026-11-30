import 'dart:async';

import 'package:flutter/foundation.dart';

import '../auth/auth_session.dart';
import 'live_updates.dart';
import 'realtime_socket.dart';

/// The signed-in person's live connection to the server: opens the socket
/// on sign-in, closes it on sign-out or lock, and loads again whatever the
/// server says changed, e.g. a photo changed on their other phone.
class AppRealtime {
  AppRealtime({required this.session, required this.onGateChanged})
    : socket = RealtimeSocket(
        apiBaseUrl: session.apiBaseUrl,
        authorize: (socketId, channelName) async {
          final json = await session.postJson('/api/broadcasting/auth', {
            'socket_id': socketId,
            'channel_name': channelName,
          });
          return (json! as Map).cast<String, Object?>();
        },
      );

  final AuthSession session;

  /// The app lock, maintenance or required versions changed.
  final VoidCallback onGateChanged;

  /// Shared with the features that listen themselves (chat).
  final RealtimeSocket socket;

  final _changes = StreamController<Set<LivePart>>.broadcast();
  LiveUpdates? _live;
  int? _userId;

  /// Every change the server announced, after profile and gate were handled
  /// here; features loaded below the app (dashboards, maintenance) follow it.
  Stream<Set<LivePart>> get changes => _changes.stream;

  void start() {
    session.addListener(_follow);
    _follow();
  }

  void _follow() {
    final profile = session.profile;
    final key = profile?.realtimeKey;
    if (session.status != AuthStatus.signedIn ||
        profile == null ||
        key == null) {
      if (_userId != null) unawaited(_stop());
      return;
    }
    if (_userId == profile.id) return;
    if (_userId != null) unawaited(_stop());
    _userId = profile.id;
    socket.start(key);
    _live = LiveUpdates.onSocket(
      socket: socket,
      userId: profile.id,
      onChanged: _reload,
    );
  }

  void _reload(Set<LivePart> parts) {
    if (parts.contains(LivePart.profile)) {
      session.reloadProfile().catchError((Object error) {
        debugPrint('Profile not reloaded: $error');
      });
    }
    if (parts.contains(LivePart.gate)) onGateChanged();
    _changes.add(parts);
  }

  Future<void> _stop() async {
    final live = _live;
    _live = null;
    _userId = null;
    final stopping = socket.stop();
    await live?.dispose();
    await stopping;
  }

  Future<void> dispose() async {
    session.removeListener(_follow);
    await _stop();
    await socket.dispose();
    await _changes.close();
  }
}
