import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/l10n/l10n.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';

/// The tabs the tutorial walks through, in the order "from the start" takes.
enum TutorialSection { home, race, profile }

/// The cards the tutorial points at. Each tab puts its keys on its own
/// cards; a card that isn't on screen (not loaded, not for this person) is
/// passed over.
class TutorialKeys {
  final homePrayer = GlobalKey(debugLabel: 'tutorial home prayer');
  final homeRace = GlobalKey(debugLabel: 'tutorial home race');
  final homeHelp = GlobalKey(debugLabel: 'tutorial home help');
  final raceControls = GlobalKey(debugLabel: 'tutorial race controls');
  final raceArt = GlobalKey(debugLabel: 'tutorial race podium');
  final raceSearch = GlobalKey(debugLabel: 'tutorial race search');
  final profileCard = GlobalKey(debugLabel: 'tutorial profile card');
  final profileWorkstation = GlobalKey(debugLabel: 'tutorial workstation');
  final profileSettings = GlobalKey(debugLabel: 'tutorial profile settings');
}

/// Whether this phone has seen the tutorial; it plays once after installing,
/// then only from My Profile.
abstract final class TutorialSeen {
  static const _key = 'tutorial.home.seen';

  static Future<bool> get() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      return prefs.getBool(_key) ?? false;
    } catch (_) {
      // Unreadable storage: don't keep showing it
      return true;
    }
  }

  static Future<void> set() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setBool(_key, true);
    } catch (error) {
      debugPrint('Tutorial not saved as seen: $error');
    }
  }
}

class TutorialStep {
  const TutorialStep(
    this.section,
    this.target,
    this.image,
    this.title,
    this.body,
  );

  final TutorialSection section;
  final GlobalKey target;
  final String image;
  final String title;
  final String body;
}

String tutorialSectionName(AppLocalizations t, TutorialSection s) =>
    switch (s) {
      TutorialSection.home => t.navHome,
      TutorialSection.race => t.navRace,
      TutorialSection.profile => t.navProfile,
    };

/// The steps of [sections], in tab order. [adzan] adds the adzan to the
/// prayer step, for religions that have it.
List<TutorialStep> tutorialSteps(
  AppLocalizations t,
  TutorialKeys k, {
  required Set<TutorialSection> sections,
  required bool adzan,
}) {
  const dir = 'assets/images/tutorial';
  return [
    if (sections.contains(TutorialSection.home)) ...[
      TutorialStep(
        TutorialSection.home,
        k.homePrayer,
        '$dir/home_prayer.png',
        t.tutorialPrayerTitle,
        adzan
            ? '${t.tutorialPrayerBody} ${t.tutorialPrayerAdzan}'
            : t.tutorialPrayerBody,
      ),
      TutorialStep(
        TutorialSection.home,
        k.homeRace,
        '$dir/home_race.png',
        t.tutorialRaceTitle,
        t.tutorialRaceBody,
      ),
      TutorialStep(
        TutorialSection.home,
        k.homeHelp,
        '$dir/home_help.png',
        t.tutorialHelpTitle,
        t.tutorialHelpBody,
      ),
    ],
    if (sections.contains(TutorialSection.race)) ...[
      TutorialStep(
        TutorialSection.race,
        k.raceControls,
        '$dir/race_controls.png',
        t.tutorialRaceControlsTitle,
        t.tutorialRaceControlsBody,
      ),
      TutorialStep(
        TutorialSection.race,
        k.raceArt,
        '$dir/home_race.png',
        t.tutorialRacePodiumTitle,
        t.tutorialRacePodiumBody,
      ),
      TutorialStep(
        TutorialSection.race,
        k.raceSearch,
        '$dir/race_search.png',
        t.tutorialRaceSearchTitle,
        t.tutorialRaceSearchBody,
      ),
    ],
    if (sections.contains(TutorialSection.profile)) ...[
      TutorialStep(
        TutorialSection.profile,
        k.profileCard,
        '$dir/profile_card.png',
        t.tutorialProfileCardTitle,
        t.tutorialProfileCardBody,
      ),
      TutorialStep(
        TutorialSection.profile,
        k.profileWorkstation,
        '$dir/profile_workstation.png',
        t.tutorialWorkstationTitle,
        t.tutorialWorkstationBody,
      ),
      TutorialStep(
        TutorialSection.profile,
        k.profileSettings,
        '$dir/profile_settings.png',
        t.tutorialSettingsTitle,
        t.tutorialSettingsBody,
      ),
    ],
  ];
}

