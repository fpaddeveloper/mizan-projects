import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_dimens.dart';
import '../theme/app_theme.dart';
import 'photo_picker.dart';
import '../l10n/l10n.dart';

/// Lets the user drag and pinch a photo inside a round frame, then returns
/// the framed square as a PNG (in memory, nothing written to the phone).
/// Pops with null when cancelled.
class PhotoCropPage extends StatefulWidget {
  const PhotoCropPage({super.key, required this.bytes, this.outputSize = 768});

  final Uint8List bytes;

  /// Width and height of the result, in pixels.
  final int outputSize;

  @override
  State<PhotoCropPage> createState() => _PhotoCropPageState();
}

class _PhotoCropPageState extends State<PhotoCropPage> {
  final _transform = TransformationController();
  ui.Image? _image;
  bool _failed = false;
  bool _saving = false;

  /// Side of the square frame, and the image size that just covers it.
  double _frame = 0;
  Size _fitted = Size.zero;

  @override
  void initState() {
    super.initState();
    _decode();
  }

  @override
  void dispose() {
    _transform.dispose();
    _image?.dispose();
    super.dispose();
  }

  Future<void> _decode() async {
    try {
      final codec = await ui.instantiateImageCodec(widget.bytes);
      final frame = await codec.getNextFrame();
      codec.dispose();
      if (!mounted) {
        frame.image.dispose();
        return;
      }
      setState(() => _image = frame.image);
    } catch (error) {
      debugPrint('Photo decode failed: $error');
      if (mounted) setState(() => _failed = true);
    }
  }

  /// Sizes the image to cover the frame and centers it. Runs again when the
  /// frame size changes (e.g. rotation), which resets the zoom.
  void _layout(double frame) {
    final image = _image;
    if (image == null || frame == _frame) return;
    _frame = frame;
    final cover =
        frame / (image.width < image.height ? image.width : image.height);
    _fitted = Size(image.width * cover, image.height * cover);
    _transform.value = Matrix4.translationValues(
      -(_fitted.width - frame) / 2,
      -(_fitted.height - frame) / 2,
      0,
    );
  }

  Future<void> _done() async {
    final image = _image;
    if (image == null || _saving) return;
    setState(() => _saving = true);
    try {
      // What the frame shows, in the image's own pixels
      final m = _transform.value;
      final scale = m.getMaxScaleOnAxis();
      final t = m.getTranslation();
      final toImage = image.width / _fitted.width;
      final side = _frame / scale * toImage;
      final source = Rect.fromLTWH(
        -t.x / scale * toImage,
        -t.y / scale * toImage,
        side,
        side,
      );

      final out = widget.outputSize.toDouble();
      final recorder = ui.PictureRecorder();
      Canvas(recorder).drawImageRect(
        image,
        source,
        Rect.fromLTWH(0, 0, out, out),
        Paint()..filterQuality = FilterQuality.high,
      );
      final picture = recorder.endRecording();
      final cropped = await picture.toImage(
        widget.outputSize,
        widget.outputSize,
      );
      picture.dispose();
      final data = await cropped.toByteData(format: ui.ImageByteFormat.png);
      cropped.dispose();
      if (!mounted) return;
      Navigator.pop(
        context,
        PickedPhoto(data!.buffer.asUint8List(), 'image/png'),
      );
    } catch (error) {
      debugPrint('Photo crop failed: $error');
      if (mounted) {
        setState(() => _saving = false);
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10nNow.photoUnusable)));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        title: Text(context.l10n.photoAdjust),
      ),
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            Expanded(child: _editor()),
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.page,
                AppSpacing.sm,
                AppSpacing.page,
                AppSpacing.lg,
              ),
              child: Column(
                children: [
                  Text(
                    context.l10n.photoAdjustHint,
                    style: AppText.caption.copyWith(color: Colors.white70),
                  ),
                  const SizedBox(height: AppSpacing.lg),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: _saving
                              ? null
                              : () => Navigator.pop(context),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.white,
                            side: const BorderSide(color: Colors.white38),
                            minimumSize: const Size.fromHeight(48),
                          ),
                          child: Text(context.l10n.commonCancel),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: FilledButton(
                          onPressed: _image == null || _saving ? null : _done,
                          style: FilledButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            minimumSize: const Size.fromHeight(48),
                          ),
                          child: _saving
                              ? const SizedBox.square(
                                  dimension: 20,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : Text(context.l10n.photoUse),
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

  Widget _editor() {
    if (_failed) {
      return Center(
        child: Text(
          context.l10n.photoNotOpened,
          style: AppText.body.copyWith(color: Colors.white70),
        ),
      );
    }
    final image = _image;
    if (image == null) {
      return const Center(
        child: CircularProgressIndicator(color: Colors.white),
      );
    }
    return LayoutBuilder(
      builder: (context, constraints) {
        final frame = (constraints.biggest.shortestSide - AppSpacing.page * 2)
            .clamp(120.0, 520.0);
        _layout(frame);
        return Center(
          child: SizedBox.square(
            dimension: frame,
            child: Stack(
              children: [
                // The image can never be moved or shrunk past the frame edges
                InteractiveViewer(
                  transformationController: _transform,
                  constrained: false,
                  boundaryMargin: EdgeInsets.zero,
                  minScale: 1,
                  maxScale: 6,
                  child: SizedBox.fromSize(
                    size: _fitted,
                    child: RawImage(image: image, fit: BoxFit.fill),
                  ),
                ),
                const Positioned.fill(
                  child: IgnorePointer(
                    child: CustomPaint(painter: _RoundMask()),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

/// Darkens the corners outside the circle that will be the profile photo.
class _RoundMask extends CustomPainter {
  const _RoundMask();

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    final circle = Path()..addOval(rect.deflate(1));
    final shade = Path.combine(
      PathOperation.difference,
      Path()..addRect(rect),
      circle,
    );
    canvas.drawPath(
      shade,
      Paint()..color = Colors.black.withValues(alpha: 0.55),
    );
    canvas.drawPath(
      circle,
      Paint()
        ..color = Colors.white.withValues(alpha: 0.8)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.5,
    );
  }

  @override
  bool shouldRepaint(_RoundMask oldDelegate) => false;
}
