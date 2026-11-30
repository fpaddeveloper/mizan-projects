import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/features/home/home_parts.dart';
import 'package:mizan_go_mobile/features/home/home_parts_page.dart';

class _FakeSession extends AuthSession {
  _FakeSession({this.fail = false});

  Map<String, Object?>? home;
  final bool fail;
  final saved = <Map<String, Object?>>[];

  @override
  UserProfile? get profile => UserProfile.fromJson({
    'id': 1,
    'name': 'Andi',
    'email': 'andi@test.id',
    'home': home,
  });

  @override
  Future<void> changeHome(Map<String, Object?> home) async {
    if (fail) throw Exception('offline');
    saved.add(home);
    this.home = home;
    notifyListeners();
  }
}

void main() {
  test('an older server without home gets every part in order', () {
    expect(HomeParts.fromJson(null), HomeParts.standard);
    expect(HomeParts.standard.shown, HomePart.values);
  });

  test('reads the order and hidden parts from /api/me', () {
    final parts = HomeParts.fromJson({
      'order': ['help', 'race', 'nope', 'help'],
      'hidden': ['race', 'nope'],
    });
    expect(parts.order, [
      HomePart.help,
      HomePart.race,
      HomePart.prayer,
      HomePart.campaigns,
      HomePart.maintenance,
      HomePart.dashboards,
    ]);
    expect(parts.hidden, {HomePart.race});
    expect(parts.shown.first, HomePart.help);
    expect(parts.shown, isNot(contains(HomePart.race)));
    expect(parts.toJson()['hidden'], ['race']);
  });

  Future<void> open(WidgetTester tester, AuthSession session) async {
    await tester.pumpWidget(
      MaterialApp(
        home: HomePartsPage(
          session: session,
          offer: HomePart.values.toSet()..remove(HomePart.maintenance),
        ),
      ),
    );
  }

  testWidgets('lists only what this person can have', (tester) async {
    await open(tester, _FakeSession());
    expect(find.text('Prayer times'), findsOneWidget);
    expect(find.text('Dashboard maintenance'), findsNothing);
    expect(find.text('Reset'), findsNothing);
  });

  testWidgets('switching a part off saves it hidden', (tester) async {
    final session = _FakeSession();
    await open(tester, session);
    await tester.tap(find.byType(Switch).first);
    await tester.pump();
    expect(session.saved.single['hidden'], ['prayer']);
    expect(session.saved.single['order'], [
      for (final part in HomePart.values) part.id,
    ]);
    expect(find.text('Reset'), findsOneWidget);

    await tester.tap(find.text('Reset'));
    await tester.pump();
    expect(session.saved.last, HomeParts.standard.toJson());
  });

  testWidgets('dragging keeps the parts not listed in place', (tester) async {
    final session = _FakeSession();
    await open(tester, session);
    // Help, listed 4th after prayer, campaigns and race, to the top
    final handle = find.byIcon(Icons.drag_indicator_rounded);
    final gesture = await tester.startGesture(tester.getCenter(handle.at(3)));
    await tester.pump();
    await gesture.moveBy(const Offset(0, -400));
    await tester.pump();
    await gesture.up();
    await tester.pumpAndSettle();
    expect(session.saved.single['order'], [
      'help',
      'prayer',
      'maintenance',
      'campaigns',
      'race',
      'dashboards',
    ]);
  });

  testWidgets('a failed save puts the switch back', (tester) async {
    await open(tester, _FakeSession(fail: true));
    await tester.tap(find.byType(Switch).first);
    await tester.pump();
    await tester.pump();
    expect(tester.widget<Switch>(find.byType(Switch).first).value, isTrue);
    expect(find.text("Couldn't save. Please try again."), findsOneWidget);
  });
}
