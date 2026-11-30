import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../../core/rive/mizan_rive.dart';
import '../../../core/rive/rive_artboard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../domain/dashboard_models.dart';
import '../../../core/l10n/l10n.dart';

/// Number of each icon in the "Category Tile" artboard; the keys match
/// CategoryIcon on the server.
const _iconNumbers = {
  'moneybag': 0,
  'receipt': 1,
  'jar': 2,
  'coinhand': 3,
  'crown': 4,
  'barchart': 5,
  'calculator': 6,
  'lock': 7,
  'growth': 8,
  'flow': 9,
  'bank': 10,
  'wallet': 11,
  'coin': 12,
  'star': 13,
};

/// Tile colors; the keys match CategoryColor on the server.
const _tileColors = {
  'green': Color(0xFF34C38F),
  'teal': Color(0xFF2BB5B8),
  'blue': Color(0xFF4C8DF6),
  'purple': Color(0xFF8E6CEF),
  'pink': Color(0xFFF06AA6),
  'orange': Color(0xFFFF9F43),
  'yellow': Color(0xFFF7C948),
  'red': Color(0xFFF25C54),
};

Color categoryTileColor(String key) => _tileColors[key] ?? _tileColors['blue']!;

/// Number of [key]'s icon in the "Category Tile" artboard; unknown keys get
/// the star.
double categoryIconNumber(String key) => (_iconNumbers[key] ?? 13).toDouble();

String reportCount(int count) => '$count report${count == 1 ? '' : 's'}';

/// Where everything on the category path goes, worked out from the number
/// of categories and the space on screen, so any number the admin sets up
/// fits without large empty areas:
///
/// * the road winds left and right, eight stops per full wave, and is drawn
///   through the stops, so it follows them for any count;
/// * rows grow taller (up to a limit) when there are few categories, so the
///   path fills the screen instead of ending halfway;
/// * a mascot stands on the empty side of every bend, centred on the rows it
///   keeps company, including a short bend at the end of the road.
@immutable
class CategoryPathLayout {
  const CategoryPathLayout._({
    required this.width,
    required this.height,
    required this.rowHeight,
    required this.stops,
    required this.finish,
    required this.mascots,
  });

  factory CategoryPathLayout.compute({
    required int count,
    required double maxWidth,
    double minHeight = 0,
  }) {
    final width = math.min(maxWidth, maxPathWidth);
    final center = width / 2;
    final swing = (center - stopWidth / 2).clamp(0.0, 92.0);
    double sideOf(int i) => _wave[i % _wave.length];
    double stopX(int i) => center + sideOf(i) * swing;

    // Taller rows when the path would otherwise stop short of the screen
    final rowHeight = count == 0
        ? baseRowHeight
        : ((minHeight - finishHeight) / count).clamp(
            baseRowHeight,
            maxRowHeight,
          );
    final stops = [
      for (var i = 0; i < count; i++)
        Offset(stopX(i), i * rowHeight + tileSize / 2),
    ];
    final finish = Offset(stopX(count), count * rowHeight + 18);
    final height = count * rowHeight + finishHeight;

    // Bends: runs of stops on the same side. The other side is free for
    // as long as the run lasts.
    final mascots = <MascotSpot>[];
    var i = 0;
    while (i < count) {
      final side = sideOf(i).sign;
      if (side == 0) {
        i++;
        continue;
      }
      var end = i;
      while (end + 1 < count && sideOf(end + 1).sign == side) {
        end++;
      }
      // The tile of the bend that reaches furthest towards the free side
      var reach = 0.0;
      for (var k = i; k <= end; k++) {
        final x = stops[k].dx;
        reach = math.max(
          reach,
          side < 0 ? x + stopWidth / 2 : width - (x - stopWidth / 2),
        );
      }
      final free = width - reach - _mascotGap;
      final top = i * rowHeight + 6;
      // A bend at the end of the road also has the finish row below it
      final bottom = end == count - 1 ? height - 40 : (end + 1) * rowHeight - 6;
      final mascotWidth = math.min(mascotMaxWidth, free);
      final bubbles = _bubbles(l10nNow);
      final bubble = bubbles[mascots.length % bubbles.length];
      final mascotHeight =
          mascotWidth / _mascotAspect + (bubble == null ? 0 : _bubbleHeight);
      if (free >= minMascotSpace && bottom - top >= mascotHeight) {
        mascots.add(
          MascotSpot(
            rect: Rect.fromLTWH(
              side < 0 ? width - free : 0,
              // Centred on its bend, so no band of the bend is left empty
              top + (bottom - top - mascotHeight) / 2,
              free,
              mascotHeight,
            ),
            mascotWidth: mascotWidth,
            bubble: bubble,
          ),
        );
      }
      i = end + 1;
    }
    return CategoryPathLayout._(
      width: width,
      height: height,
      rowHeight: rowHeight,
      stops: stops,
      finish: finish,
      mascots: mascots,
    );
  }

