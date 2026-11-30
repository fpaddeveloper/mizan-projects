import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:rive/rive.dart';

import '../core/auth/auth_session.dart';
import '../core/auth/biometric_unlock.dart';
import '../core/net/http_json.dart';
import '../core/theme/app_theme.dart';

/// Phone screen size for previews of whole pages (iPhone 15/16).
const phoneSize = Size(393, 852);

/// Wraps a previewed page like the app does: the Mizan theme, a navigator
/// for pushed pages and sheets, and Rive ready to draw.
Widget phoneFrame(Widget child) => MaterialApp(
  debugShowCheckedModeBanner: false,
  theme: AppTheme.light(),
  home: _RiveReady(child: child),
);

/// Builds the page again from scratch on every hot reload, so a change to
/// the fake data shows as soon as the file is saved.
///
/// Pages load their data once, when they open. Without this, a hot reload
/// hands the open page a new controller that never loads, and it spins.
class Fresh extends StatefulWidget {
  const Fresh(this.page, {super.key});

  final Widget Function() page;

  @override
  State<Fresh> createState() => _FreshState();
}

class _FreshState extends State<Fresh> {
  int _round = 0;

  @override
  void reassemble() {
    super.reassemble();
    _round++;
  }

  @override
  Widget build(BuildContext context) =>
      KeyedSubtree(key: ValueKey(_round), child: widget.page());
}

/// Opens [page] once [load] is done, for pages that the app only shows
/// after their data is in, such as the Call Center after the helpdesk's desk.
class AfterLoad extends StatelessWidget {
  const AfterLoad(this.load, this.page, {super.key});

  final Future<void> load;
  final Widget Function() page;

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: load,
    builder: (context, snapshot) =>
        snapshot.connectionState == ConnectionState.done
        ? page()
        : const Center(child: CircularProgressIndicator()),
  );
}

/// The app starts Rive in `main()`, which previews skip. Without it the
/// podium and charts stay empty; the page itself still shows.
class _RiveReady extends StatefulWidget {
  const _RiveReady({required this.child});

  final Widget child;

  @override
  State<_RiveReady> createState() => _RiveReadyState();
}

class _RiveReadyState extends State<_RiveReady> {
  static Future<void>? _init;
  bool _ready = false;

  @override
  void initState() {
    super.initState();
    (_init ??= RiveNative.init().then(
      (_) {},
      onError: (Object e) {
        debugPrint('Rive not available in this preview: $e');
      },
    )).whenComplete(() {
      if (mounted) setState(() => _ready = true);
    });
  }

  @override
  Widget build(BuildContext context) =>
      _ready ? widget.child : const ColoredBox(color: Colors.white);
}

/// The person signed in to every preview. Change the fields to see how the
/// pages handle other people, such as one without a sales code.
const previewUser = UserProfile(
  id: 7,
  name: 'Rudi Arman',
  email: 'rudi.arman@megasyariah.co.id',
  marketingName: '2316',
  jobTitle: 'Relationship Manager',
  nip: '19870512',
  division: 'Funding',
  area: 'Jakarta 1',
  branchCode: '001',
  branchName: 'KC Jakarta Sudirman',
);

/// A signed-in session that never calls the server.
///
/// [server] holds the fake answers, keyed by the API path as the app asks
/// for it, such as `'/api/maintenance/dashboards'`. A key can start with the
/// method, `'POST /api/...'`, when a POST answers differently from the GET.
/// An answer can also be a function of what was sent,
/// `(Object? body) => {...}`, such as echoing a chat message.
/// Paths that aren't listed answer 404, like a missing endpoint.
class PreviewSession extends AuthSession {
  PreviewSession({this.user = previewUser, this.server = const {}})
    : super(apiBaseUrl: '', biometrics: NoBiometrics());

  final UserProfile? user;
  final Map<String, Object?> server;

  Future<Object?> _answer(String method, String path, [Object? body]) async {
    // A moment of loading, like a real call
    await Future<void>.delayed(const Duration(milliseconds: 300));
    for (final key in ['$method $path', path]) {
      if (!server.containsKey(key)) continue;
      final answer = server[key];
      return answer is Object? Function(Object?) ? answer(body) : answer;
    }
    debugPrint('Preview has no answer for $method $path');
    throw HttpJsonException(Uri.parse('preview:$path'), 404, 'not in preview');
  }

  @override
  Future<Object?> getJson(String path, {Map<String, String>? query}) =>
      _answer('GET', path);

  @override
  Future<Object?> postJson(String path, Object body) =>
      _answer('POST', path, body);

  @override
  Future<Object?> putJson(String path, Object body) =>
      _answer('PUT', path, body);

  @override
  Future<Object?> deleteJson(String path, [Object? body]) =>
      _answer('DELETE', path);

  /// [user] until the app gets a new profile, such as after sending the
  /// sign-up form.
  @override
  UserProfile? get profile => super.profile ?? user;

  @override
  AuthStatus get status => AuthStatus.signedIn;

  @override
  Future<void> signOut() async {}

  @override
  Future<void> changePhoto(Uint8List bytes, String contentType) async {}
}

/// A phone without Face ID or fingerprint.
class NoBiometrics implements BiometricUnlock {
  @override
  Future<BiometricKind?> available() async => null;

  @override
  Future<bool> authenticate() async => false;
}
