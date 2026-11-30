import 'dart:async';

import 'dart:convert';
import 'dart:math';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/painting.dart';
import 'package:flutter/services.dart';
import 'package:flutter_web_auth_2/flutter_web_auth_2.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../config/app_config.dart';
import '../l10n/app_locale.dart';
import '../net/http_json.dart';
import 'biometric_unlock.dart';
import 'token_store.dart';

/// [locked]: a saved session waits for Face ID / fingerprint (or the
/// password) before it is used. The app locks when it starts and after a
/// while in the background; only signing out ends the session.
enum AuthStatus { restoring, signedOut, locked, signedIn }

/// A religion people can pick, from the list the admins keep.
@immutable
class Religion {
  const Religion({
    required this.id,
    required this.name,
    required this.playsAdzan,
  });

  factory Religion.fromJson(Map<String, Object?> json) => Religion(
    id: (json['id']! as num).toInt(),
    name: json['name']! as String,
    playsAdzan: json['plays_adzan'] as bool? ?? false,
  );

  final int id;
  final String name;

  /// Whether the app rings the adzan at prayer times for this religion.
  final bool playsAdzan;

  @override
  bool operator ==(Object other) => other is Religion && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

/// The signed-in user, from `GET /api/me`.
@immutable
class UserProfile {
  const UserProfile({
    required this.id,
    required this.name,
    required this.email,
    this.marketingName,
    this.jobTitle,
    this.avatarUrl,
    this.nip,
    this.division,
    this.area,
    this.branchCode,
    this.branchName,
    this.religion,
    this.signupStatus,
    this.signupNote,
    this.signupMatched = false,
    this.home,
    this.realtimeKey,
  });

  factory UserProfile.fromJson(Map<String, Object?> json) {
    final branch = (json['branch'] as Map?)?.cast<String, Object?>();
    final religion = (json['religion'] as Map?)?.cast<String, Object?>();
    return UserProfile(
      id: (json['id']! as num).toInt(),
      name: json['name']! as String,
      email: json['email']! as String,
      marketingName: json['marketing_name'] as String?,
      jobTitle: json['job_title'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      nip: json['nip'] as String?,
      division: json['division'] as String?,
      area: json['area'] as String?,
      branchCode: branch?['code'] as String?,
      branchName: branch?['name'] as String?,
      signupStatus: json['signup_status'] as String?,
      signupNote: json['signup_note'] as String?,
      signupMatched: json['signup_matched'] == true,
      religion: religion == null ? null : Religion.fromJson(religion),
      home: (json['home'] as Map?)?.cast<String, Object?>(),
      realtimeKey: (json['realtime'] as Map?)?['key'] as String?,
    );
  }

  final int id;
  final String name;
  final String email;

  /// Sales code; the race uses it to find "you".
  final String? marketingName;
  final String? jobTitle;
  final String? avatarUrl;
  final String? nip;
  final String? division;
  final String? area;
  final String? branchCode;
  final String? branchName;

  /// `null` until the user picks one; the app keeps asking until then.
  final Religion? religion;

  /// Signed up with Google and not approved yet: `profile` (fill it in),
  /// `waiting` (an admin decides) or `rejected` (fix and send again).
  final String? signupStatus;

  /// Why an admin rejected the sign-up.
  final String? signupNote;

  /// The sign-up was found in the employee data; approving links this login
  /// to that employee.
  final bool signupMatched;

  /// How they arranged their Home, as the server sends it;
  /// `HomeParts.fromJson` reads it. `null` when the server sends none.
  final Map<String, Object?>? home;

  /// Laravel Reverb's public key for the app's WebSocket; null when the
  /// server has none.
  final String? realtimeKey;

  /// Everything but the sign-up is locked until an admin approves.
  bool get isLocked => signupStatus != null;
}

/// What a Google sign-up fills in, and the branches to pick from.
@immutable
class SignupForm {
  const SignupForm({
    required this.name,
    required this.email,
    required this.branches,
    this.nip,
    this.branchId,
    this.jobTitle,
    this.marketingName,
  });