  static const baseRowHeight = 172.0;
  static const maxRowHeight = 230.0;
  static const tileSize = 100.0;
  static const stopWidth = 150.0;

  /// A stop is the tile, its name and the report count.
  static const stopHeight = 152.0;
  static const maxPathWidth = 440.0;
  static const mascotMaxWidth = 130.0;
  static const minMascotSpace = 104.0;
  static const finishHeight = 96.0;
  static const _mascotGap = 8.0;
  static const _mascotAspect = 130 / 150;

  /// Room the speech bubble takes above the mascot (two short lines).
  static const _bubbleHeight = 64.0;

  /// Sideways position of each stop, as a share of the swing.
  static const _wave = [0.0, -0.7, -1.0, -0.7, 0.0, 0.7, 1.0, 0.7];

  /// The first mascot greets; after that every other one cheers.
  static List<String?> _bubbles(AppLocalizations t) => [
    t.dashBubbleStart,
    null,
    t.dashBubbleKeepGoing,
    null,
    t.dashBubbleNice,
    null,
  ];

  final double width;
  final double height;
  final double rowHeight;

  /// Centre of each tile.
  final List<Offset> stops;

  /// Where the road ends, under the last tile.
  final Offset finish;
  final List<MascotSpot> mascots;

  /// The area a stop covers (tile, name and count).
  Rect stopRect(int index) => Rect.fromLTWH(
    stops[index].dx - stopWidth / 2,
    index * rowHeight,
    stopWidth,
    stopHeight,
  );
}

/// A mascot on the path: the free column it stands in and its bubble.
@immutable
class MascotSpot {
  const MascotSpot({
    required this.rect,
    required this.mascotWidth,
    this.bubble,
  });

  /// The column the mascot (and bubble) may use; the mascot is centred in it.
  final Rect rect;
  final double mascotWidth;
  final String? bubble;
}

/// The categories as round buttons on a winding road, with the muslimah
/// mascot standing in the space the road leaves free (see
/// [CategoryPathLayout]).
class CategoryPath extends StatelessWidget {
  const CategoryPath({
    super.key,
    required this.tiles,
    required this.onOpen,
    this.lastOpened,
    this.minHeight = 0,
  });

  final List<CategoryTile> tiles;
  final ValueChanged<CategoryTile> onOpen;

  /// Index of the tile holding the dashboard opened last; gets a badge.
  final int? lastOpened;

  /// Screen space left under the header; the path stretches to fill it when
  /// there are few categories.
  final double minHeight;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final layout = CategoryPathLayout.compute(
          count: tiles.length,
          maxWidth: constraints.maxWidth,
          minHeight: minHeight,
        );
        final stops = layout.stops;
        final children = <Widget>[
          Positioned.fill(
            child: CustomPaint(
              painter: _RoadPainter([...stops, layout.finish]),
            ),
          ),
          for (final spot in layout.mascots)
            Positioned.fromRect(
              rect: spot.rect,
              // Shrinks a little rather than spill when the bubble wraps
              // onto more lines than planned (narrow column, large text)
              child: FittedBox(
                fit: BoxFit.scaleDown,
                child: SizedBox(
                  width: spot.rect.width,
                  child: Center(
                    child: _Mascot(
                      width: spot.mascotWidth,
                      bubble: spot.bubble,
                    ),
                  ),
                ),
              ),
            ),
          for (final (i, tile) in tiles.indexed)
            Positioned(
              left: stops[i].dx - CategoryPathLayout.stopWidth / 2,
              top: i * layout.rowHeight,
              width: CategoryPathLayout.stopWidth,
              child: _Stop(
                tile: tile,
                index: i,
                badge: i == lastOpened,
                onTap: () => onOpen(tile),
              ),
            ),
          Positioned(
            left: layout.finish.dx - CategoryPathLayout.stopWidth / 2,
            top: layout.finish.dy - 22,
            width: CategoryPathLayout.stopWidth,
            child: const _Finish(),
          ),
        ];

