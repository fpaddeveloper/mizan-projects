import 'dart:async';
import 'dart:convert';

import 'package:dart_pusher_channels/dart_pusher_channels.dart';
import 'package:flutter/widgets.dart';

/// Signs the app into private and presence channels (POST
/// /api/broadcasting/auth); returns the server's JSON.
typedef ChannelAuthorizer = Future<Map<String, Object?>> Function(
  String socketId,
  String channelName,
);

/// The app's one WebSocket to Laravel Reverb, shared by every feature that
/// listens (chat, live updates). Joined channels are joined again after a
/// drop; [reconnected] says when, because events sent meanwhile are gone.
///
/// Closes 30 seconds after the app goes to the background to save battery
/// (push notifications take over) and opens again when it comes back.
class RealtimeSocket {
  RealtimeSocket({
    required this.apiBaseUrl,
    required this.authorize,
    this.backgroundGrace = const Duration(seconds: 30),
  });

  /// Never started, for previews and tests: features using it work without
  /// live events.
  RealtimeSocket.offline() : this(apiBaseUrl: '', authorize: _noAuth);

  static Future<Map<String, Object?>> _noAuth(String _, String _) async =>
      const {};

  final String apiBaseUrl;
  final ChannelAuthorizer authorize;
  final Duration backgroundGrace;

  /// Whether the socket is up; the UI can show "menyambungkan…".
  final connected = ValueNotifier<bool>(false);

  /// Whether [start] ran; channels can be joined from then on.
  final started = ValueNotifier<bool>(false);

  final _reconnected = StreamController<void>.broadcast();
  final _channels = <Channel>{};
  final _subscriptions = <StreamSubscription<Object?>>[];

  PusherChannelsClient? _client;
  AppLifecycleListener? _lifecycle;
  Timer? _pauseTimer;
  bool _paused = false;
  bool _everConnected = false;

  /// Connected again after a drop or a pause in the background.
  Stream<void> get reconnected => _reconnected.stream;

  /// Opens the socket with Reverb's public [appKey]. Does nothing when it is
  /// open already.
  void start(String appKey) {
    if (_client != null) return;
    final base = Uri.parse(apiBaseUrl);
    final client = PusherChannelsClient.websocket(
      options: PusherChannelsOptions.fromHost(
        scheme: base.scheme == 'https' ? 'wss' : 'ws',
        host: base.host,
        port: base.hasPort ? base.port : null,
        key: appKey,
        shouldSupplyMetadataQueries: true,
        metadata: const PusherChannelsOptionsMetadata.byDefault(),
      ),
      minimumReconnectDelayDuration: const Duration(seconds: 2),
      connectionErrorHandler: (error, trace, refresh) {
        debugPrint('Socket error: $error');
        connected.value = false;
        // Waits a bit longer each time inside the library, starting at 2s
        refresh();
      },
    );
    _client = client;
    _subscriptions
      ..add(
        client.lifecycleStream.listen((state) {
          connected.value =
              state == PusherChannelsClientLifeCycleState.establishedConnection;
        }),
      )
      ..add(
        client.onConnectionEstablished.listen((_) {
          for (final channel in _channels) {
            channel.subscribeIfNotUnsubscribed();
          }
          if (_everConnected) _reconnected.add(null);
          _everConnected = true;
        }),
      );
    _lifecycle = AppLifecycleListener(onHide: _pauseSoon, onShow: _resume);
    started.value = true;
    unawaited(client.connect());
  }

  /// Joins private channel [name] (with the `private-` prefix). Null before
  /// [start].
  PrivateChannel? privateChannel(String name) {
    final client = _client;
    if (client == null) return null;
    return _join(
      client.privateChannel(name, authorizationDelegate: _PrivateAuth(this)),
    );
  }

  /// Joins presence channel [name] (with the `presence-` prefix). Null
  /// before [start].
  PresenceChannel? presenceChannel(String name) {
    final client = _client;
    if (client == null) return null;
    return _join(
      client.presenceChannel(name, authorizationDelegate: _PresenceAuth(this)),
    );
  }

  /// Leaves [channel], joined with [privateChannel] or [presenceChannel].
  void leave(Channel channel) {
    if (_channels.remove(channel)) channel.unsubscribe();
  }

  /// Closes the socket and leaves every channel, e.g. on sign-out. [start]
  /// can open it again.
  Future<void> stop() async {
    // Cleared before anything is awaited, so start() can follow right away
    final client = _client;
    final subscriptions = [..._subscriptions];
    _client = null;
    _subscriptions.clear();
    _channels.clear();
    _pauseTimer?.cancel();
    _pauseTimer = null;
    _lifecycle?.dispose();
    _lifecycle = null;
    _paused = false;
    _everConnected = false;
    connected.value = false;
    started.value = false;
    for (final sub in subscriptions) {
      await sub.cancel();
    }
    client?.dispose();
  }

  Future<void> dispose() async {
    await stop();
    await _reconnected.close();
  }

  T _join<T extends Channel>(T channel) {
    _channels.add(channel);
    channel.subscribeIfNotUnsubscribed();
    return channel;
  }

  void _pauseSoon() {
    _pauseTimer?.cancel();
    _pauseTimer = Timer(backgroundGrace, () async {
      final client = _client;
      if (client == null) return;
      _paused = true;
      await client.disconnect();
      connected.value = false;
    });
  }

  void _resume() {
    _pauseTimer?.cancel();
    _pauseTimer = null;
    if (!_paused) return;
    _paused = false;
    unawaited(_client?.connect());
  }
}

class _PrivateAuth
    implements
        EndpointAuthorizableChannelAuthorizationDelegate<
          PrivateChannelAuthorizationData
        > {
  _PrivateAuth(this.socket);

  final RealtimeSocket socket;

  @override
  EndpointAuthFailedCallback? get onAuthFailed =>
      (error, _) => debugPrint('Channel auth failed: $error');

  @override
  Future<PrivateChannelAuthorizationData> authorizationData(
    String socketId,
    String channelName,
  ) async {
    final json = await socket.authorize(socketId, channelName);
    return PrivateChannelAuthorizationData(authKey: json['auth']! as String);
  }
}

class _PresenceAuth
    implements
        EndpointAuthorizableChannelAuthorizationDelegate<
          PresenceChannelAuthorizationData
        > {
  _PresenceAuth(this.socket);

  final RealtimeSocket socket;

  @override
  EndpointAuthFailedCallback? get onAuthFailed =>
      (error, _) => debugPrint('Presence auth failed: $error');

  @override
  Future<PresenceChannelAuthorizationData> authorizationData(
    String socketId,
    String channelName,
  ) async {
    final json = await socket.authorize(socketId, channelName);
    final data = json['channel_data'];
    return PresenceChannelAuthorizationData(
      authKey: json['auth']! as String,
      channelDataEncoded: data is String ? data : jsonEncode(data),
    );
  }
}
