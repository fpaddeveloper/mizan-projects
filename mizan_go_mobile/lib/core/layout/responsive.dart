import 'dart:math' as math;

import 'package:flutter/rendering.dart';
import 'package:flutter/widgets.dart';

import '../theme/app_dimens.dart';

/// Screen widths where the layout changes.
abstract final class Breakpoints {
  /// From here (tablets, landscape) the app uses a side rail instead of the
  /// bottom bar, and pages cap their content width.
  static const wide = 720.0;

  /// A phone on its side is narrower than [wide] but too short for the
  /// portrait layout: from this width, landscape counts as wide too.
  static const landscape = 560.0;

  /// Below this height (phones on their side) headers and the side rail
  /// tighten up so the content still gets most of the screen.
  static const short = 500.0;
}

/// Content widths that read well on a big screen.
abstract final class ContentWidth {
  static const narrow = 560.0;
  static const medium = 760.0;
  static const wide = 1080.0;
}

bool isWideScreen(BuildContext context) {
  final size = MediaQuery.sizeOf(context);
  return size.width >= Breakpoints.wide ||
      (size.width > size.height && size.width >= Breakpoints.landscape);
}

/// Whether the screen is short, like a phone on its side.
bool isShortScreen(BuildContext context) =>
    MediaQuery.sizeOf(context).height < Breakpoints.short;

/// Side padding that keeps content at most [maxWidth] wide and centered in
/// [available], but never less than [min].
double sideGutter(
  double available,
  double maxWidth, {
  double min = AppSpacing.page,
}) => math.max(min, (available - maxWidth) / 2);

/// Centers [child] and caps its width; full width on phones.
class MaxWidth extends StatelessWidget {
  const MaxWidth({
    super.key,
    required this.maxWidth,
    required this.child,
    this.alignment = Alignment.topCenter,
  });

  final double maxWidth;
  final Widget child;
  final AlignmentGeometry alignment;

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: alignment,
      child: ConstrainedBox(
        constraints: BoxConstraints(maxWidth: maxWidth),
        child: child,
      ),
    );
  }
}

/// Lays [children] out in as many equal columns as fit [minItemWidth];
/// one column on phones. Each child goes under the shortest column so far,
/// so short and tall cards fill in around each other with no gaps.
class ResponsiveGrid extends StatelessWidget {
  const ResponsiveGrid({
    super.key,
    required this.children,
    this.minItemWidth = 320,
    this.maxColumns = 3,
    this.spacing = AppSpacing.md,
  });

  final List<Widget> children;
  final double minItemWidth;
  final int maxColumns;
  final double spacing;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final columns =
            ((constraints.maxWidth + spacing) / (minItemWidth + spacing))
                .floor()
                .clamp(1, maxColumns);
        return _Masonry(columns: columns, spacing: spacing, children: children);
      },
    );
  }
}

class _Masonry extends MultiChildRenderObjectWidget {
  const _Masonry({
    required this.columns,
    required this.spacing,
    required super.children,
  });

  final int columns;
  final double spacing;

  @override
  RenderObject createRenderObject(BuildContext context) =>
      _RenderMasonry(columns, spacing);

  @override
  void updateRenderObject(BuildContext context, _RenderMasonry renderObject) {
    renderObject
      ..columns = columns
      ..spacing = spacing;
  }
}

class _MasonryParentData extends ContainerBoxParentData<RenderBox> {}

class _RenderMasonry extends RenderBox
    with
        ContainerRenderObjectMixin<RenderBox, _MasonryParentData>,
        RenderBoxContainerDefaultsMixin<RenderBox, _MasonryParentData> {
  _RenderMasonry(this._columns, this._spacing);

  int _columns;
  set columns(int value) {
    if (value == _columns) return;
    _columns = value;
    markNeedsLayout();
  }

  double _spacing;
  set spacing(double value) {
    if (value == _spacing) return;
    _spacing = value;
    markNeedsLayout();
  }

  @override
  void setupParentData(RenderBox child) {
    if (child.parentData is! _MasonryParentData) {
      child.parentData = _MasonryParentData();
    }
  }

  @override
  void performLayout() {
    final width = constraints.maxWidth;
    final itemWidth = (width - _spacing * (_columns - 1)) / _columns;
    final heights = List<double>.filled(_columns, 0);
    var child = firstChild;
    while (child != null) {
      var column = 0;
      for (var i = 1; i < _columns; i++) {
        if (heights[i] < heights[column]) column = i;
      }
      child.layout(
        BoxConstraints.tightFor(width: itemWidth),
        parentUsesSize: true,
      );
      final data = child.parentData! as _MasonryParentData;
      data.offset = Offset(column * (itemWidth + _spacing), heights[column]);
      heights[column] += child.size.height + _spacing;
      child = data.nextSibling;
    }
    final tallest = heights.reduce(math.max);
    size = constraints.constrain(
      Size(width, tallest > 0 ? tallest - _spacing : 0),
    );
  }

  @override
  void paint(PaintingContext context, Offset offset) =>
      defaultPaint(context, offset);

  @override
  bool hitTestChildren(BoxHitTestResult result, {required Offset position}) =>
      defaultHitTestChildren(result, position: position);
}
