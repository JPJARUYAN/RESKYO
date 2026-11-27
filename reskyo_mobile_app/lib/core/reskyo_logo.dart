import 'package:flutter/material.dart';

/// RESKYO brand mark rendered natively (no runtime asset fetch). Mirrors
/// `assets/brand/reskyo-logo.svg` exactly: a shield split red / navy with a
/// red GPS pin at the center — "protection + location".
class ReskyoMark extends StatelessWidget {
  const ReskyoMark({super.key, this.size = 32});

  final double size;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(painter: _ReskyoMarkPainter()),
    );
  }
}

class _ReskyoMarkPainter extends CustomPainter {
  static const Color _red = Color(0xFFE01D25);
  static const Color _navy = Color(0xFF011A38);
  static const Color _white = Color(0xFFFFFFFF);

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.width / 100.0;
    canvas.save();
    canvas.scale(s);

    final shield = Path()
      ..moveTo(50, 6)
      ..lineTo(90, 16)
      ..lineTo(90, 54)
      ..quadraticBezierTo(90, 82, 50, 94)
      ..quadraticBezierTo(10, 82, 10, 54)
      ..lineTo(10, 16)
      ..close();

    // Red left half, navy right half.
    canvas.save();
    canvas.clipPath(Path()..addRect(const Rect.fromLTWH(0, 0, 50, 100)));
    canvas.drawPath(shield, Paint()..color = _red);
    canvas.restore();

    canvas.save();
    canvas.clipPath(Path()..addRect(const Rect.fromLTWH(50, 0, 50, 100)));
    canvas.drawPath(shield, Paint()..color = _navy);
    canvas.restore();

    // Crisp white outline.
    canvas.drawPath(
      shield,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.5
        ..strokeJoin = StrokeJoin.round
        ..color = _white,
    );

    // GPS pin (teardrop) with white center.
    final pin = Path()
      ..moveTo(50, 36)
      ..cubicTo(38.9, 36, 30, 44.9, 30, 56)
      ..cubicTo(30, 68.6, 46.2, 82.6, 50, 85.6)
      ..cubicTo(53.8, 82.6, 70, 68.6, 70, 56)
      ..cubicTo(70, 44.9, 61.1, 36, 50, 36)
      ..close();

    canvas.drawPath(pin, Paint()..color = _red);
    canvas.drawPath(
      pin,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2
        ..strokeJoin = StrokeJoin.round
        ..color = _white,
    );
    canvas.drawCircle(const Offset(50, 55), 5.5, Paint()..color = _white);

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _ReskyoMarkPainter oldDelegate) => false;
}
