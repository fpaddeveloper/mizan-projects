import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../../core/auth/auth_session.dart';
import '../../core/auth/biometric_unlock.dart';
import '../../core/l10n/l10n.dart';
import '../../core/l10n/language_picker.dart';
import '../../core/layout/responsive.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/mizan_logo.dart';
import '../legal/privacy_policy_page.dart';
import 'login_screen/hijri_calendar.dart';
import 'login_screen/login_banners.dart';
import 'login_screen/login_hero_art.dart';
import 'login_screen/login_look.dart';
import 'login_screen/login_screen_repository.dart';
import 'widgets/login_controls.dart';

/// Username/password sign-in against mizan_go_server, as designed in
/// `design/login/v3`: a themed hero (time of day or an admin's event), the
/// date row, the admin's banners and the form, which never changes.
///
/// While a saved session is [AuthStatus.locked], the form becomes a Face ID
/// / fingerprint button, with the password as the other way in.
class LoginPage extends StatefulWidget {
  const LoginPage({
    super.key,
    required this.session,
    this.screen,
    this.calendar,
  });

  final AuthSession session;

  /// Where the admin's themes and banners come from.
  final LoginScreenRepository? screen;

  /// Today's Hijri date (myQuran calendar).
  final HijriCalendar? calendar;

  /// Preview an illustration without the server:
  /// `--dart-define=MIZAN_LOGIN_ART=ramadan`.
  static final LoginArt? _forcedArt = LoginArt.byName(
    const String.fromEnvironment('MIZAN_LOGIN_ART'),
  );

  /// Google sign-in is hidden for now; flip to bring its button back.
  static const _showGoogle = false;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  late final _screen = widget.screen ?? LoginScreenRepository();
  late final _calendar = widget.calendar ?? HijriCalendar();
  LoginScreenConfig _config = LoginScreenConfig.empty;

  /// From the calendar API, for [_hijriKey]; `null` = the app's own sum.
  String? _hijri;
  String? _hijriKey;
  DateTime _now = DateTime.now();
  Timer? _clock;
  String? _version;
  bool _busy = false;
  bool _usePassword = false;
  String? _error;

  /// The ways in, from the server's deploy settings: the username and
  /// password form, the bank's portal, or both.
  LoginOptions _options = LoginOptions.fallback;

  /// The biometric button instead of the form: a saved session on a phone
  /// with Face ID / fingerprint, unless the person chose the password.
  bool get _locked =>
      widget.session.status == AuthStatus.locked &&
      widget.session.unlockWith != null &&
      !_usePassword;

  @override
  void initState() {
    super.initState();
    // The greeting follows the clock while the screen stays open
    _clock = Timer.periodic(const Duration(minutes: 1), (_) {
      setState(() => _now = DateTime.now());
      _loadHijri();
    });
    _loadScreen();
    widget.session.loginOptions().then((options) {
      if (mounted) setState(() => _options = options);
    });
    PackageInfo.fromPlatform()
        .then((info) {
          if (mounted) setState(() => _version = info.version);
        })
        .catchError((Object _) {});
  }

  @override
  void dispose() {
    _clock?.cancel();
    super.dispose();
  }

  Future<void> _loadScreen() async {
    final cached = await _screen.cached();
    if (mounted) setState(() => _config = cached);
    await _loadHijri();
    final fresh = await _screen.fetch();
    if (fresh != null && mounted) setState(() => _config = fresh);
    await _loadHijri();
  }

  /// Once per day and correction: the saved answer first, then the API.
  Future<void> _loadHijri() async {
    final day = DateTime(_now.year, _now.month, _now.day);
    final offset = _config.hijriOffset;
    final key = '$day|$offset';
    if (_hijriKey == key) return;
    _hijriKey = key;
    final saved = await _calendar.cached(day, offset);
    if (mounted && _hijriKey == key) setState(() => _hijri = saved);
    final fresh = await _calendar.fetch(day, offset);
    if (fresh != null && mounted && _hijriKey == key) {
      setState(() => _hijri = fresh);
    }
  }