/// Asks where to start: everything from the start, or one tab.
Future<Set<TutorialSection>?> askTutorial(BuildContext context) {
  final t = context.l10n;
  Widget option(
    BuildContext context, {
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
    required Set<TutorialSection> value,
  }) => Material(
    type: MaterialType.transparency,
    child: InkWell(
      onTap: () => Navigator.of(context).pop(value),
      child: Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.page,
          vertical: AppSpacing.md,
        ),
        child: Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(AppRadius.md),
              ),
              child: Icon(icon, color: color),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: AppText.subtitle),
                  const SizedBox(height: 2),
                  Text(subtitle, style: AppText.caption),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: AppColors.inkFaint),
          ],
        ),
      ),
    ),
  );

  return showModalBottomSheet<Set<TutorialSection>>(
    context: context,
    isScrollControlled: true,
    constraints: const BoxConstraints(maxWidth: 560),
    builder: (context) => SafeArea(
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.page,
                0,
                AppSpacing.page,
                AppSpacing.sm,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(t.profileTutorial, style: AppText.title),
                  const SizedBox(height: AppSpacing.xs),
                  Text(t.tutorialChooseBody, style: AppText.caption),
                ],
              ),
            ),
            option(
              context,
              icon: Icons.play_circle_outline_rounded,
              color: AppColors.primary,
              title: t.tutorialFromStart,
              subtitle: t.tutorialFromStartBody,
              value: TutorialSection.values.toSet(),
            ),
            const Divider(height: 1, indent: AppSpacing.page),
            option(
              context,
              icon: Icons.home_outlined,
              color: AppColors.teal,
              title: t.navHome,
              subtitle: t.tutorialHomeBody,
              value: {TutorialSection.home},
            ),
            option(
              context,
              icon: Icons.emoji_events_outlined,
              color: AppColors.gold,
              title: t.navRace,
              subtitle: t.tutorialRaceSectionBody,
              value: {TutorialSection.race},
            ),
            option(
              context,
              icon: Icons.person_outline_rounded,
              color: AppColors.navy,
              title: t.navProfile,
              subtitle: t.tutorialProfileSectionBody,
              value: {TutorialSection.profile},
            ),
            const SizedBox(height: AppSpacing.md),
          ],
        ),
      ),
    ),
  );
}

/// Walks through [steps] over the app: the screen dims, the card shows
/// through a lit window and a card with a picture says what it does.
///
/// It sits above the tabs, not on a route of its own, so the tab bar under
/// [passThrough] still takes taps: the shell stops the tour when another
/// tab is picked. [showSection] brings that step's tab up first.
class TutorialLayer extends StatefulWidget {
  const TutorialLayer({
    super.key,
    required this.steps,
    required this.showSection,
    required this.onClose,
    this.passThrough,
  });

  final List<TutorialStep> steps;
  final Future<void> Function(TutorialSection section) showSection;
  final VoidCallback onClose;
  final GlobalKey? passThrough;

  @override
  State<TutorialLayer> createState() => _TutorialLayerState();
}

class _TutorialLayerState extends State<TutorialLayer> {
  var _index = 0;
  Rect? _hole;
  bool _closing = false;