  final String name;
  final String email;
  final String? nip;
  final int? branchId;
  final String? jobTitle;
  final String? marketingName;
  final List<({int id, String code, String name})> branches;
}

/// A sign-in page the server offers, e.g. Google.
@immutable
class SignInProvider {
  const SignInProvider({required this.alias, required this.name});

  final String alias;
  final String name;
}

/// What the username and password form asks and where it sends it: straight
/// to Keycloak, or through the server to the bank's auth-service, whose
/// login version may want a password, an authenticator code, or both.
@immutable
class LoginForm {
  const LoginForm({
    this.viaBank = false,
    this.password = true,
    this.code = false,
    this.accounts = false,
  });

  /// Sent to `POST /api/auth/bank-login`; the username is the NIP.
  final bool viaBank;

  /// The bank asks for the password (login versions v1 and v2).
  final bool password;

  /// The 6 digits from the authenticator app (TOTP).
  final bool code;

  /// The board of directors type a Mizan username and password in the same
  /// form; the server tells them from the NIPs.
  final bool accounts;

  /// The password field is there for the bank, or for the board.
  bool get showsPassword => password || accounts;

  /// A board member has no authenticator code, so the server asks for it
  /// when the username turns out to be a NIP.
  bool get needsCode => code && !accounts;

  static const keycloak = LoginForm();

  factory LoginForm.fromJson(Object? json) {
    if (json is! Map || json['via'] != 'bank') return keycloak;
    final code = json['code'] == true;
    return LoginForm(
      viaBank: true,
      // Always one of the two
      password: json['password'] == true || !code,
      code: code,
      accounts: json['accounts'] == true,
    );
  }
}

/// The ways in the login screen offers, set when the server is deployed
/// (`MOBILE_PASSWORD_LOGIN`, `MEGASYARIAH_PORTAL_LOGIN`): the username and
/// password form, the bank's portal opened in the browser, or both.
@immutable
class LoginOptions {
  const LoginOptions({
    this.password = true,
    this.portal,
    this.providers = const [],
    this.form = LoginForm.keycloak,
  });

  /// The username and password form.
  final bool password;

  /// What that form asks and where it goes.
  final LoginForm form;

  /// The bank's own sign-in page, opened in the browser like Google.
  final SignInProvider? portal;

  /// Every sign-in page the server knows, Google among them.
  final List<SignInProvider> providers;

  /// Until the server answers, or when it sends no settings: the form.
  static const fallback = LoginOptions();

  factory LoginOptions.fromJson(Map<String, Object?> json) {
    SignInProvider? provider(Object? p) => p is Map
        ? SignInProvider(alias: '${p['alias']}', name: '${p['name']}')
        : null;
    final providers = [
      for (final p in json['providers'] as List? ?? const []) ?provider(p),
    ];
    final login = json['login'];
    if (login is! Map) return LoginOptions(providers: providers);
    final portal = provider(login['portal']);
    return LoginOptions(
      // Both switched off would leave no way in; the form stays then
      password: login['password'] == true || portal == null,
      portal: portal,
      providers: providers,
      form: LoginForm.fromJson(login['form']),
    );
  }
}

/// Keycloak session for calling mizan_go_server.
///
/// Signs in through the Keycloak page in the browser (PKCE), straight to an
/// identity provider such as the bank's portal or Google, or with username and
/// password (Keycloak "direct grant", enabled on the server only when
/// MOBILE_PASSWORD_LOGIN=true).
/// The refresh token is kept in [TokenStore] (Keychain / Keystore) so the
/// app stays signed in between launches;
/// until the person signs out, a phone with biometrics opens it with Face ID
/// or fingerprint instead of the password.
class AuthSession extends ChangeNotifier {
  AuthSession({
    this.apiBaseUrl = AppConfig.apiBaseUrl,
    BiometricUnlock? biometrics,
    TokenStore? tokens,
  }) : biometrics = biometrics ?? BiometricUnlock(),
       tokens = tokens ?? TokenStore();

