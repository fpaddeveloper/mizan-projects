import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../core/auth/auth_session.dart';
import '../features/auth/signup_page.dart';
import 'preview_kit.dart';

@Preview(name: 'Form', group: 'Sign-up', size: phoneSize, wrapper: phoneFrame)
Widget signupFormPreview() =>
    Fresh(() => SignupPage(session: _session(signupUser())));

@Preview(
  name: 'Waiting for approval',
  group: 'Sign-up',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget signupWaitingPreview() =>
    Fresh(() => SignupPage(session: _session(signupUser(status: 'waiting'))));

@Preview(
  name: 'Rejected',
  group: 'Sign-up',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget signupRejectedPreview() => Fresh(
  () => SignupPage(
    session: _session(
      signupUser(
        status: 'rejected',
        note: 'Kode sales 2316 sudah dipakai akun lain. Mohon cek lagi.',
      ),
    ),
  ),
);

/// Someone who signed in with Google and isn't approved yet. [status] is
/// `null` (form not sent), `waiting` or `rejected`.
UserProfile signupUser({String? status, String? note}) => UserProfile.fromJson({
  'id': 9,
  'name': 'Sari Dewi',
  'email': 'sari.dewi@gmail.com',
  'signup_status': status,
  'signup_note': note,
});

/// The branches in the form's picker, as `GET /api/signup` sends them.
List<Map<String, Object?>> get branches => [
  {'id': 1, 'code': '20000', 'name': 'KCU Jakarta MMS'},
  {'id': 2, 'code': '20001', 'name': 'KCP Jakarta MBM'},
  {'id': 3, 'code': '20102', 'name': 'KC Bandung Dago'},
  {'id': 4, 'code': '20203', 'name': 'KC Surabaya Darmo'},
];

PreviewSession _session(UserProfile user) => PreviewSession(
  user: user,
  server: {
    '/api/signup': {
      'data': {
        'profile': {'name': user.name, 'email': user.email},
        'branches': branches,
      },
    },
    // Sending the form: the admin now has to approve it
    'POST /api/signup': {
      'data': {
        'id': user.id,
        'name': user.name,
        'email': user.email,
        'signup_status': 'waiting',
      },
    },
    '/api/me': {
      'data': {
        'id': user.id,
        'name': user.name,
        'email': user.email,
        'signup_status': user.signupStatus,
        'signup_note': user.signupNote,
      },
    },
  },
);