  // Bumped on every step, so a slow scroll from an earlier step can't
  // light up a card after the tour moved on
  var _focusRun = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      for (final s in widget.steps) {
        precacheImage(AssetImage(s.image), context);
      }
      _focus();
    });
  }

  TutorialStep get _step => widget.steps[_index];

  /// Finds the card, scrolling down its tab until it is built when it is
  /// still far below.
  Future<BuildContext?> _find(TutorialStep step) async {
    final key = step.target;
    if (key.currentContext != null) return key.currentContext;
    // The lit window would point at the wrong place while the list moves
    setState(() => _hole = null);
    final anchor = widget.steps
        .where((s) => s.section == step.section)
        .map((s) => s.target.currentContext)
        .firstWhere((c) => c != null, orElse: () => null);
    final position = anchor == null
        ? null
        : Scrollable.maybeOf(anchor)?.position;
    if (position == null) return null;
    while (key.currentContext == null &&
        position.pixels < position.maxScrollExtent) {
      await position.animateTo(
        math.min(
          position.pixels + position.viewportDimension * 0.8,
          position.maxScrollExtent,
        ),
        duration: const Duration(milliseconds: 160),
        curve: Curves.linear,
      );
      await WidgetsBinding.instance.endOfFrame;
      if (!mounted) return null;
    }
    return key.currentContext;
  }

  /// Brings up the step's tab, scrolls its card into view, then lights it
  /// up. A card that isn't there is passed over.
  Future<void> _focus() async {
    final run = ++_focusRun;
    final step = _step;
    final previous = _index > 0 ? widget.steps[_index - 1].section : null;
    if (previous != step.section) {
      setState(() => _hole = null);
      await widget.showSection(step.section);
    }
    if (!mounted || run != _focusRun) return;
    final target = await _find(step);
    if (!mounted || run != _focusRun) return;
    if (target == null || !target.mounted) {
      _next();
      return;
    }
    await Scrollable.ensureVisible(
      target,
      alignment: 0.2,
      duration: const Duration(milliseconds: 320),
      curve: Curves.easeOutCubic,
    );
    if (!mounted || run != _focusRun || !target.mounted) return;
    final box = target.findRenderObject() as RenderBox?;
    final me = context.findRenderObject() as RenderBox?;
    if (box == null || me == null || !box.hasSize || !box.attached) {
      _next();
      return;
    }
    final topLeft = me.globalToLocal(box.localToGlobal(Offset.zero));
    setState(() => _hole = (topLeft & box.size).inflate(6));
  }

  void _next() {
    if (_index == widget.steps.length - 1) {
      _close();
      return;
    }
    setState(() => _index++);
    _focus();
  }

  void _close() {
    if (_closing) return;
    _focusRun++;
    setState(() => _closing = true);
  }

  /// Where the tab bar is, in this layer's coordinates.
  Rect? _passThroughRect() {
    final box =
        widget.passThrough?.currentContext?.findRenderObject() as RenderBox?;
    final me = context.findRenderObject() as RenderBox?;
    if (box == null || me == null || !box.hasSize || !box.attached) {
      return null;
    }
    return me.globalToLocal(box.localToGlobal(Offset.zero)) & box.size;
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);
    final hole = _hole;
    return AnimatedOpacity(
      opacity: _closing ? 0 : 1,
      duration: const Duration(milliseconds: 220),
      onEnd: () {
        if (_closing) widget.onClose();
      },
      child: _PassThrough(
        rect: _passThroughRect,
        child: Material(
          type: MaterialType.transparency,
          child: Stack(
            children: [
              // Taps on the dim area do nothing; the buttons move on
              Positioned.fill(
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: () {},
                  child: TweenAnimationBuilder<Rect?>(
                    tween: RectTween(end: hole ?? Rect.zero),
                    duration: const Duration(milliseconds: 360),
                    curve: Curves.easeOutCubic,
                    builder: (context, rect, _) => CustomPaint(
                      painter: _DimPainter(
                        hole: hole == null ? null : rect,
                        radius: AppRadius.xl + 6,
                      ),
                    ),
                  ),
                ),
              ),
              if (hole != null && !_closing)
                _placeCard(
                  hole: hole,
                  size: size,
                  insets: _insets(size),
                  child: _StepCard(
                    key: ValueKey(_index),
                    step: _step,
                    index: _index,
                    total: widget.steps.length,
                    showSection:
                        widget.steps.map((s) => s.section).toSet().length > 1,
                    imageMaxHeight: size.height * 0.2,
                    onNext: _next,
                    onSkip: _close,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  /// The safe area plus the tab bar, which the card keeps clear of.
  EdgeInsets _insets(Size size) {
    final padding = MediaQuery.paddingOf(context);
    final nav = _passThroughRect();
    if (nav == null) return padding;
    return EdgeInsets.fromLTRB(
      nav.right < size.width / 2
          ? math.max(padding.left, nav.right)
          : padding.left,
      padding.top,
      padding.right,
      nav.top > size.height / 2
          ? math.max(padding.bottom, size.height - nav.top)
          : padding.bottom,
    );
  }

  /// Beside the lit card when there is room (tablets, phones on their
  /// side), else above or below it, wherever there is more space. The card
  /// scrolls when the space is short.
  Widget _placeCard({
    required Rect hole,
    required Size size,
    required EdgeInsets insets,
    required Widget child,
  }) {
    const gap = AppSpacing.lg;
    const maxWidth = 380.0;
    final top = insets.top + gap;
    final bottom = size.height - insets.bottom - gap;
    final scrolling = SingleChildScrollView(child: child);

    final roomRight = size.width - insets.right - hole.right - 2 * gap;
    final roomLeft = hole.left - insets.left - 2 * gap;
    final room = math.max(roomRight, roomLeft);
    if (room >= 300) {
      final width = math.min(room, maxWidth);
      final right = roomRight >= roomLeft;
      // Lined up with the middle of the lit card, kept on screen
      final along = ((hole.center.dy - top) / math.max(bottom - top, 1)).clamp(
        0.0,
        1.0,
      );
      return Positioned(
        left: right ? hole.right + gap : hole.left - gap - width,
        width: width,
        top: top,
        height: math.max(bottom - top, 0.0),
        child: Align(alignment: Alignment(0, along * 2 - 1), child: scrolling),
      );
    }

    final width = math.min(size.width - insets.horizontal - 2 * gap, maxWidth);
    final left = (hole.center.dx - width / 2).clamp(
      insets.left + gap,
      math.max(insets.left + gap, size.width - insets.right - gap - width),
    );
    final spaceBelow = bottom - hole.bottom - gap;
    final spaceAbove = hole.top - gap - top;
    final below = spaceBelow >= spaceAbove;
    // Too little room either way (a tall card, a phone on its side): lay
    // the card over the far end of the lit one, so its buttons stay in view
    if (math.max(spaceBelow, spaceAbove) < _cardRoom) {
      final atBottom = hole.center.dy < (top + bottom) / 2;
      return Positioned(
        left: left.toDouble(),
        width: width,
        top: atBottom ? null : top,
        bottom: atBottom ? size.height - bottom : null,
        child: ConstrainedBox(
          constraints: BoxConstraints(maxHeight: math.max(bottom - top, 0.0)),
          child: scrolling,
        ),
      );
    }
    final from = below ? hole.bottom + gap : top;
    final to = below ? bottom : hole.top - gap;
    return Positioned(
      left: left.toDouble(),
      width: width,
      top: from,
      height: math.max(to - from, 0.0),
      child: Align(
        alignment: below ? Alignment.topCenter : Alignment.bottomCenter,
        child: scrolling,
      ),
    );
  }

  /// About the height of a step card, picture included.
  static const _cardRoom = 300.0;
}

/// Lets taps inside [rect] go through to what is underneath (the tab bar).
class _PassThrough extends SingleChildRenderObjectWidget {
  const _PassThrough({required this.rect, super.child});

  final Rect? Function() rect;

  @override
  RenderObject createRenderObject(BuildContext context) =>
      _RenderPassThrough(rect);

  @override
  void updateRenderObject(BuildContext context, _RenderPassThrough render) {
    render.rect = rect;
  }
}

class _RenderPassThrough extends RenderProxyBox {
  _RenderPassThrough(this.rect);

  Rect? Function() rect;

  @override
  bool hitTest(BoxHitTestResult result, {required Offset position}) {
    if (rect()?.contains(position) ?? false) return false;
    return super.hitTest(result, position: position);
  }
}

class _DimPainter extends CustomPainter {
  const _DimPainter({required this.hole, required this.radius});

  final Rect? hole;
  final double radius;

  @override
  void paint(Canvas canvas, Size size) {
    final screen = Path()..addRect(Offset.zero & size);
    final h = hole;
    if (h == null || h.isEmpty) {
      canvas.drawPath(screen, Paint()..color = _dim);
      return;
    }
    final window = RRect.fromRectAndRadius(h, Radius.circular(radius));
    canvas.drawPath(
      Path.combine(PathOperation.difference, screen, Path()..addRRect(window)),
      Paint()..color = _dim,
    );
    // A soft glow, then a crisp edge around the lit card
    canvas.drawRRect(
      window.inflate(3),
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 6
        ..color = AppColors.primaryGlow.withValues(alpha: 0.35)
        ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 6),
    );
    canvas.drawRRect(
      window,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2
        ..color = AppColors.onDark,
    );
  }

  static final _dim = AppColors.navy.withValues(alpha: 0.78);

  @override
  bool shouldRepaint(_DimPainter old) =>
      old.hole != hole || old.radius != radius;
}

class _StepCard extends StatelessWidget {
  const _StepCard({
    super.key,
    required this.step,
    required this.index,
    required this.total,
    required this.showSection,
    required this.imageMaxHeight,
    required this.onNext,
    required this.onSkip,
  });

  final TutorialStep step;
  final int index;
  final int total;

  /// Names the tab above the title when the tour goes over several tabs.
  final bool showSection;
  final double imageMaxHeight;
  final VoidCallback onNext;
  final VoidCallback onSkip;

  @override
  Widget build(BuildContext context) {
    final t = context.l10n;
    final last = index == total - 1;
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 320),
      curve: Curves.easeOutCubic,
      builder: (context, v, child) => Opacity(
        opacity: v,
        child: Transform.translate(
          offset: Offset(0, 12 * (1 - v)),
          child: child,
        ),
      ),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(AppRadius.xl),
          boxShadow: const [
            BoxShadow(
              color: Color(0x40000000),
              blurRadius: 24,
              offset: Offset(0, 10),
            ),
          ],
        ),
        padding: const EdgeInsets.all(AppSpacing.sm),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ConstrainedBox(
              constraints: BoxConstraints(maxHeight: imageMaxHeight),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(AppRadius.lg),
                child: Image.asset(
                  step.image,
                  fit: BoxFit.cover,
                  semanticLabel: step.title,
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.sm,
                AppSpacing.md,
                AppSpacing.sm,
                AppSpacing.xs,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (showSection) ...[
                    Text(
                      tutorialSectionName(t, step.section).toUpperCase(),
                      style: AppText.label.copyWith(
                        color: AppColors.primary,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.8,
                      ),
                    ),
                    const SizedBox(height: 2),
                  ],
                  Text(step.title, style: AppText.subtitle),
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    step.body,
                    style: AppText.caption.copyWith(height: 1.45),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    children: [
                      Flexible(
                        flex: 5,
                        child: Semantics(
                          label: t.tutorialStep(index + 1, total),
                          child: Wrap(
                            spacing: 5,
                            runSpacing: 4,
                            children: [
                              for (var i = 0; i < total; i++)
                                AnimatedContainer(
                                  duration: const Duration(milliseconds: 240),
                                  width: i == index ? 18 : 6,
                                  height: 6,
                                  decoration: BoxDecoration(
                                    color: i == index
                                        ? AppColors.primary
                                        : i < index
                                        ? AppColors.primaryLight
                                        : AppColors.line,
                                    borderRadius: BorderRadius.circular(3),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      // Long words in another language shrink instead of
                      // pushing past the card
                      Flexible(
                        flex: 8,
                        child: Align(
                          alignment: Alignment.centerRight,
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                if (!last)
                                  TextButton(
                                    onPressed: onSkip,
                                    child: Text(t.tutorialSkip),
                                  ),
                                const SizedBox(width: AppSpacing.xs),
                                FilledButton(
                                  onPressed: onNext,
                                  child: Text(
                                    last ? t.tutorialDone : t.tutorialNext,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