  Future<void> _unlock() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.session.unlock();
    } on AuthException catch (error) {
      if (mounted) setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// The bank's portal or Google through the Keycloak page in the browser.
  /// Someone not registered comes back with a locked account and fills in
  /// their profile next.
  Future<void> _signInWith(String idp) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.session.signInWith(idp);
    } on AuthException catch (error) {
      if (mounted) setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// The bank's own sign-in, named after its provider on the server.
  String get _bankName =>
      _options.portal?.name ??
      _options.providers.where((p) => p.alias != 'google').firstOrNull?.name ??
      'Mega Syariah';

  /// Username and password in a sheet over the screen, so the greeting
  /// behind stays put while the keyboard is up.
  Future<void> _openCredentials(LoginLook look) {
    setState(() => _error = null);
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      builder: (_) => _CredentialsSheet(
        title: context.l10n.loginSheetTitle(_bankName),
        accent: look.accent,
        form: _options.form,
        signIn: (username, password, code, form) =>
            widget.session.signIn(username, password, code: code, form: form),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final look = _config.lookAt(
      _now,
      forceArt: LoginPage._forcedArt,
      hijri: _hijri,
      strings: context.l10n,
    );
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: look.isDark
          ? SystemUiOverlayStyle.light
          : SystemUiOverlayStyle.dark,
      child: Scaffold(
        backgroundColor: AppColors.surface,
        // The credentials sheet rises over the keyboard; the screen doesn't
        resizeToAvoidBottomInset: false,
        body: LayoutBuilder(
          builder: (context, box) {
            // On its side the hero sits left of the form; stacked, the
            // form would start below the fold
            if (box.maxWidth > box.maxHeight * 1.2 &&
                box.maxWidth >= Breakpoints.landscape) {
              return _landscape(look, box.biggest);
            }
            final metrics = LoginMetrics.of(
              box.biggest,
              MediaQuery.of(context),
            );
            // The illustration fills the screen and the buttons sit on a
            // white panel at the bottom, so no empty white is left between;
            // scrolls when large text needs more room
            return Stack(
              children: [
                Positioned.fill(child: LoginHeroArt(look: look)),
                SingleChildScrollView(
                  child: ConstrainedBox(
                    constraints: BoxConstraints(minHeight: box.maxHeight),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Padding(
                          padding: const EdgeInsets.only(bottom: 24),
                          child: _Hero(look: look, now: _now, metrics: metrics),
                        ),
                        LoginPanel(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              _Centered(
                                metrics: metrics,
                                child: _form(look, metrics),
                              ),
                              _Centered(
                                metrics: metrics,
                                child: Padding(
                                  padding: EdgeInsets.only(
                                    bottom: MediaQuery.paddingOf(context)
                                        .bottom,
                                  ),
                                  child: _footer(),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _landscape(LoginLook look, Size size) {
    final pane = Size(size.width / 2, size.height);
    final metrics = LoginMetrics.of(pane, MediaQuery.of(context));
    final padding = MediaQuery.paddingOf(context);
    return Row(
      children: [
        Expanded(
          child: _Hero(
            look: look,
            now: _now,
            metrics: metrics,
            // Banners only where they fit next to the form
            banners: size.height >= Breakpoints.short,
            fill: true,
          ),
        ),
        Expanded(
          child: Center(
            child: SingleChildScrollView(
              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
              padding: EdgeInsets.only(
                top: padding.top + 8,
                bottom: padding.bottom + 8,
                right: padding.right,
              ),
              child: _Centered(
                metrics: metrics,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [_form(look, metrics), _footer()],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _footer() => Padding(
    padding: const EdgeInsets.only(top: 16, bottom: 16),
    child: Column(
      children: [
        TextButton.icon(
          key: const ValueKey('login-language'),
          onPressed: _busy ? null : () => askLanguage(context),
          icon: const Icon(Icons.translate_rounded, size: 18),
          label: Text(context.l10n.languageName),
          style: TextButton.styleFrom(
            foregroundColor: AppColors.navy,
            textStyle: const TextStyle(
              fontFamily: AppText.fontFamily,
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        TextButton(
          key: const ValueKey('login-privacy'),
          onPressed: _busy ? null : () => openPrivacyPolicy(context),
          style: TextButton.styleFrom(
            foregroundColor: AppColors.inkMuted,
            visualDensity: VisualDensity.compact,
            textStyle: const TextStyle(
              fontFamily: AppText.fontFamily,
              fontSize: 13,
              fontWeight: FontWeight.w600,
            ),
          ),
          child: Text(context.l10n.privacyTitle),
        ),
        Text(
          [
            context.l10n.loginNeedHelp,
            if (_version != null) 'v$_version',
          ].join('  ·  '),
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontFamily: AppText.fontFamily,
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: AppColors.placeholder,
          ),
        ),
      ],
    ),
  );

  Widget _form(LoginLook look, LoginMetrics metrics) {
    final error = _error;
    final notice = error == null
        ? null
        : Padding(
            padding: const EdgeInsets.only(bottom: 16),
            child: LoginNotice(error),
          );
    if (_locked) {
      final kind = widget.session.unlockWith ?? BiometricKind.other;
      final name = widget.session.savedName;
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(height: metrics.formGap),
          Text(
            name == null
                ? context.l10n.loginWelcomeBack
                : context.l10n.loginWelcomeBackName(name),
            style: const TextStyle(
              fontFamily: AppText.fontFamily,
              fontSize: 20,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.3,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            context.l10n.loginTapToUseBiometric(kind.label),
            style: const TextStyle(
              fontFamily: AppText.fontFamily,
              fontSize: 14,
              color: AppColors.inkMuted,
            ),
          ),
          const SizedBox(height: 20),
          ?notice,
          LoginButton(
            text: context.l10n.loginWithBiometric(kind.label),
            icon: kind == BiometricKind.face
                ? Icons.face_retouching_natural_rounded
                : Icons.fingerprint_rounded,
            accent: look.accent,
            busy: _busy,
            onPressed: _unlock,
          ),
          const SizedBox(height: 8),
          TextButton(
            onPressed: _busy
                ? null
                : () => setState(() {
                    _usePassword = true;
                    _error = null;
                  }),
            child: Text(
              _options.password
                  ? context.l10n.loginUsePassword
                  : context.l10n.loginOtherWay,
              style: const TextStyle(
                fontFamily: AppText.fontFamily,
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppColors.navy,
              ),
            ),
          ),
        ],
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SizedBox(height: metrics.formGap),
        ?notice,
        if (_options.password)
          LoginButton(
            key: const ValueKey('bank-sign-in'),
            // Next to the portal it says which of the two it is
            text: _options.portal == null
                ? context.l10n.loginContinueWith(_bankName)
                : context.l10n.loginWithPassword,
            accent: look.accent,
            onPressed: _busy ? () {} : () => _openCredentials(look),
          ),
        if (_options.portal case final portal?)
          if (_options.password) ...[
            const SizedBox(height: 12),
            _OutlinedSignIn(
              key: const ValueKey('portal-sign-in'),
              text: context.l10n.loginWithPortal(portal.name),
              icon: Icons.open_in_new_rounded,
              onPressed: _busy ? null : () => _signInWith(portal.alias),
            ),
          ] else
            LoginButton(
              key: const ValueKey('portal-sign-in'),
              text: context.l10n.loginWithPortal(portal.name),
              icon: Icons.open_in_new_rounded,
              accent: look.accent,
              busy: _busy,
              onPressed: () => _signInWith(portal.alias),
            ),
        for (final p in _options.providers.where(
          (p) => LoginPage._showGoogle && p.alias == 'google',
        )) ...[
          const SizedBox(height: 12),
          _OutlinedSignIn(
            key: const ValueKey('google-sign-in'),
            text: context.l10n.loginContinueWith(p.name),
            icon: Icons.account_circle_outlined,
            onPressed: _busy ? null : () => _signInWith(p.alias),
          ),
        ],
        if (widget.session.status == AuthStatus.locked &&
            widget.session.unlockWith != null) ...[
          const SizedBox(height: 8),
          TextButton.icon(
            onPressed: _busy
                ? null
                : () => setState(() {
                    _usePassword = false;
                    _error = null;
                  }),
            icon: const Icon(Icons.fingerprint_rounded, color: AppColors.navy),
            label: Text(
              context.l10n.biometricUse(
                (widget.session.unlockWith ?? BiometricKind.other).label,
              ),
              style: const TextStyle(
                fontFamily: AppText.fontFamily,
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppColors.navy,
              ),
            ),
          ),
        ],
      ],
    );
  }
}

/// Sizes of the screen, from the 393 × 852 design, adjusted to the phone:
/// smaller type and gaps on short or narrow phones, a centred column on
/// tablets and in landscape.
class LoginMetrics {
  const LoginMetrics({
    required this.contentWidth,
    required this.gutter,
    required this.headlineSize,
    required this.topGap,
    required this.headlineGap,
    required this.sectionGap,
    required this.formGap,
    required this.buttonGap,
  });

  factory LoginMetrics.of(Size size, MediaQueryData media) {
    const designWidth = 393.0;
    const maxContent = 460.0;
    final short = size.height < 720;
    final tiny = size.height < 640;
    final contentWidth = size.width.clamp(0.0, maxContent);
    final scale = (contentWidth / designWidth).clamp(0.82, 1.1);
    return LoginMetrics(
      contentWidth: contentWidth,
      gutter: size.width < 360 ? 20 : 24,
      headlineSize: 64 * scale * (tiny ? 0.78 : (short ? 0.88 : 1)),
      // Tall screens (tablets) give the hero more room instead of leaving
      // the space empty under the form
      topGap: tiny ? 8 : 14 + ((size.height - 900) * 0.3).clamp(0.0, 160.0),
      headlineGap: tiny ? 16 : (short ? 24 : 32),
      sectionGap: tiny ? 14 : 20,
      formGap: tiny ? 16 : (short ? 20 : 28),
      buttonGap: tiny ? 14 : 20,
    );
  }

  final double contentWidth;
  final double gutter;
  final double headlineSize;
  final double topGap;
  final double headlineGap;
  final double sectionGap;
  final double formGap;
  final double buttonGap;
}

class _Centered extends StatelessWidget {
  const _Centered({required this.metrics, required this.child});

  final LoginMetrics metrics;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SizedBox(
        width: metrics.contentWidth,
        child: Padding(
          padding: EdgeInsets.symmetric(horizontal: metrics.gutter),
          child: child,
        ),
      ),
    );
  }
}

/// The colored top: logo, greeting, message, date row and banners. The
/// color ends halfway down the banner, as in the design.
class _Hero extends StatelessWidget {
  const _Hero({
    required this.look,
    required this.now,
    required this.metrics,
    this.banners = true,
    this.fill = false,
  });

  final LoginLook look;
  final DateTime now;
  final LoginMetrics metrics;
  final bool banners;

  /// Colors the whole height and centers the content, beside the form in
  /// landscape, instead of ending halfway down the banner.
  final bool fill;

  @override
  Widget build(BuildContext context) {
    final ink = look.ink;
    final labelStyle = TextStyle(
      fontFamily: AppText.fontFamily,
      fontSize: 11,
      fontWeight: FontWeight.w700,
      letterSpacing: 1.1,
      color: ink.withValues(alpha: 0.6),
    );
    final valueStyle = TextStyle(
      fontFamily: AppText.fontFamily,
      fontSize: 15,
      fontWeight: FontWeight.w600,
      color: ink,
    );
    final padding = MediaQuery.paddingOf(context);
    final content = _Centered(
      metrics: metrics,
      child: Padding(
        padding: fill
            ? EdgeInsets.only(
                top: padding.top + 16,
                bottom: padding.bottom + 16,
                left: padding.left,
              )
            : EdgeInsets.only(top: padding.top + metrics.topGap),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                MizanLogo(height: 20, color: ink),
                const SizedBox(width: 9),
                Text(
                  'MIZAN',
                  style: TextStyle(
                    fontFamily: AppText.fontFamily,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 2.5,
                    color: ink,
                  ),
                ),
              ],
            ),
            SizedBox(height: metrics.headlineGap),
            Semantics(
              header: true,
              child: Text(
                look.headline,
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                textScaler: MediaQuery.textScalerOf(context)
                    .clamp(maxScaleFactor: 1.15),
                style: TextStyle(
                  fontFamily: AppText.fontFamily,
                  fontSize: metrics.headlineSize,
                  fontWeight: FontWeight.w700,
                  height: 0.94,
                  letterSpacing: -metrics.headlineSize * 0.047,
                  color: ink,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              look.message,
              style: TextStyle(
                fontFamily: AppText.fontFamily,
                fontSize: 16,
                fontWeight: FontWeight.w500,
                height: 1.35,
                color: ink.withValues(alpha: 0.85),
              ),
            ),
            SizedBox(height: metrics.sectionGap),
            Divider(height: 1, thickness: 1, color: ink.withValues(alpha: 0.2)),
            const SizedBox(height: 13),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: _DateColumn(
                    label: context.l10n.loginToday,
                    value: formatDayDate(now),
                    labelStyle: labelStyle,
                    valueStyle: valueStyle,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _DateColumn(
                    label: look.dateLabel,
                    value: look.dateValue,
                    labelStyle: labelStyle,
                    valueStyle: valueStyle,
                  ),
                ),
              ],
            ),
            if (banners) ...[
              SizedBox(height: metrics.sectionGap + 4),
              LoginBanners(banners: look.banners),
            ],
          ],
        ),
      ),
    );
    if (fill) {
      return Stack(
        children: [
          Positioned.fill(child: LoginHeroArt(look: look)),
          Center(child: SingleChildScrollView(child: content)),
        ],
      );
    }
    // Standing: the page paints the illustration behind the whole screen
    return content;
  }
}

class _DateColumn extends StatelessWidget {
  const _DateColumn({
    required this.label,
    required this.value,
    required this.labelStyle,
    required this.valueStyle,
  });

  final String label;
  final String value;
  final TextStyle labelStyle;
  final TextStyle valueStyle;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: labelStyle, maxLines: 1),
        const SizedBox(height: 3),
        Text(value, style: valueStyle, maxLines: 2),
      ],
    );
  }
}

/// Username and password for the bank's sign-in. Closes once signed in;
/// a failed sign-in shows above the button.
class _CredentialsSheet extends StatefulWidget {
  const _CredentialsSheet({
    required this.title,
    required this.accent,
    required this.form,
    required this.signIn,
  });

  final String title;
  final Color accent;

  /// Through the bank it asks the NIP, and the password and/or the
  /// authenticator code its login version needs.
  final LoginForm form;
  final Future<void> Function(
    String username,
    String password,
    String code,
    LoginForm form,
  )
  signIn;

  @override
  State<_CredentialsSheet> createState() => _CredentialsSheetState();
}

class _CredentialsSheetState extends State<_CredentialsSheet> {
  final _username = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  bool _submitted = false;

  LoginForm get _form => widget.form;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _username.addListener(_onEdited);
    _password.addListener(_onEdited);
    _code.addListener(_onEdited);
  }

  @override
  void dispose() {
    _username.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  void _onEdited() {
    if (_submitted) setState(() {});
  }

  String? get _usernameError => _username.text.trim().isNotEmpty
      ? null
      : _form.accounts
      ? context.l10n.loginNipOrUsernameMissing
      : _form.viaBank
      ? context.l10n.loginNipMissing
      : context.l10n.loginUsernameMissing;

  String? get _passwordError => !_form.password || _password.text.isNotEmpty
      ? null
      : context.l10n.loginPasswordMissing;

  String? get _codeError => !_form.needsCode || _code.text.trim().isNotEmpty
      ? null
      : context.l10n.loginCodeMissing;

  Future<void> _submit() async {
    if (_busy) return;
    setState(() {
      _submitted = true;
      _error = null;
    });
    if (_usernameError != null ||
        _passwordError != null ||
        _codeError != null) {
      return;
    }
    setState(() => _busy = true);
    try {
      await widget.signIn(_username.text, _password.text, _code.text, _form);
      if (mounted) Navigator.of(context).pop();
    } on AuthException catch (error) {
      if (mounted) setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = context.l10n;
    final error = _error;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 412),
            child: AutofillGroup(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    widget.title,
                    style: const TextStyle(
                      fontFamily: AppText.fontFamily,
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                      letterSpacing: -0.4,
                      color: AppColors.navy,
                    ),
                  ),
                  const SizedBox(height: 20),
                  LoginField(
                    label: _form.accounts
                        ? t.loginNipOrUsername
                        : _form.viaBank
                        ? t.loginNip
                        : t.loginUsername,
                    controller: _username,
                    placeholder: _form.accounts
                        ? t.loginNipOrUsernameHint
                        : _form.viaBank
                        ? t.loginNipHint
                        : t.loginUsernameHint,
                    enabled: !_busy,
                    autofillHints: const [AutofillHints.username],
                    error: _submitted ? _usernameError : null,
                  ),
                  if (_form.showsPassword) ...[
                    const SizedBox(height: 12),
                    LoginField(
                      label: t.loginPassword,
                      controller: _password,
                      placeholder: t.loginPasswordHint,
                      password: true,
                      enabled: !_busy,
                      textInputAction: _form.code
                          ? TextInputAction.next
                          : TextInputAction.done,
                      onSubmitted: _form.code ? null : (_) => _submit(),
                      autofillHints: const [AutofillHints.password],
                      error: _submitted ? _passwordError : null,
                    ),
                  ],
                  if (_form.code) ...[
                    const SizedBox(height: 12),
                    LoginField(
                      label: t.loginCode,
                      controller: _code,
                      placeholder: t.loginCodeHint,
                      enabled: !_busy,
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.done,
                      onSubmitted: (_) => _submit(),
                      autofillHints: const [AutofillHints.oneTimeCode],
                      error: _submitted ? _codeError : null,
                    ),
                  ],
                  const SizedBox(height: 20),
                  if (error != null) ...[
                    LoginNotice(error),
                    const SizedBox(height: 16),
                  ],
                  LoginButton(
                    text: t.loginButton,
                    accent: widget.accent,
                    busy: _busy,
                    onPressed: _submit,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// A second way in under the main button: the bank's portal or Google.
class _OutlinedSignIn extends StatelessWidget {
  const _OutlinedSignIn({
    super.key,
    required this.text,
    required this.icon,
    required this.onPressed,
  });

  final String text;
  final IconData icon;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton.icon(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(52),
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.ink,
        side: const BorderSide(color: AppColors.fieldBorder),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      onPressed: onPressed,
      icon: Icon(icon),
      label: Text(
        text,
        textAlign: TextAlign.center,
        style: const TextStyle(
          fontFamily: AppText.fontFamily,
          fontSize: 15,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}