  final String apiBaseUrl;
  final BiometricUnlock biometrics;
  final TokenStore tokens;

  static const _nameKey = 'auth.last_name';

  /// Whether the person agreed to unlock with Face ID / fingerprint; missing
  /// until they were asked after signing in with the password.
  static const _biometricKey = 'auth.biometric';

  AuthStatus _status = AuthStatus.restoring;
  UserProfile? _profile;
  String? _accessToken;
  String? _refreshToken;
  DateTime _expiresAt = DateTime.fromMillisecondsSinceEpoch(0);
  Uri? _tokenEndpoint;
  String _clientId = 'mizan-mobile';

  AuthStatus get status => _status;

  /// For work in the background: picks up the saved session without the
  /// lock screen or the profile. False when nobody is signed in.
  Future<bool> resumeQuietly() async {
    _refreshToken = await tokens.read();
    return _refreshToken != null;
  }

  /// The biometric that opens the saved session, while [status] is
  /// [AuthStatus.locked].
  BiometricKind? get unlockWith => _unlockWith;
  BiometricKind? _unlockWith;

  /// First name of the person whose session is saved, for "Welcome back".
  String? get savedName => _savedName;
  String? _savedName;

  /// The current access token, possibly expired; for calls that work without one too.
  String? get accessToken => _accessToken;
  UserProfile? get profile => _profile;

  /// Picks up a saved session, if any. With biometrics set up on the phone
  /// it waits in [AuthStatus.locked] for [unlock].
  /// A phone without biometrics gets the password form instead.
  Future<void> restore() async {
    _refreshToken = await tokens.read();
    final prefs = await SharedPreferences.getInstance();
    if (_refreshToken == null) {
      await _clear();
      return;
    }
    _unlockWith = await _biometricIfChosen(prefs);
    _savedName = prefs.getString(_nameKey);
    _setStatus(AuthStatus.locked);
  }

  /// The phone's biometric, when the person chose to unlock with it.
  Future<BiometricKind?> _biometricIfChosen(SharedPreferences prefs) async =>
      prefs.getBool(_biometricKey) == true ? biometrics.available() : null;

  /// The biometric to offer after a password sign-in: the phone has one and
  /// the person hasn't answered yet.
  Future<BiometricKind?> biometricToOffer() async {
    if (_status != AuthStatus.signedIn) return null;
    final prefs = await SharedPreferences.getInstance();
    if (prefs.containsKey(_biometricKey)) return null;
    return biometrics.available();
  }

  /// Remembers the answer to "Log in with Face ID / fingerprint?".
  Future<void> chooseBiometric(bool use) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_biometricKey, use);
  }

  /// Back to the login screen with the session kept, e.g. after the app was
  /// in the background for a while. Unlocking opens the same session again.
  Future<void> lock() async {
    if (_status != AuthStatus.signedIn || _refreshToken == null) return;
    _savedName = _profile?.name.split(' ').first ?? _savedName;
    _unlockWith = await _biometricIfChosen(
      await SharedPreferences.getInstance(),
    );
    // Nothing usable stays in memory while locked
    _accessToken = null;
    _expiresAt = DateTime.fromMillisecondsSinceEpoch(0);
    _profile = null;
    PaintingBinding.instance.imageCache
      ..clear()
      ..clearLiveImages();
    _setStatus(AuthStatus.locked);
  }

  /// Asks for Face ID / fingerprint, then opens the saved session.
  /// Returns `false` when the person cancels. Throws [AuthException] when
  /// the session has ended (the screen then asks for the password) or the
  /// server can't be reached (it stays locked to try again).
  Future<bool> unlock() async {
    if (_status != AuthStatus.locked || _unlockWith == null) return false;
    if (!await biometrics.authenticate()) return false;
    try {
      await _refresh();
      await _loadProfile();
    } on AuthException {
      rethrow;
    } on HttpJsonException catch (error) {
      throw AuthException(_message(error));
    }
    _setStatus(AuthStatus.signedIn);
    return true;
  }

