import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// "More below" pill floating over a list while part of it is still out of
/// view; tap it to scroll on. Fades away near the end, or once [until] says
/// so. Dashboard: "More categories"; Race: the ranking under the podium.
class ScrollHint extends StatefulWidget {
  const ScrollHint({
    super.key,
    required this.controller,
    required this.label,
    this.until,
  });

  final ScrollController controller;
  final String label;

  /// The scroll offset where the hint has done its job, e.g. where the
  /// ranking starts; it shows while that is still below the screen, and a
  /// tap scrolls there. Without one: until near the end.
  final double? Function()? until;

  @override
  State<ScrollHint> createState() => ScrollHintState();
}

class ScrollHintState extends State<ScrollHint>
    with SingleTickerProviderStateMixin {
  late final _bounce = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 450),
  );
  bool _more = false;

  ScrollController get _scroll => widget.controller;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_check);
    // The path is laid out after the first frame; check once it is
    WidgetsBinding.instance.addPostFrameCallback((_) => _check());
  }

  @override
  void didUpdateWidget(ScrollHint oldWidget) {
    super.didUpdateWidget(oldWidget);
    WidgetsBinding.instance.addPostFrameCallback((_) => _check());
  }

  @override
  void dispose() {
    _scroll.removeListener(_check);
    _bounce.dispose();
    super.dispose();
  }

  void _check() {
    if (!mounted || !_scroll.hasClients) return;
    final p = _scroll.position;
    final target = widget.until?.call();
    final more =
        p.hasContentDimensions &&
        (target != null
            ? target - p.pixels > p.viewportDimension * 0.75
            : p.maxScrollExtent - p.pixels > 80);
    if (more == _more) return;
    setState(() => _more = more);
    // A few nudges when it shows up, then it holds still
    if (more) {
      _bounce.repeat(reverse: true, count: 6);
    } else {
      _bounce.stop();
    }
  }

  void _scrollOn() {
    final p = _scroll.position;
    final target = widget.until?.call();
    _scroll.animateTo(
      (target ?? p.pixels + p.viewportDimension * 0.7).clamp(
        0,
        p.maxScrollExtent,
      ),
      duration: const Duration(milliseconds: 450),
      curve: Curves.easeOutCubic,
    );
  }

  @override
  Widget build(BuildContext context) {
    // A resize (rotation, split screen) changes what fits
    WidgetsBinding.instance.addPostFrameCallback((_) => _check());
    return IgnorePointer(
      ignoring: !_more,
      child: AnimatedOpacity(
        opacity: _more ? 1 : 0,
        duration: const Duration(milliseconds: 200),
        child: Center(
          child: Material(
            color: AppColors.navy,
            shape: const StadiumBorder(),
            elevation: 4,
            shadowColor: AppColors.navy.withValues(alpha: 0.3),
            child: InkWell(
              customBorder: const StadiumBorder(),
              onTap: _scrollOn,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(14, 8, 10, 8),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      widget.label,
                      style: AppText.label.copyWith(color: AppColors.onDark),
                    ),
                    const SizedBox(width: 4),
                    AnimatedBuilder(
                      animation: _bounce,
                      builder: (context, child) => Transform.translate(
                        offset: Offset(
                          0,
                          3 * Curves.easeInOut.transform(_bounce.value),
                        ),
                        child: child,
                      ),
                      child: const Icon(
                        Icons.keyboard_arrow_down_rounded,
                        size: 20,
                        color: AppColors.onDark,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
