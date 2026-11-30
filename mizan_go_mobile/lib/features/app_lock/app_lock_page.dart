import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/app_gate/app_gate.dart';
import '../../core/l10n/l10n.dart';
import '../../core/layout/responsive.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/mizan_logo.dart';
import '../auth/login_page.dart' show LoginMetrics;
import '../auth/login_screen/login_hero_art.dart';
import '../auth/login_screen/login_look.dart';
import '../auth/login_screen/login_screen_repository.dart';
import '../auth/widgets/login_controls.dart';

/// Full screen shown instead of the app while it is in maintenance or this
/// version must be updated. Nothing behind it can be reached. It wears the
/// login screen's look for the moment (time of day or the admin's event),
/// from the last login screen the app saved.
class AppLockPage extends StatefulWidget {
  const AppLockPage({super.key, required this.gate, this.screen});

  final AppGate gate;

  /// Defaults to the saved login screen; tests pass their own.
  final LoginScreenRepository? screen;

  @override
  State<AppLockPage> createState() => _AppLockPageState();
}

class _AppLockPageState extends State<AppLockPage> {
  late final _screen = widget.screen ?? LoginScreenRepository();
  LoginScreenConfig _config = LoginScreenConfig.empty;
  DateTime _now = DateTime.now();
  Timer? _clock;

  @override
  void initState() {
    super.initState();
    // Only the saved one: the server may be down for maintenance
    _screen.cached().then((config) {
      if (mounted) setState(() => _config = config);
    });
    _clock = Timer.periodic(const Duration(minutes: 1), (_) {
      setState(() => _now = DateTime.now());
    });
  }

  @override
  void dispose() {
    _clock?.cancel();
    super.dispose();
  }

