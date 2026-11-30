import 'package:flutter/widgets.dart';

import 'login_look.dart';

/// The flat illustration behind the greeting, from the `hero_*.svg` files
/// in `design/login` (393 × 420 artboards). Painted once, no animation.
///
/// An admin can replace it with their own image ([LoginLook.heroImage]).
///
/// The shapes keep their size on phones and grow a little on tablets; they
/// stay pinned to the top right so the greeting on the left stays clear.
class LoginHeroArt extends StatelessWidget {
  const LoginHeroArt({super.key, required this.look});

  final LoginLook look;

  @override
  Widget build(BuildContext context) {
    final painted = CustomPaint(
      painter: _HeroPainter(look.art, look.background),
      size: Size.infinite,
    );
    final image = look.heroImage;
    return RepaintBoundary(
      child: image == null
          ? painted
          : Stack(
              fit: StackFit.expand,
              children: [
                ColoredBox(color: look.background),
                // The admin's image covers the hero from the top right; the
                // built-in art shows until it loads or if it fails
                Image.network(
                  image,
                  fit: BoxFit.cover,
                  alignment: Alignment.topRight,
                  excludeFromSemantics: true,
                  frameBuilder: (context, child, frame, sync) =>
                      frame == null && !sync ? painted : child,
                  errorBuilder: (context, error, stack) => painted,
                ),
              ],
            ),
    );
  }
}

class _HeroPainter extends CustomPainter {
  const _HeroPainter(this.art, this.background);

  final LoginArt art;
  final Color background;