        return Center(
          child: SizedBox(
            width: layout.width,
            height: layout.height,
            child: Stack(clipBehavior: Clip.none, children: children),
          ),
        );
      },
    );
  }
}

/// The road behind the tiles: a soft band with a dashed line down the middle,
/// curving from stop to stop.
class _RoadPainter extends CustomPainter {
  _RoadPainter(this.points);

  final List<Offset> points;

  @override
  void paint(Canvas canvas, Size size) {
    if (points.length < 2) return;
    final road = Path()..moveTo(points.first.dx, points.first.dy);
    for (var i = 1; i < points.length; i++) {
      final a = points[i - 1];
      final b = points[i];
      final midY = (a.dy + b.dy) / 2;
      road.cubicTo(a.dx, midY, b.dx, midY, b.dx, b.dy);
    }
    canvas.drawPath(
      road,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round
        ..strokeWidth = 30
        ..color = AppColors.primaryLight.withValues(alpha: 0.32),
    );

    final dash = Paint()
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeWidth = 4
      ..color = AppColors.surface;
    for (final metric in road.computeMetrics()) {
      for (var d = 0.0; d < metric.length; d += 22) {
        canvas.drawPath(metric.extractPath(d, d + 10), dash);
      }
    }
  }

  @override
  bool shouldRepaint(_RoadPainter old) => old.points != points;
}

/// One stop on the road: the tile, its name and how many reports it holds.
class _Stop extends StatelessWidget {
  const _Stop({
    required this.tile,
    required this.index,
    required this.badge,
    required this.onTap,
  });

  final CategoryTile tile;
  final int index;
  final bool badge;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Stack(
          clipBehavior: Clip.none,
          alignment: Alignment.topCenter,
          children: [
            CategoryTileButton(tile: tile, index: index, onTap: onTap),
            if (badge) const Positioned(top: -12, child: _LastOpenedBadge()),
          ],
        ),
        const SizedBox(height: 2),
        Text(
          tile.label,
          style: AppText.body.copyWith(fontWeight: FontWeight.w600),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 4),
        _CountChip(tile: tile),
      ],
    );
  }
}

/// "8 reports" in a small white pill with a dot in the tile's color.
class _CountChip extends StatelessWidget {
  const _CountChip({required this.tile});

  final CategoryTile tile;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(8, 2, 10, 2),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(AppRadius.pill),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 7,
            height: 7,
            decoration: BoxDecoration(
              color: categoryTileColor(tile.color),
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 6),
          Flexible(
            child: Text(
              reportCount(tile.dashboards.length),
              style: AppText.label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}

/// The end of the road: a flag, so the list clearly stops here.
class _Finish extends StatelessWidget {
  const _Finish();

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            color: AppColors.surface,
            shape: BoxShape.circle,
            border: Border.all(color: AppColors.primaryLight, width: 2),
          ),
          child: const Icon(
            Icons.flag_rounded,
            size: 22,
            color: AppColors.primary,
          ),
        ),
        const SizedBox(height: 6),
        Text(context.l10n.dashEveryCategory, style: AppText.label),
      ],
    );
  }
}

/// The muslimah girl mascot, with an optional speech bubble above it.
class _Mascot extends StatelessWidget {
  const _Mascot({required this.width, this.bubble});

  final double width;
  final String? bubble;

  static const _aspect = 130 / 150;

  @override
  Widget build(BuildContext context) {
    final bubble = this.bubble;
    return ExcludeSemantics(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (bubble != null) _Bubble(bubble),
          SizedBox(
            width: width,
            child: const RiveArtboard(
              asset: RiveAssets.categoryMascot,
              aspectRatio: _aspect,
              // Waves hello, then stands still
              playFor: Duration(seconds: 4),
            ),
          ),
        ],
      ),
    );
  }
}

