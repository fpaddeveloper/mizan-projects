import 'dart:async';
import 'dart:math';

import 'package:fake_async/fake_async.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/realtime/live_updates.dart';

class _MaxRandom implements Random {
  @override
  int nextInt(int max) => max - 1;

  @override
  bool nextBool() => true;

  @override
  double nextDouble() => 1;
}

void main() {
  late StreamController<LiveSignal> signals;
  late StreamController<void> reconnected;
  late List<Set<LivePart>> calls;
  late LiveUpdates live;

  void setUpLive() {
    signals = StreamController<LiveSignal>();
    reconnected = StreamController<void>();
    calls = [];
    live = LiveUpdates(
      signals: signals.stream,
      reconnected: reconnected.stream,
      onChanged: calls.add,
      random: _MaxRandom(),
    );
  }

  LiveSignal mine(Set<LivePart> parts) => (parts: parts, everyone: false);
  LiveSignal all(Set<LivePart> parts) => (parts: parts, everyone: true);

  test('a burst for this person becomes one reload', () {
    fakeAsync((async) {
      setUpLive();
      signals
        ..add(mine({LivePart.profile}))
        ..add(mine({LivePart.profile}))
        ..add(mine({LivePart.gate}));
      async.elapse(const Duration(milliseconds: 299));
      expect(calls, isEmpty);
      async.elapse(const Duration(milliseconds: 1));
      expect(calls, [
        {LivePart.profile, LivePart.gate},
      ]);
      live.dispose();
    });
  });

  test('a change for everyone waits a random moment', () {
    fakeAsync((async) {
      setUpLive();
      signals.add(all({LivePart.profile}));
      async.elapse(const Duration(seconds: 7));
      expect(calls, isEmpty);
      async.elapse(const Duration(seconds: 1));
      expect(calls, [
        {LivePart.profile},
      ]);

      // Something for this person meanwhile brings it forward
      signals
        ..add(all({LivePart.gate}))
        ..add(mine({LivePart.profile}));
      async.elapse(const Duration(milliseconds: 300));
      expect(calls.last, {LivePart.gate, LivePart.profile});
      async.elapse(const Duration(seconds: 10));
      expect(calls, hasLength(2));
      live.dispose();
    });
  });

  test('after a drop everything is loaded again', () {
    fakeAsync((async) {
      setUpLive();
      reconnected.add(null);
      async.elapse(const Duration(milliseconds: 300));
      expect(calls, [LivePart.values.toSet()]);
      live.dispose();
    });
  });

  test('nothing fires after dispose', () {
    fakeAsync((async) {
      setUpLive();
      signals.add(mine({LivePart.profile}));
      live.dispose();
      async.elapse(const Duration(seconds: 10));
      expect(calls, isEmpty);
    });
  });

  test('unknown parts are skipped, so older apps ignore new ones', () {
    expect(LivePart.tryParse('profile'), LivePart.profile);
    expect(LivePart.tryParse('race'), isNull);
    expect(LivePart.tryParse(null), isNull);
  });

  test('the profile carries the socket key', () {
    final profile = UserProfile.fromJson({
      'id': 1,
      'name': 'Andi',
      'email': 'andi@test.id',
      'realtime': {'key': 'mizan-key'},
    });
    expect(profile.realtimeKey, 'mizan-key');
    expect(
      UserProfile.fromJson({
        'id': 1,
        'name': 'Andi',
        'email': 'andi@test.id',
        'realtime': null,
      }).realtimeKey,
      isNull,
    );
  });
}
