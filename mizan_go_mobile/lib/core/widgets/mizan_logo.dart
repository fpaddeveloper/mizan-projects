import 'package:flutter/widgets.dart';

import '../theme/app_colors.dart';

/// The Mizan "M" mark, drawn from the same outline as
/// `Projects/mizan_logo.vectorcraft`. [height] sets the size; the width
/// follows the mark's 255:228 proportions.
class MizanLogo extends StatelessWidget {
  const MizanLogo({super.key, this.height = 48, this.color = AppColors.brand});

  final double height;
  final Color color;

  static const _width = 255.0;
  static const _height = 228.0;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: 'MIZAN',
      image: true,
      child: CustomPaint(
        size: Size(height * _width / _height, height),
        painter: _MizanLogoPainter(color),
      ),
    );
  }
}

class _MizanLogoPainter extends CustomPainter {
  const _MizanLogoPainter(this.color);

  final Color color;

  static const _body = [
    Offset(0, 25),
    Offset(110, 87),
    Offset(255, 0),
    Offset(255, 165),
    Offset(187, 208),
    Offset(187, 122),
    Offset(222, 50),
    Offset(0, 188),
  ];

  static const _leg = [
    Offset(79, 168),
    Offset(194, 80),
    Offset(136, 198),
    Offset(79, 228),
  ];

  @override
  void paint(Canvas canvas, Size size) {
    canvas.scale(
      size.width / MizanLogo._width,
      size.height / MizanLogo._height,
    );
    final paint = Paint()..color = color;
    canvas.drawPath(Path()..addPolygon(_body, true), paint);
    canvas.drawPath(Path()..addPolygon(_leg, true), paint);
  }

  @override
  bool shouldRepaint(_MizanLogoPainter old) => old.color != color;
}
