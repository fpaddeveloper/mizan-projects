import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../domain/portfolio_models.dart';

/// My numbers as an area line over the months. Tap or drag to pick a month;
/// [onSelect] reports it so the card can show its value.
class PortfolioChart extends StatelessWidget {
  const PortfolioChart({
    super.key,
    required this.months,
    required this.fromZero,
    required this.selected,
    required this.onSelect,
    this.height = 200,
  });

  final List<PortfolioMonth> months;

  /// Start the scale at Rp 0 (running totals); otherwise zoom in on where a
  /// balance moves.
  final bool fromZero;
  final int selected;
  final ValueChanged<int> onSelect;
  final double height;

  static const _axisWidth = 52.0;

  int _indexAt(double dx, double width) {
    final plot = width - _axisWidth;
    final slot = plot / months.length;
    return ((dx - _axisWidth) / slot).floor().clamp(0, months.length - 1);
  }

  @override
  Widget build(BuildContext context) {
    final values = months.map((m) => m.value).whereType<double>();
    final t = context.l10n;
    final summary = values.isEmpty
        ? t.commonNoData
        : t.profileChartRange(
            formatRupiahCompact(values.reduce(math.min)),
            formatRupiahCompact(values.reduce(math.max)),
          );
    return Semantics(
      label: t.profileChartLabel(months.length, summary),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final width = constraints.maxWidth;
          void pick(double dx) {
            final i = _indexAt(dx, width);
            if (i != selected) onSelect(i);
          }

          return GestureDetector(
            behavior: HitTestBehavior.opaque,
            onTapDown: (d) => pick(d.localPosition.dx),
            onHorizontalDragUpdate: (d) => pick(d.localPosition.dx),
            child: CustomPaint(
              size: Size(width, height),
              painter: _ChartPainter(
                months: months,
                fromZero: fromZero,
                selected: selected,
                axisWidth: _axisWidth,
              ),
            ),
          );
        },
      ),
    );
  }
}

class _ChartPainter extends CustomPainter {
  _ChartPainter({
    required this.months,
    required this.fromZero,
    required this.selected,
    required this.axisWidth,
  });

  final List<PortfolioMonth> months;
  final bool fromZero;
  final int selected;
  final double axisWidth;

  static const _labelHeight = 22.0;
  static const _top = 8.0;

  @override
  void paint(Canvas canvas, Size size) {
    final values = months.map((m) => m.value).whereType<double>().toList();
    if (values.isEmpty) return;

    final (lo, hi) = _range(values);
    final plotLeft = axisWidth;
    final plotBottom = size.height - _labelHeight;
    final plotHeight = plotBottom - _top;
    final slot = (size.width - plotLeft) / months.length;
    double yOf(double v) => plotBottom - (v - lo) / (hi - lo) * plotHeight;
    double xOf(int i) => plotLeft + slot * (i + 0.5);

    // Recessive grid with three Rupiah labels
    final grid = Paint()
      ..color = AppColors.line
      ..strokeWidth = 1;
    for (var k = 0; k <= 2; k++) {
      final v = lo + (hi - lo) * k / 2;
      final y = yOf(v);
      canvas.drawLine(Offset(plotLeft, y), Offset(size.width, y), grid);
      _text(
        canvas,
        formatRupiahCompact(v),
        Offset(plotLeft - 8, y),
        AppText.label.copyWith(fontWeight: FontWeight.w500, fontSize: 11),
        alignRight: true,
      );
    }

    // Selected month column
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        Rect.fromLTWH(xOf(selected) - slot / 2 + 2, _top, slot - 4, plotHeight),
        const Radius.circular(6),
      ),
      Paint()..color = AppColors.primarySoft.withValues(alpha: 0.7),
    );

    // Area line; a month without data breaks the line
    final segments = <List<Offset>>[[]];
    for (var i = 0; i < months.length; i++) {
      final v = months[i].value;
      if (v == null) {
        if (segments.last.isNotEmpty) segments.add([]);
        continue;
      }
      segments.last.add(Offset(xOf(i), yOf(v)));
    }
    for (final points in segments.where((p) => p.isNotEmpty)) {
      final line = Path()..moveTo(points.first.dx, points.first.dy);
      for (final p in points.skip(1)) {
        line.lineTo(p.dx, p.dy);
      }
      final area = Path.from(line)
        ..lineTo(points.last.dx, plotBottom)
        ..lineTo(points.first.dx, plotBottom)
        ..close();
      canvas.drawPath(
        area,
        Paint()
          ..shader = LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              AppColors.primary.withValues(alpha: 0.18),
              AppColors.primary.withValues(alpha: 0),
            ],
          ).createShader(Rect.fromLTRB(0, _top, size.width, plotBottom)),
      );
      canvas.drawPath(
        line,
        Paint()
          ..color = AppColors.primary
          ..style = PaintingStyle.stroke
          ..strokeWidth = 2
          ..strokeJoin = StrokeJoin.round
          ..strokeCap = StrokeCap.round,
      );
    }
    final v = months[selected].value;
    if (v != null) {
      final c = Offset(xOf(selected), yOf(v));
      canvas
        ..drawCircle(c, 6, Paint()..color = AppColors.surface)
        ..drawCircle(c, 4.5, Paint()..color = AppColors.primary);
    }

    // Month labels; every other one when space is tight, always the latest
    final step = slot < 34 ? 2 : 1;
    for (var i = months.length - 1; i >= 0; i -= step) {
      final m = months[i].month;
      final label = m.month == 1 || i == 0
          ? '${monthShort(m.month)} ${m.year % 100}'
          : monthShort(m.month);
      _text(
        canvas,
        label,
        Offset(xOf(i), plotBottom + _labelHeight / 2 + 2),
        AppText.label.copyWith(
          fontSize: 11,
          color: i == selected ? AppColors.ink : AppColors.inkMuted,
          fontWeight: i == selected ? FontWeight.w700 : FontWeight.w500,
        ),
      );
    }
  }

  /// Value range with some headroom.
  (double, double) _range(List<double> values) {
    final top = values.reduce(math.max);
    final bottom = values.reduce(math.min);
    if (fromZero) return (0, top <= 0 ? 1 : top * 1.1);
    final spread = top - bottom;
    final pad = spread == 0 ? (top == 0 ? 1 : top.abs() * 0.1) : spread * 0.15;
    return (math.max(0, bottom - pad), top + pad);
  }

  void _text(
    Canvas canvas,
    String text,
    Offset at,
    TextStyle style, {
    bool alignRight = false,
  }) {
    final painter = TextPainter(
      text: TextSpan(text: text, style: style),
      textDirection: TextDirection.ltr,
      maxLines: 1,
    )..layout();
    final dx = alignRight ? at.dx - painter.width : at.dx - painter.width / 2;
    painter.paint(canvas, Offset(dx, at.dy - painter.height / 2));
  }

  @override
  bool shouldRepaint(_ChartPainter old) =>
      old.months != months ||
      old.fromZero != fromZero ||
      old.selected != selected;
}