  /// Throws [AuthException] with a message for the user.
  ///
  /// Asks for `offline_access`: the saved refresh token then lasts until the
  /// app goes unused for 30 days (Keycloak's offline session), instead of the
  /// 30 minutes of a normal session, so Face ID / fingerprint can open it
  /// the next day too.
  Future<void> signIn(
    String username,
    String password, {
    String? code,
    LoginForm form = LoginForm.keycloak,
  }) async {
    // Someone else signing in on a locked phone: end the saved session first
    final previous = _status == AuthStatus.locked ? _refreshToken : null;
    try {
      if (form.viaBank) {
        // The server signs the board in with their Mizan password, and asks the
        // bank for everyone else, then answers with Mizan's own tokens
        await _acceptTokens(
          await httpJson(
            'POST',
            Uri.parse('$apiBaseUrl/api/auth/bank-login'),
            json: {
              'username': username.trim(),
              if (form.showsPassword && password.isNotEmpty)
                'password': password,
              if (form.code && (code ?? '').trim().isNotEmpty)
                'code': (code ?? '').trim(),
            },
          ) as Map<String, Object?>,
        );
      } else {
        await _tokenRequest({
          'grant_type': 'password',
          'username': username.trim(),
          'password': password,
          'scope': 'openid offline_access',
        });
      }
      await _loadProfile();
    } on HttpJsonException catch (error) {
      throw AuthException(_message(error));
    }
    if (previous != null && previous != _refreshToken) {
      unawaited(_revoke(previous));
    }
    _setStatus(AuthStatus.signedIn);
  }

  /// How the login screen lets people in, from the server's deploy
  /// settings. [LoginOptions.fallback] when the server can't be reached.
  Future<LoginOptions> loginOptions() async {
    try {
      final config = await httpJson(
        'GET',
        Uri.parse('$apiBaseUrl/api/auth/config'),
      ) as Map<String, Object?>;
      return LoginOptions.fromJson(config);
    } catch (error) {
      debugPrint('Login options not loaded: $error');
      return LoginOptions.fallback;
    }
  }

  /// Signs in on the Keycloak page in the browser, sent straight to [idp]
  /// (e.g. `google`). Someone not registered yet comes back with a locked
  /// account ([UserProfile.isLocked]) to fill in. Returns `false` when the
  /// person closes the page. Throws [AuthException].
  Future<bool> signInWith(String idp) async {
    final previous = _status == AuthStatus.locked ? _refreshToken : null;
    final token = _tokenEndpoint ?? await _discover();
    final verifier = _randomString(64);
    final challenge = base64Url
        .encode(sha256.convert(utf8.encode(verifier)).bytes)
        .replaceAll('=', '');
    final state = _randomString(24);
    final redirect = '${AppConfig.authRedirectScheme}:/oauthredirect';
    final authorize = token.replace(
      path: token.path.replaceFirst(RegExp(r'/token$'), '/auth'),
      queryParameters: {
        'client_id': _clientId,
        'response_type': 'code',
        'redirect_uri': redirect,
        'scope': 'openid offline_access',
        'state': state,
        'code_challenge': challenge,
        'code_challenge_method': 'S256',
        'kc_idp_hint': idp,
        'prompt': 'login',
      },
    );
    final String result;
    try {
      result = await FlutterWebAuth2.authenticate(
        url: authorize.toString(),
        callbackUrlScheme: AppConfig.authRedirectScheme,
        options: const FlutterWebAuth2Options(preferEphemeral: true),
      );
    } on PlatformException catch (error) {
      if (error.code == 'CANCELED') return false;
      throw AuthException(AppLocale.instance.strings.authPageNotOpened);
    }
    final back = Uri.parse(result).queryParameters;
    if (back['state'] != state) {
      throw AuthException(AppLocale.instance.strings.authNotVerified);
    }
    final code = back['code'];
    if (code == null) {
      throw AuthException(
        back['error_description'] ?? 'The sign-in was not completed.',
      );
    }
    try {
      await _tokenRequest({
        'grant_type': 'authorization_code',
        'code': code,
        'redirect_uri': redirect,
        'code_verifier': verifier,
      });
      await _loadProfile();
    } on HttpJsonException catch (error) {
      throw AuthException(_message(error));
    }
    if (previous != null && previous != _refreshToken) {
      unawaited(_revoke(previous));
    }
    _setStatus(AuthStatus.signedIn);
    return true;
  }