/// The Rive category button: pops in a little after the one before it, bobs
/// once, then holds still (a dozen looping tiles would cost a frame every
/// 16 ms), and presses down when tapped. Without [onTap] it is just the
/// picture (the category page header).
class CategoryTileButton extends StatefulWidget {
  const CategoryTileButton({
    super.key,
    required this.tile,
    this.size = 100,
    this.index = 0,
    this.onTap,
  });

  final CategoryTile tile;
  final double size;

  /// Place on the path; later tiles pop in later.
  final int index;
  final VoidCallback? onTap;

  @override
  State<CategoryTileButton> createState() => _CategoryTileButtonState();
}

class _CategoryTileButtonState extends State<CategoryTileButton> {
  static const _popStep = Duration(milliseconds: 70);
  static const _maxDelayed = 10;

  /// Lets the press show before the next page slides in.
  static const _pressPause = Duration(milliseconds: 160);

  Timer? _popTimer;
  bool _visible = false;
  int _presses = 0;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_visible || _popTimer != null) return;
    final delay = _popStep * widget.index.clamp(0, _maxDelayed);
    if (delay == Duration.zero || MediaQuery.disableAnimationsOf(context)) {
      _visible = true;
    } else {
      _popTimer = Timer(delay, () {
        if (mounted) setState(() => _visible = true);
      });
    }
  }

  @override
  void dispose() {
    _popTimer?.cancel();
    super.dispose();
  }

  Future<void> _tap() async {
    await Future<void>.delayed(_pressPause);
    if (mounted) widget.onTap?.call();
  }

  @override
  Widget build(BuildContext context) {
    final tile = widget.tile;
    final presses = _presses;
    final picture = SizedBox.square(
      dimension: widget.size,
      child: _visible
          ? IgnorePointer(
              child: RiveArtboard(
                asset: RiveAssets.categoryTile,
                aspectRatio: 1,
                // Pops in and bobs once, then holds still; a tap plays the
                // press and wakes it again for a moment
                playFor: const Duration(milliseconds: 2500),
                data: (tile.icon, tile.color, presses),
                bind: (vm) {
                  vm.number('icon')?.value = categoryIconNumber(tile.icon);
                  vm.color('color')?.value = categoryTileColor(tile.color);
                  if (presses > 0) vm.trigger('tap')?.trigger();
                },
              ),
            )
          : null,
    );
    if (widget.onTap == null) return ExcludeSemantics(child: picture);
    return Semantics(
      button: true,
      label: '${tile.label}, ${reportCount(tile.dashboards.length)}',
      excludeSemantics: true,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTapDown: (_) => setState(() => _presses++),
        onTap: _tap,
        child: picture,
      ),
    );
  }
}

class _LastOpenedBadge extends StatelessWidget {
  const _LastOpenedBadge();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(AppRadius.pill),
        border: Border.all(color: AppColors.line),
      ),
      child: Text(
        context.l10n.dashLastOpened,
        style: AppText.label.copyWith(
          color: AppColors.success,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

/// White speech bubble with a tail pointing down at the mascot. Wraps onto
/// more lines when the column is narrow.
class _Bubble extends StatelessWidget {
  const _Bubble(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.md,
            vertical: 7,
          ),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(AppRadius.md),
            border: Border.all(color: AppColors.line),
          ),
          child: Text(
            text,
            style: AppText.caption.copyWith(color: AppColors.ink),
            textAlign: TextAlign.center,
          ),
        ),
        const CustomPaint(size: Size(16, 8), painter: _TailPainter()),
      ],
    );
  }
}

class _TailPainter extends CustomPainter {
  const _TailPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final tail = Path()
      ..moveTo(0, -1)
      ..lineTo(size.width / 2, size.height)
      ..lineTo(size.width, -1);
    canvas
      ..drawPath(tail, Paint()..color = AppColors.surface)
      ..drawPath(
        tail,
        Paint()
          ..style = PaintingStyle.stroke
          ..color = AppColors.line,
      );
  }

  @override
  bool shouldRepaint(_TailPainter old) => false;
}
