import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:rive/rive.dart' show Fit;

import '../../../../core/layout/responsive.dart';
import '../../../../core/rive/mizan_rive.dart';
import '../../../../core/rive/rive_artboard.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_theme.dart';
import '../../data/race_repository.dart';
import '../../domain/race_models.dart';
import '../race_rive_binding.dart';
import '../../../../core/l10n/l10n.dart';

/// Full-screen "Intro Top 3" animation shown before the race dashboard.
///
/// It covers the screen from its first frame (plain navy while the Rive file
/// and data load), closes by itself when the animation ends or when tapped,
/// and closes right away if the Rive file can't be loaded.
class RaceIntroOverlay extends StatefulWidget {
  const RaceIntroOverlay({
    super.key,
    required this.repository,
    required this.onDone,
  });

  final RaceRepository repository;
  final VoidCallback onDone;

  /// Length of the "IntroTop3" animation in the Rive file.
  static const duration = Duration(milliseconds: 5600);

  @override
  State<RaceIntroOverlay> createState() => _RaceIntroOverlayState();
}

class _RaceIntroOverlayState extends State<RaceIntroOverlay> {
  RaceBoard? _board;
  Timer? _timer;
  bool _closing = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final (_, board) = await (
        MizanRive.file(RiveAssets.introTop3),
        widget.repository.watchBoard(const RaceQuery()).first,
      ).wait;
      if (!mounted) return;
      setState(() => _board = board);
      _timer = Timer(RaceIntroOverlay.duration, _close);
    } catch (_) {
      _close();
    }
  }

  void _close() {
    if (_closing || !mounted) return;
    setState(() => _closing = true);
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final board = _board;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: AnimatedOpacity(
        opacity: _closing ? 0 : 1,
        duration: const Duration(milliseconds: 280),
        onEnd: () {
          if (_closing) widget.onDone();
        },
        child: Material(
          color: AppColors.navy,
          child: Semantics(
            label: context.l10n.raceIntroLabel,
            button: true,
            child: GestureDetector(
              onTap: _close,
              behavior: HitTestBehavior.opaque,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  if (board != null)
                    RiveArtboard(
                      asset: RiveAssets.introTop3,
                      // The artboard is phone-shaped: cover crops it badly
                      // on a tablet, so show all of it on the navy instead
                      fit: isWideScreen(context) ? Fit.contain : Fit.cover,
                      data: board,
                      bind: (vm) => bindLeaderboard(vm, board),
                    ),
                  Positioned(
                    right: 20,
                    bottom: 16 + MediaQuery.paddingOf(context).bottom,
                    child: Text(
                      context.l10n.raceTapToSkip,
                      style: AppText.caption.copyWith(
                        color: AppColors.onDarkMuted,
                      ),
                    ),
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