  static String _randomString(int length) {
    const chars =
        'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
    final random = Random.secure();
    return List.generate(
      length,
      (_) => chars[random.nextInt(chars.length)],
    ).join();
  }

  /// The profile a Google sign-up fills in, and the branches to pick from.
  Future<SignupForm> signupForm() async {
    final json = ((await getJson('/api/signup'))! as Map)['data']! as Map;
    final profile = (json['profile'] as Map? ?? const {})
        .cast<String, Object?>();
    return SignupForm(
      name: profile['name'] as String? ?? '',
      email: profile['email'] as String? ?? '',
      nip: profile['nip'] as String?,
      branchId: (profile['branch_id'] as num?)?.toInt(),
      jobTitle: profile['job_title'] as String?,
      marketingName: profile['marketing_name'] as String?,
      branches: [
        for (final b in json['branches'] as List? ?? const [])
          (
            id: ((b as Map)['id'] as num).toInt(),
            code: '${b['code']}',
            name: '${b['name']}',
          ),
      ],
    );
  }

  /// Sends who they are for an admin to approve: the NIP and name, or
  /// without a NIP the name and branch, which the server looks up in the
  /// employee data. Someone not found there also needs a job title. Throws
  /// [HttpJsonException] (422 with the field errors).
  Future<void> submitSignup({
    required String name,
    String? nip,
    int? branchId,
    String? jobTitle,
    String? marketingName,
  }) async {
    String? text(String? v) => v == null || v.trim().isEmpty ? null : v.trim();
    final json = await postJson('/api/signup', {
      'name': name.trim(),
      'nip': text(nip),
      'branch_id': branchId,
      'job_title': text(jobTitle),
      'marketing_name': text(marketingName),
    });
    _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    notifyListeners();
  }

  /// Asks the server again, e.g. whether an admin approved the sign-up.
  Future<void> reloadProfile() async {
    final json = await getJson('/api/me');
    _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    notifyListeners();
  }

  /// Work that needs the session one last time before signing out, such as
  /// removing this phone's push token from the server.
  final _signOutHooks = <Future<void> Function()>[];

  void addSignOutHook(Future<void> Function() hook) => _signOutHooks.add(hook);

  void removeSignOutHook(Future<void> Function() hook) =>
      _signOutHooks.remove(hook);

  Future<void> signOut() async {
    for (final hook in List.of(_signOutHooks)) {
      try {
        await hook().timeout(const Duration(seconds: 5));
      } catch (error) {
        debugPrint('Sign-out step failed: $error');
      }
    }
    // An offline session stays on the server until it is revoked
    final refresh = _refreshToken;
    if (refresh != null) await _revoke(refresh);
    await _clear();
  }

  /// Ends [refreshToken]'s session at Keycloak. Best effort: signing out
  /// goes on even when the server can't be reached.
  Future<void> _revoke(String refreshToken) async {
    try {
      final token = _tokenEndpoint ?? await _discover();
      final revoke = token.replace(
        path: token.path.replaceFirst(RegExp(r'/token$'), '/revoke'),
      );
      await httpJson(
        'POST',
        revoke,
        form: {
          'client_id': _clientId,
          'token': refreshToken,
          'token_type_hint': 'refresh_token',
        },
      ).timeout(const Duration(seconds: 5));
    } catch (error) {
      debugPrint('Session not revoked: $error');
    }
  }

  /// GET a JSON endpoint of the API as the signed-in user.
  Future<Object?> getJson(String path, {Map<String, String>? query}) => _call(
    'GET',
    Uri.parse('$apiBaseUrl$path').replace(queryParameters: query),
  );

