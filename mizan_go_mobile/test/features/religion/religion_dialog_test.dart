import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/features/religion/religion_dialog.dart';

class _FakeSession extends AuthSession {
  _FakeSession({this.failList = false});

  final bool failList;
  Religion? saved;

  @override
  Future<List<Religion>> religions() async {
    if (failList) throw Exception('offline');
    return const [
      Religion(id: 1, name: 'Islam', playsAdzan: true),
      Religion(id: 2, name: 'Kristen Protestan', playsAdzan: false),
      Religion(id: 6, name: 'Khonghucu', playsAdzan: false),
    ];
  }

  @override
  Future<void> changeReligion(Religion religion) async => saved = religion;
}

void main() {
  Future<bool? Function()> open(
    WidgetTester tester,
    AuthSession session, {
    bool required = true,
  }) async {
    bool? result;
    var done = false;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => TextButton(
            onPressed: () async {
              result = await askReligion(context, session, required: required);
              done = true;
            },
            child: const Text('open'),
          ),
        ),
      ),
    );
    return () => done ? result : null;
  }

  test('profile reads the religion, or none', () {
    final base = {'id': 1, 'name': 'Andi', 'email': 'andi@test.id'};
    expect(UserProfile.fromJson(base).religion, isNull);
    final islam = UserProfile.fromJson({
      ...base,
      'religion': {'id': 1, 'name': 'Islam', 'plays_adzan': true},
    }).religion!;
    expect(islam.name, 'Islam');
    expect(islam.playsAdzan, isTrue);
  });

  testWidgets('required question stays until a religion is saved', (
    tester,
  ) async {
    final session = _FakeSession();
    final result = await open(tester, session);
    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();

    expect(find.text('Islam'), findsOneWidget);
    expect(find.text('Later'), findsNothing);

    // Tapping outside or going back does nothing
    await tester.tapAt(const Offset(5, 5));
    await tester.pumpAndSettle();
    expect(find.text('Your religion'), findsOneWidget);

    // Save stays off until something is picked
    final save = find.widgetWithText(FilledButton, 'Save');
    expect(tester.widget<FilledButton>(save).onPressed, isNull);

    await tester.tap(find.text('Khonghucu'));
    await tester.pump();
    await tester.tap(save);
    await tester.pumpAndSettle();

    expect(session.saved?.id, 6);
    expect(find.text('Your religion'), findsNothing);
    expect(result(), isTrue);
  });

  testWidgets('a list that will not load can be put off', (tester) async {
    final result = await open(tester, _FakeSession(failList: true));
    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();

    expect(find.text('Try again'), findsOneWidget);
    await tester.tap(find.text('Later'));
    await tester.pumpAndSettle();

    expect(find.text('Your religion'), findsNothing);
    expect(result(), isFalse);
  });
}