  static const _designWidth = 393.0;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = background);
    final scale = (size.width / _designWidth).clamp(0.85, 1.35);
    canvas
      ..save()
      ..clipRect(Offset.zero & size)
      ..translate(size.width - _designWidth * scale, 0)
      ..scale(scale);
    // Shapes that reach the bottom of the artboard follow the hero down
    final bottom = size.height / scale;
    switch (art) {
      case LoginArt.morning:
        _circle(canvas, 370, 140, 175, 0xFFF9D47A);
        _circle(canvas, 370, 140, 120, 0xFFFCE3A6);
      case LoginArt.noon:
        _circle(canvas, 360, 60, 170, 0xFF36C4CA);
        _circle(canvas, 360, 60, 112, 0xFF6BD6DA);
      case LoginArt.dusk:
        _circle(canvas, 340, 190, 140, 0xFFF6AA86);
        final stripes = Paint()..color = background;
        for (final (top, height) in [
          (196.0, 6.0),
          (226.0, 10.0),
          (260.0, 14.0),
          (298.0, 18.0),
        ]) {
          canvas.drawRect(Rect.fromLTWH(174, top, 260, height), stripes);
        }
        canvas.drawRect(Rect.fromLTRB(174, 340, 434, bottom), stripes);
      case LoginArt.night:
        _crescent(canvas, 0xFF1D3A6C);
        _star(canvas, 261, 74, 11, 0xFFE9B44C);
        _star(canvas, 369, 238, 6, 0xFF7FE3E2);
      case LoginArt.ramadan:
        _crescent(canvas, 0xFF17525B);
        _ramadanLanterns(canvas);
      case LoginArt.nyepi:
        _candiBentar(canvas, bottom);
        _star(canvas, 330, 96, 10, 0xFFF6C65B);
        _star(canvas, 375, 52, 5, 0xB3FFFFFF);
        _star(canvas, 279, 58, 4, 0xFF7FE3E2);
      case LoginArt.imlek:
        _circle(canvas, 380, 80, 160, 0xFFC63B3D);
        _imlekLanterns(canvas);
      case LoginArt.plain:
      // Only the color; an admin's template image goes over it
    }
    canvas.restore();
  }

  static void _circle(Canvas canvas, double x, double y, double r, int color) =>
      canvas.drawCircle(Offset(x, y), r, Paint()..color = Color(color));

  static void _crescent(Canvas canvas, int color) {
    final path = Path()
      ..moveTo(325, -9.2)
      ..cubicTo(258.704, -2.044, 206.656, 50.878, 200.603, 117.284)
      ..cubicTo(194.55, 183.69, 236.173, 245.149, 300.083, 264.173)
      ..cubicTo(363.993, 283.197, 432.451, 254.506, 463.7, 195.6)
      ..cubicTo(407.384, 228.049, 335.569, 211.507, 299.123, 157.692)
      ..cubicTo(262.677, 103.877, 273.969, 31.052, 325, -9.2)
      ..close();
    canvas.drawPath(path, Paint()..color = Color(color));
  }

  /// Four-point sparkle centred on ([x], [y]) with arm length [r].
  static void _star(Canvas canvas, double x, double y, double r, int color) {
    final waist = r * 0.19;
    final path = Path()
      ..moveTo(x, y - r)
      ..lineTo(x + waist, y - waist)
      ..lineTo(x + r, y)
      ..lineTo(x + waist, y + waist)
      ..lineTo(x, y + r)
      ..lineTo(x - waist, y + waist)
      ..lineTo(x - r, y)
      ..lineTo(x - waist, y - waist)
      ..close();
    canvas.drawPath(path, Paint()..color = Color(color));
  }

  static void _ramadanLanterns(Canvas canvas) {
    const gold = Color(0xFFE9B44C);
    final string = Paint()
      ..color = gold
      ..strokeWidth = 2
      ..style = PaintingStyle.stroke;
    canvas
      ..drawLine(const Offset(330, 0), const Offset(330, 62), string)
      ..drawLine(const Offset(372, 0), const Offset(372, 112), string);
    final body = Path()
      ..addRect(const Rect.fromLTRB(321, 62, 339, 70))
      ..addPolygon(const [
        Offset(312, 70),
        Offset(348, 70),
        Offset(355, 104),
        Offset(348, 138),
        Offset(312, 138),
        Offset(305, 104),
      ], true)
      ..addRect(const Rect.fromLTRB(322, 138, 338, 146))
      ..addRect(const Rect.fromLTRB(364.8, 112, 379.2, 118.4))
      ..addPolygon(const [
        Offset(357.6, 118.4),
        Offset(386.4, 118.4),
        Offset(392, 145.6),
        Offset(386.4, 172.8),
        Offset(357.6, 172.8),
        Offset(352, 145.6),
      ], true)
      ..addRect(const Rect.fromLTRB(365.6, 172.8, 378.4, 179.2));
    canvas
      ..drawPath(body, Paint()..color = gold)
      ..drawRect(
        const Rect.fromLTRB(318, 88, 342, 120),
        Paint()..color = const Color(0xFFFCE3A6),
      )
      ..drawRect(
        const Rect.fromLTRB(362, 133, 382, 158),
        Paint()..color = const Color(0xFFFCE3A6),
      );
  }

  static void _candiBentar(Canvas canvas, double bottom) {
    Path half(double edge, double inner, double sign) {
      final steps = [
        (300.0, 0.0),
        (250.0, 8.0),
        (205.0, 16.0),
        (165.0, 24.0),
        (140.0, 34.0),
      ];
      final path = Path()..moveTo(edge, bottom);
      var x = edge;
      for (final (top, inset) in steps) {
        final next = edge + sign * inset;
        path
          ..lineTo(x, top)
          ..lineTo(next, top);
        x = next;
      }
      return path
        ..lineTo(x, 140)
        ..lineTo(inner, 140)
        ..lineTo(inner, bottom)
        ..close();
    }

    final paint = Paint()..color = const Color(0xFF33376B);
    canvas
      ..drawPath(half(250, 323, 1), paint)
      ..drawPath(half(410, 337, -1), paint);
  }

  static void _imlekLanterns(Canvas canvas) {
    const gold = Color(0xFFE9B44C);
    const dark = Color(0xFFC99232);
    final string = Paint()
      ..color = gold
      ..strokeWidth = 2
      ..style = PaintingStyle.stroke;
    final tassel = Paint()
      ..color = gold
      ..strokeWidth = 3.5
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;
    final rib = Paint()
      ..color = dark
      ..strokeWidth = 1.5
      ..style = PaintingStyle.stroke;
    canvas
      ..drawLine(const Offset(322, 0), const Offset(322, 64), string)
      ..drawLine(const Offset(365, 0), const Offset(365, 145), string)
      ..drawLine(const Offset(322, 130), const Offset(322, 158), tassel)
      ..drawLine(const Offset(365, 194), const Offset(365, 214), tassel)
      ..drawOval(
        Rect.fromCenter(center: const Offset(322, 97), width: 64, height: 54),
        Paint()..color = gold,
      )
      ..drawOval(
        Rect.fromCenter(center: const Offset(365, 170), width: 46, height: 40),
        Paint()..color = gold,
      );
    final caps = Paint()..color = dark;
    for (final rect in const [
      Rect.fromLTRB(310, 64, 334, 72),
      Rect.fromLTRB(310, 122, 334, 130),
      Rect.fromLTRB(355, 145, 375, 151),
      Rect.fromLTRB(355, 188, 375, 194),
    ]) {
      canvas.drawRect(rect, caps);
    }
    canvas
      ..drawOval(
        Rect.fromCenter(center: const Offset(322, 97), width: 30, height: 50),
        rib,
      )
      ..drawOval(
        Rect.fromCenter(center: const Offset(365, 170), width: 22, height: 36),
        rib,
      );
  }

  @override
  bool shouldRepaint(_HeroPainter old) =>
      old.art != art || old.background != background;
}
