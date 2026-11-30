import 'dart:async';
import 'dart:math';

import 'package:dart_pusher_channels/dart_pusher_channels.dart';
import 'package:flutter/foundation.dart';

import 'realtime_socket.dart';

/// A part of the app the server can say changed (App\Live\LiveUpdates).
enum LivePart {
  /// Name, photo, branch, groups, permissions and Home (GET /api/me).
  profile,

  /// App lock, maintenance and required versions (GET /api/app/status).
  gate,

  /// The dashboards this person sees and whether each is down
  /// (GET /api/dashboards).
  dashboards,

  /// A maintainer's dashboards, who checked them and the open reports
  /// (GET /api/maintenance/dashboards).
  maintenance,

  /// Whether this person is the helpdesk, who answers every chat
  /// (GET /api/chat/agent/desks).
  helpdesk;

  static LivePart? tryParse(Object? name) =>
      values.where((p) => p.name == name).firstOrNull;
}

/// One `app.changed` event: which parts, and whether it went to everyone.
typedef LiveSignal = ({Set<LivePart> parts, bool everyone});

/// Turns the server's "these parts changed" signals into reloads.
///
/// A burst of signals for this person becomes one call after [settle]. A
/// signal for everyone waits a random moment up to [spread], so thousands of
/// phones don't ask the API in the same second. After a drop every part is
/// reloaded, since signals sent meanwhile are gone. The payload never carries
/// data: [onChanged] asks the API, where the access rules apply.
class LiveUpdates {
  LiveUpdates({
    required Stream<LiveSignal> signals,
    required Stream<void> reconnected,
    required this.onChanged,
    this.settle = const Duration(milliseconds: 300),
    this.spread = const Duration(seconds: 8),
    Random? random,
  }) : _random = random ?? Random() {
    _subscriptions
      ..add(signals.listen(_onSignal))
      ..add(reconnected.listen((_) => _queue(LivePart.values.toSet(), settle)));
  }

  /// Listens on [socket]: this person's channel `user.{userId}` and the
  /// channel `app` for everyone.
  factory LiveUpdates.onSocket({
    required RealtimeSocket socket,
    required int userId,
    required void Function(Set<LivePart> parts) onChanged,
  }) {
    final signals = StreamController<LiveSignal>();
    final channels = [
      for (final (name, everyone) in [
        ('private-user.$userId', false),
        ('private-app', true),
      ])
        if (socket.privateChannel(name) case final channel?)
          (channel, everyone),
    ];
    final binds = [
      for (final (channel, everyone) in channels)
        channel.bind('app.changed').listen((event) {
          final parts = parseParts(event);
          if (parts.isNotEmpty) {
            signals.add((parts: parts, everyone: everyone));
          }
        }),
    ];
    return LiveUpdates(
        signals: signals.stream,
        reconnected: socket.reconnected,
        onChanged: onChanged,
      )
      .._onDispose = () async {
        for (final bind in binds) {
          await bind.cancel();
        }
        for (final (channel, _) in channels) {
          socket.leave(channel);
        }
        await signals.close();
      };
  }

  final void Function(Set<LivePart> parts) onChanged;
  final Duration settle;
  final Duration spread;
  final Random _random;

  final _subscriptions = <StreamSubscription<Object?>>[];
  final _pending = <LivePart>{};
  Timer? _timer;
  bool _soon = false;
  Future<void> Function()? _onDispose;

  /// The parts in an `app.changed` event; unknown ones are skipped, so an
  /// older app ignores parts added later.
  @visibleForTesting
  static Set<LivePart> parseParts(ChannelReadEvent event) {
    final parts = event.tryGetDataAsMap()?['parts'];
    return {
      if (parts is List)
        for (final name in parts) ?LivePart.tryParse(name),
    };
  }

  void _onSignal(LiveSignal signal) {
    if (signal.everyone) {
      _queue(
        signal.parts,
        Duration(milliseconds: _random.nextInt(spread.inMilliseconds + 1)),
        soon: false,
      );
    } else {
      _queue(signal.parts, settle);
    }
  }

  // One timer for everything pending. A signal for this person brings a
  // waiting spread forward; anything else joins the timer already set.
  void _queue(Set<LivePart> parts, Duration wait, {bool soon = true}) {
    _pending.addAll(parts);
    if (_timer != null && (_soon || !soon)) return;
    _timer?.cancel();
    _soon = soon;
    _timer = Timer(wait, _fire);
  }

  void _fire() {
    final parts = {..._pending};
    _pending.clear();
    _timer = null;
    if (parts.isNotEmpty) onChanged(parts);
  }

  Future<void> dispose() async {
    _timer?.cancel();
    for (final sub in _subscriptions) {
      await sub.cancel();
    }
    await _onDispose?.call();
  }
}