  /// POST [body] as JSON to the API as the signed-in user.
  Future<Object?> postJson(String path, Object body) =>
      _call('POST', Uri.parse('$apiBaseUrl$path'), json: body);

  /// PUT [body] as JSON to the API as the signed-in user.
  Future<Object?> putJson(String path, Object body) =>
      _call('PUT', Uri.parse('$apiBaseUrl$path'), json: body);

  /// DELETE on the API as the signed-in user, with an optional JSON [body].
  Future<Object?> deleteJson(String path, [Object? body]) =>
      _call('DELETE', Uri.parse('$apiBaseUrl$path'), json: body);

  /// POST [fields] and [files] as `multipart/form-data` to the API.
  Future<Object?> postMultipart(
    String path, {
    Map<String, String> fields = const {},
    List<UploadFile> files = const [],
  }) => _authed(
    (bearer) => httpMultipart(
      Uri.parse('$apiBaseUrl$path'),
      bearer: bearer,
      fields: fields,
      files: files,
    ),
  );

  /// GET a protected file of the API (e.g. a chat photo) as bytes.
  ///
  /// Takes a path, never a full URL, so the token only ever goes to
  /// [apiBaseUrl].
  Future<Uint8List> getBytes(String path) => _authed(
    (bearer) => httpBytes(Uri.parse('$apiBaseUrl$path'), bearer: bearer),
  );

  /// Uploads a new profile photo; the server redraws it and returns the
  /// updated profile.
  Future<void> changePhoto(Uint8List bytes, String contentType) async {
    final json = await postMultipart(
      '/api/me/photo',
      files: [
        UploadFile(
          field: 'photo',
          filename: 'photo',
          contentType: contentType,
          bytes: bytes,
        ),
      ],
    );
    _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    notifyListeners();
  }

  /// Religions the user can pick from, in the admins' order.
  Future<List<Religion>> religions() async {
    final json = await getJson('/api/religions');
    return [
      for (final item in ((json! as Map)['data'] as List? ?? const []))
        Religion.fromJson((item as Map).cast<String, Object?>()),
    ];
  }

  /// Saves the user's religion and returns the updated profile.
  Future<void> changeReligion(Religion religion) async {
    final json = await putJson('/api/me/religion', {
      'religion_id': religion.id,
    });
    _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    notifyListeners();
  }

  /// Saves how this person arranged their Home: [order] has every part,
  /// [hidden] the ones not shown.
  Future<void> changeHome(Map<String, Object?> home) async {
    final json = await putJson('/api/me/home', home);
    _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    notifyListeners();
  }

  Future<Object?> _call(String method, Uri uri, {Object? json}) =>
      _authed((bearer) => httpJson(method, uri, bearer: bearer, json: json));

  /// Retries once with a fresh token when the server says 401.
  Future<T> _authed<T>(Future<T> Function(String? bearer) send) async {
    try {
      return await send(await _validAccessToken());
    } on HttpJsonException catch (error) {
      if (!error.isUnauthorized || _refreshToken == null) rethrow;
      await _refresh();
      return send(_accessToken);
    }
  }

  Future<String?> _validAccessToken() async {
    final soon = DateTime.now().add(const Duration(seconds: 20));
    if (_accessToken != null && _expiresAt.isAfter(soon)) return _accessToken;
    if (_refreshToken != null) await _refresh();
    return _accessToken;
  }

  Future<void> _refresh() async {
    try {
      await _tokenRequest({
        'grant_type': 'refresh_token',
        'refresh_token': _refreshToken!,
      });
    } on HttpJsonException catch (error) {
      if (error.status == 400 || error.isUnauthorized) {
        // The background check may have renewed the session meanwhile
        final saved = await tokens.read();
        if (saved != null && saved != _refreshToken) {
          _refreshToken = saved;
          return _refresh();
        }
        await _clear();
        throw AuthException(AppLocale.instance.strings.authSessionEnded);
      }
      rethrow;
    }
  }

