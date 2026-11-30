import 'package:flutter/material.dart';

import '../l10n/l10n.dart';
import '../theme/app_colors.dart';

/// A row that scrolls sideways and says so: while part of it is cut off on a
/// side, that edge fades out and a round arrow sits on it, nudging a few
/// times when it shows up. Tapping the arrow scrolls on that way.
///
/// [child] is the row itself, built with the controller it is given, e.g.
/// `(c) => SingleChildScrollView(controller: c, scrollDirection: Axis.horizontal, ...)`.
class SideScrollHint extends StatefulWidget {
  const SideScrollHint({
    super.key,
    required this.builder,
    this.fade = AppColors.surface,
    this.arrowAlignment = 0,
  });

  final Widget Function(ScrollController controller) builder;

  /// The colour behind the row, which the cut-off edge fades into.
  final Color fade;

  /// Where the arrows sit from top (-1) to bottom (1).
  final double arrowAlignment;

  @override
  State<SideScrollHint> createState() => _SideScrollHintState();
}

class _SideScrollHintState extends State<SideScrollHint>
    with SingleTickerProviderStateMixin {
  static const _fadeWidth = 28.0;

  final _scroll = ScrollController();
  late final _nudge = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 450),
  );
  bool _left = false;
  bool _right = false;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_check);
  }

  @override
  void dispose() {
    _scroll.dispose();
    _nudge.dispose();
    super.dispose();
  }

  void _check() {
    if (!mounted || !_scroll.hasClients) return;
    final p = _scroll.position;
    if (!p.hasContentDimensions) return;
    final left = p.pixels > 4;
    final right = p.maxScrollExtent - p.pixels > 4;
    if (left == _left && right == _right) return;
    // A few nudges the first time there is more to the right
    if (right && !_right && !_left) _nudge.repeat(reverse: true, count: 6);
    setState(() {
      _left = left;
      _right = right;
    });
  }

  void _scrollBy(int direction) {
    final p = _scroll.position;
    _scroll.animateTo(
      (p.pixels + direction * p.viewportDimension * 0.7).clamp(
        0,
        p.maxScrollExtent,
      ),
      duration: const Duration(milliseconds: 350),
      curve: Curves.easeOutCubic,
    );
  }

  @override
  Widget build(BuildContext context) {
    // Content and width change with the tab, a widened column or a rotation
    WidgetsBinding.instance.addPostFrameCallback((_) => _check());
    return NotificationListener<ScrollMetricsNotification>(
      onNotification: (_) {
        _check();
        return false;
      },
      child: Stack(
        children: [
          widget.builder(_scroll),
          _edge(left: true, shown: _left),
          _edge(left: false, shown: _right),
        ],
      ),
    );
  }

  Widget _edge({required bool left, required bool shown}) {
    final clear = widget.fade.withValues(alpha: 0);
    return Positioned(
      top: 0,
      bottom: 0,
      left: left ? 0 : null,
      right: left ? null : 0,
      child: IgnorePointer(
        ignoring: !shown,
        child: AnimatedOpacity(
          opacity: shown ? 1 : 0,
          duration: const Duration(milliseconds: 200),
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              // The fade never takes taps; only the arrow does
              IgnorePointer(
                child: Container(
                  width: _fadeWidth,
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: left
                          ? Alignment.centerRight
                          : Alignment.centerLeft,
                      end: left ? Alignment.centerLeft : Alignment.centerRight,
                      colors: [clear, widget.fade],
                    ),
                  ),
                ),
              ),
              Positioned.fill(
                child: Align(
                  alignment: Alignment(left ? -1 : 1, widget.arrowAlignment),
                  child: AnimatedBuilder(
                    animation: _nudge,
                    builder: (context, child) => Transform.translate(
                      offset: Offset(
                        left ? 0 : 3 * Curves.easeInOut.transform(_nudge.value),
                        0,
                      ),
                      child: child,
                    ),
                    child: _Arrow(
                      left: left,
                      onTap: () => _scrollBy(left ? -1 : 1),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Arrow extends StatelessWidget {
  const _Arrow({required this.left, required this.onTap});

  final bool left;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: left ? context.l10n.scrollMoreLeft : context.l10n.scrollMoreRight,
      child: Material(
        color: AppColors.navy,
        shape: const CircleBorder(),
        elevation: 3,
        shadowColor: AppColors.navy.withValues(alpha: 0.3),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: onTap,
          child: SizedBox(
            width: 26,
            height: 26,
            child: Icon(
              left ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
              size: 20,
              color: AppColors.onDark,
            ),
          ),
        ),
      ),
    );
  }
}