  Future<void> _openStore(Uri url) async {
    var opened = false;
    try {
      opened = await launchUrl(url, mode: LaunchMode.externalApplication);
    } catch (error) {
      debugPrint('Store not opened: $error');
    }
    if (!opened && mounted) {
      ScaffoldMessenger.maybeOf(context)
        ?..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(content: Text(context.l10n.lockStoreNotOpened)),
        );
    }
  }

  @override
  Widget build(BuildContext context) {
    final look = _config.lookAt(_now, strings: context.l10n);
    return ListenableBuilder(
      listenable: widget.gate,
      builder: (context, _) => AnnotatedRegion<SystemUiOverlayStyle>(
        value: look.isDark
            ? SystemUiOverlayStyle.light
            : SystemUiOverlayStyle.dark,
        child: Scaffold(
          backgroundColor: AppColors.surface,
          body: LayoutBuilder(
            builder: (context, box) {
              final wide =
                  box.maxWidth > box.maxHeight * 1.2 &&
                  box.maxWidth >= Breakpoints.landscape;
              final metrics = LoginMetrics.of(
                wide ? Size(box.maxWidth / 2, box.maxHeight) : box.biggest,
                MediaQuery.of(context),
              );
              final hero = _LockHero(
                look: look,
                lock: _lockOf(context, look),
                metrics: metrics,
                fill: wide,
              );
              final actions = _Centered(
                metrics: metrics,
                child: _actions(look, metrics),
              );
              if (wide) {
                return Row(
                  children: [
                    Expanded(child: hero),
                    Expanded(
                      child: Center(
                        child: SingleChildScrollView(child: actions),
                      ),
                    ),
                  ],
                );
              }
              // The illustration fills the screen; the buttons sit on a
              // white panel at the bottom, as on the login screen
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
                          hero,
                          LoginPanel(
                            child: Padding(
                              padding: EdgeInsets.only(
                                bottom:
                                    MediaQuery.paddingOf(context).bottom + 8,
                              ),
                              child: actions,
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
      ),
    );
  }

  /// What the hero says for this lock.
  _Lock _lockOf(BuildContext context, LoginLook look) {
    final t = context.l10n;
    final status = widget.gate.status;
    if (status.reason == AppLockReason.updateRequired) {
      final minimum = status.minVersion;
      return _Lock(
        label: t.lockUpdateTitle,
        headline: t.lockUpdateHeadline,
        message: status.updateMessage ?? t.lockUpdateMessage,
        left: (
          t.lockYourVersion,
          status.currentVersion ?? widget.gate.version ?? t.lockOlderVersion,
        ),
        right: minimum == null
            ? (t.loginToday, formatDayDate(_now))
            : (t.lockNeededVersion, t.lockNeededValue(minimum)),
      );
    }
    final endsAt = status.maintenanceEndsAt;
    return _Lock(
      label: t.lockMaintenanceTitle,
      headline: t.lockMaintenanceHeadline,
      message: status.maintenanceMessage ?? t.lockMaintenanceMessage,
      left: endsAt == null
          ? (t.loginToday, formatDayDate(_now))
          : (t.lockBackAroundLabel, formatWib(endsAt, withDay: true)),
      right: endsAt == null
          ? (look.dateLabel, look.dateValue)
          : (t.loginToday, formatDayDate(_now)),
    );
  }

  Widget _actions(LoginLook look, LoginMetrics metrics) {
    final t = context.l10n;
    final gate = widget.gate;
    final status = gate.status;
    final update = status.reason == AppLockReason.updateRequired;
    final store = status.storeUrl;
    return Padding(
      padding: EdgeInsets.only(top: metrics.formGap, bottom: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (update && store != null)
            LoginButton(
              text: t.lockUpdateNow,
              accent: look.accent,
              icon: Icons.system_update_rounded,
              onPressed: () => _openStore(store),
            )
          else
            LoginButton(
              text: t.commonTryAgain,
              accent: look.accent,
              icon: Icons.refresh_rounded,
              busy: gate.checking,
              onPressed: gate.check,
            ),
          if (update) ...[
            const SizedBox(height: 8),
            TextButton(
              onPressed: gate.checking ? null : gate.check,
              style: TextButton.styleFrom(
                foregroundColor: AppColors.navy,
                minimumSize: const Size.fromHeight(48),
                textStyle: const TextStyle(
                  fontFamily: AppText.fontFamily,
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
              child: Text(t.lockAlreadyUpdated),
            ),
          ],
          if (gate.version case final version?) ...[
            const SizedBox(height: 12),
            Text(
              'MIZAN v$version',
              textAlign: TextAlign.center,
              style: AppText.caption.copyWith(color: AppColors.inkFaint),
            ),
          ],
        ],
      ),
    );
  }
}

typedef _Info = (String label, String value);

class _Lock {
  const _Lock({
    required this.label,
    required this.headline,
    required this.message,
    required this.left,
    required this.right,
  });

  final String label;
  final String headline;
  final String message;
  final _Info left;
  final _Info right;
}

class _Centered extends StatelessWidget {
  const _Centered({required this.metrics, required this.child});

  final LoginMetrics metrics;
  final Widget child;

  @override
  Widget build(BuildContext context) => Center(
    child: SizedBox(
      width: metrics.contentWidth,
      child: Padding(
        padding: EdgeInsets.symmetric(horizontal: metrics.gutter),
        child: child,
      ),
    ),
  );
}

/// The login screen's colored top, saying why the app is closed.
class _LockHero extends StatelessWidget {
  const _LockHero({
    required this.look,
    required this.lock,
    required this.metrics,
    required this.fill,
  });

  final LoginLook look;
  final _Lock lock;
  final LoginMetrics metrics;

  /// The whole height beside the buttons, on wide screens.
  final bool fill;

  @override
  Widget build(BuildContext context) {
    final ink = look.ink;
    final padding = MediaQuery.paddingOf(context);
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
    Widget info(_Info item) => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(item.$1, style: labelStyle, maxLines: 1),
        const SizedBox(height: 3),
        Text(item.$2, style: valueStyle, maxLines: 2),
      ],
    );
    final content = _Centered(
      metrics: metrics,
      child: Padding(
        padding: EdgeInsets.only(
          top: padding.top + (fill ? 16 : metrics.topGap),
          bottom: fill ? padding.bottom + 16 : 32,
          left: fill ? padding.left : 0,
        ),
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
            SizedBox(height: metrics.headlineGap + 24),
            Text(lock.label.toUpperCase(), style: labelStyle),
            const SizedBox(height: 10),
            Semantics(
              header: true,
              label: lock.label,
              child: Text(
                lock.headline,
                maxLines: 3,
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
              lock.message,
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
                Expanded(child: info(lock.left)),
                const SizedBox(width: 12),
                Expanded(child: info(lock.right)),
              ],
            ),
          ],
        ),
      ),
    );
    if (!fill) return content;
    return Stack(
      children: [
        Positioned.fill(child: LoginHeroArt(look: look)),
        Center(child: SingleChildScrollView(child: content)),
      ],
    );
  }
}

/// Asks whether to update to the latest version; "Later" is remembered for that version.
Future<void> showUpdateOffer(BuildContext context, AppGate gate) async {
  final status = gate.status;
  final store = status.storeUrl;
  if (store == null) return;
  final update = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(
        context.l10n.updateOfferTitle('${status.latestVersion}'),
        style: AppText.title,
      ),
      content: Text(
        status.updateMessage ?? context.l10n.updateOfferMessage,
        style: AppText.body,
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context, false),
          child: Text(context.l10n.commonLater),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(context, true),
          child: Text(context.l10n.updateOfferButton),
        ),
      ],
    ),
  );
  if (update == true) {
    await launchUrl(store, mode: LaunchMode.externalApplication);
  } else {
    await gate.skipUpdate();
  }
}