  Future<void> _tokenRequest(Map<String, String> form) async {
    final endpoint = _tokenEndpoint ?? await _discover();
    final json = await httpJson(
      'POST',
      endpoint,
      form: {'client_id': _clientId, ...form},
    ) as Map<String, Object?>;
    await _acceptTokens(json);
  }

  /// Keeps the tokens of a token response (Keycloak's, or the server's
  /// after a bank sign-in, which has the same shape).
  Future<void> _acceptTokens(Map<String, Object?> json) async {
    _accessToken = json['access_token']! as String;
    _refreshToken = json['refresh_token'] as String? ?? _refreshToken;
    _expiresAt = DateTime.now().add(
      Duration(seconds: (json['expires_in'] as num? ?? 60).toInt()),
    );
    final refresh = _refreshToken;
    if (refresh != null) await tokens.write(refresh);
  }

  /// Token endpoint and client id from `GET /api/auth/config`.
  Future<Uri> _discover() async {
    final config = await httpJson(
      'GET',
      Uri.parse('$apiBaseUrl/api/auth/config'),
    ) as Map<String, Object?>;
    _clientId = config['client_id'] as String? ?? _clientId;
    final endpoint = Uri.parse(
      '${config['issuer']}/protocol/openid-connect/token',
    );
    return _tokenEndpoint = _reachable(endpoint);
  }

  /// A local server hands out a `localhost` issuer, which on a real phone
  /// points at the phone itself. Send the request to the API's host instead;
  /// the token still carries the original issuer.
  Uri _reachable(Uri endpoint) {
    const local = {'localhost', '127.0.0.1'};
    final api = Uri.parse(apiBaseUrl);
    if (!local.contains(endpoint.host) || local.contains(api.host)) {
      return endpoint;
    }
    return endpoint.replace(host: api.host);
  }

  Future<void> _loadProfile() async {
    final json = await httpJson(
      'GET',
      Uri.parse('$apiBaseUrl/api/me'),
      bearer: _accessToken,
    );
    final profile = _profile = UserProfile.fromJson(
      ((json! as Map)['data']! as Map).cast<String, Object?>(),
    );
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_nameKey, profile.name.split(' ').first);
  }

  Future<void> _clear() async {
    // Decoded photos (chat, profile) stay in memory only; drop them with the session
    PaintingBinding.instance.imageCache
      ..clear()
      ..clearLiveImages();
    _accessToken = null;
    _refreshToken = null;
    _profile = null;
    _unlockWith = null;
    _savedName = null;
    await tokens.delete();
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_nameKey);
    // The next person to sign in on this phone is asked again
    await prefs.remove(_biometricKey);
    _setStatus(AuthStatus.signedOut);
  }

  void _setStatus(AuthStatus status) {
    _status = status;
    notifyListeners();
  }

  String _message(HttpJsonException error) {
    final body = error.body;
    final code = body is Map ? body['error'] ?? body['code'] : null;
    final t = AppLocale.instance.strings;
    return switch ((error.status, code)) {
      (null, _) => t.authServerUnreachable(apiBaseUrl),
      // From the bank's auth-service, through the server
      (_, 'wrong_credentials') => t.authWrongNip,
      (_, 'wrong_code') => t.authWrongCode,
      (_, 'locked') => t.authBankLocked,
      (_, 'no_access') => t.authBankNoAccess,
      (_, 'not_employee') => t.authNotEmployee,
      (_, 'deactivated') => t.authDeactivated,
      (_, 'unavailable') => t.authBankUnavailable,
      (_, 'use_account') => t.authUseAccount,
      (_, 'invalid_grant') => t.authWrongPassword,
      (_, 'unauthorized_client') => t.authPasswordLoginOff,
      (401, _) => t.authNotRegistered,
      (final status?, _) => t.authFailed(status),
    };
  }
}

class AuthException implements Exception {
  const AuthException(this.message);

  final String message;

  @override
  String toString() => message;
}
