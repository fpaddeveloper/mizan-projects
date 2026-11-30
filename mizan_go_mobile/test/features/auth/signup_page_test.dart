import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/net/http_json.dart';
import 'package:mizan_go_mobile/features/auth/signup_page.dart';

UserProfile _profile(String? status, {String? note, bool matched = false}) =>
    UserProfile.fromJson({
      'id': 9,
      'name': 'Sari Dewi',
      'email': 'sari@gmail.com',
      'signup_status': status,
      'signup_note': note,
      'signup_matched': matched,
    });

/// A Google sign-up: the form, what was sent, and the admin's decision.
class _SignupSession extends AuthSession {
  _SignupSession(this._now);

  UserProfile _now;
  Map<String, Object?>? sent;
  bool takenCode = false;
  int checks = 0;

  @override
  UserProfile? get profile => _now;

  @override
  Future<SignupForm> signupForm() async => const SignupForm(
    name: 'Sari Dewi',
    email: 'sari@gmail.com',
    branches: [
      (id: 1, code: '20000', name: 'KCU Jakarta MMS'),
      (id: 2, code: '20001', name: 'KCP Jakarta MBM'),
    ],
  );

  @override
  Future<void> submitSignup({
    required String name,
    String? nip,
    int? branchId,
    String? jobTitle,
    String? marketingName,
  }) async {
    if (takenCode) {
      throw HttpJsonException(Uri.parse('https://x'), 422, {
        'errors': {
          'marketing_name': [
            'This sales code is already used by another account.',
          ],
        },
      });
    }
    sent = {
      'name': name,
      'nip': nip,
      'branch_id': branchId,
      'job_title': jobTitle,
      'marketing_name': marketingName,
    };
    _now = _profile('waiting', matched: nip == '22.0001.1.90');
    notifyListeners();
  }

  @override
  Future<void> reloadProfile() async {
    checks++;
    notifyListeners();
  }

  void decide(UserProfile profile) {
    _now = profile;
    notifyListeners();
  }
}

void main() {
  Future<void> pump(WidgetTester tester, AuthSession session) async {
    tester.view.physicalSize = const Size(420, 1000) * 2;
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(MaterialApp(home: SignupPage(session: session)));
    await tester.pumpAndSettle();
  }

  testWidgets('a new Google account fills in its profile and waits', (
    tester,
  ) async {
    final s = _SignupSession(_profile('profile'));
    await pump(tester, s);
    expect(find.text('Complete your profile'), findsOneWidget);
    expect(
      find.widgetWithText(TextField, 'Sari Dewi'),
      findsOneWidget,
      reason: 'Name from Google',
    );

    await tester.tap(find.text('Send for approval'));
    await tester.pump();
    expect(
      find.text('Pick your branch, or enter your NIP.'),
      findsOneWidget,
      reason: 'Without a NIP the branch finds them',
    );

    await tester.tap(find.text('Choose'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('KCP Jakarta MBM · 20001'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Job title (optional)'),
      'Relationship Manager',
    );
    await tester.enterText(
      find.widgetWithText(TextField, 'Sales code (optional)'),
      'RM77',
    );

    s.takenCode = true;
    await tester.tap(find.text('Send for approval'));
    await tester.pumpAndSettle();
    expect(
      find.text('This sales code is already used by another account.'),
      findsOneWidget,
    );

    s.takenCode = false;
    await tester.tap(find.text('Send for approval'));
    await tester.pumpAndSettle();
    expect(s.sent, {
      'name': 'Sari Dewi',
      'nip': '',
      'branch_id': 2,
      'job_title': 'Relationship Manager',
      'marketing_name': 'RM77',
    });
    expect(find.text('Waiting for approval'), findsOneWidget);
    expect(find.textContaining('the app stays locked'), findsOneWidget);

    await tester.tap(find.text('Check again'));
    await tester.pump();
    expect(s.checks, 1);
  });

  testWidgets('a NIP alone is enough when it is in the employee data', (
    tester,
  ) async {
    final s = _SignupSession(_profile('profile'));
    await pump(tester, s);
    await tester.enterText(
      find.widgetWithText(TextField, 'NIP'),
      '22.0001.1.90',
    );
    await tester.tap(find.text('Send for approval'));
    await tester.pumpAndSettle();
    expect(s.sent?['branch_id'], isNull);
    expect(
      find.textContaining('found you in the employee data'),
      findsOneWidget,
    );
  });

  testWidgets('a rejected sign-up shows why and can be sent again', (
    tester,
  ) async {
    final s = _SignupSession(_profile('waiting'));
    await pump(tester, s);
    s.decide(_profile('rejected', note: 'Kode sales salah'));
    await tester.pumpAndSettle();
    expect(find.text('Your sign-up was not approved'), findsOneWidget);
    expect(find.text('Kode sales salah'), findsOneWidget);
    expect(find.text('Send for approval'), findsOneWidget);
  });
}
