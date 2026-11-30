import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/media/photo_crop_page.dart';
import 'package:mizan_go_mobile/core/media/photo_picker.dart';

/// 200x100 PNG: left half red, right half blue.
Future<Uint8List> _halves() async {
  final recorder = ui.PictureRecorder();
  final canvas = Canvas(recorder);
  canvas.drawRect(
    const Rect.fromLTWH(0, 0, 100, 100),
    Paint()..color = const Color(0xFFFF0000),
  );
  canvas.drawRect(
    const Rect.fromLTWH(100, 0, 100, 100),
    Paint()..color = const Color(0xFF0000FF),
  );
  final image = await recorder.endRecording().toImage(200, 100);
  final data = await image.toByteData(format: ui.ImageByteFormat.png);
  return data!.buffer.asUint8List();
}

/// RGBA of one pixel of a PNG.
Future<List<int>> _pixel(Uint8List png, int x, int y) async {
  final codec = await ui.instantiateImageCodec(png);
  final image = (await codec.getNextFrame()).image;
  final data = await image.toByteData(format: ui.ImageByteFormat.rawRgba);
  final i = (y * image.width + x) * 4;
  return data!.buffer.asUint8List().sublist(i, i + 4);
}

/// Pumps with real time in between until [finder] shows (image decoding
/// runs on the engine, outside the fake test clock).
Future<void> _until(WidgetTester tester, Finder finder) async {
  for (var i = 0; i < 50 && finder.evaluate().isEmpty; i++) {
    await tester.runAsync(
      () => Future<void>.delayed(const Duration(milliseconds: 20)),
    );
    await tester.pump(const Duration(milliseconds: 20));
  }
  expect(finder, findsOneWidget);
}

void main() {
  Future<PickedPhoto?> crop(
    WidgetTester tester, {
    Offset drag = Offset.zero,
  }) async {
    final bytes = (await tester.runAsync(_halves))!;
    PickedPhoto? result;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => TextButton(
            onPressed: () async => result = await Navigator.push(
              context,
              MaterialPageRoute<PickedPhoto>(
                builder: (_) => PhotoCropPage(bytes: bytes, outputSize: 100),
              ),
            ),
            child: const Text('open'),
          ),
        ),
      ),
    );
    await tester.tap(find.text('open'));
    await _until(tester, find.byType(RawImage));

    if (drag != Offset.zero) {
      await tester.drag(find.byType(InteractiveViewer), drag);
      await tester.pumpAndSettle();
    }
    await tester.tap(find.text('Use photo'));
    for (var i = 0; i < 50 && result == null; i++) {
      await tester.runAsync(
        () => Future<void>.delayed(const Duration(milliseconds: 20)),
      );
      await tester.pump(const Duration(milliseconds: 20));
    }
    return result;
  }

  testWidgets('starts centered on the photo', (tester) async {
    final photo = (await crop(tester))!;
    expect(photo.contentType, 'image/png');

    // Middle 100x100 of the 200x100 photo: red on the left, blue on the right
    final left = (await tester.runAsync(() => _pixel(photo.bytes, 10, 50)))!;
    final right = (await tester.runAsync(() => _pixel(photo.bytes, 90, 50)))!;
    expect(left.sublist(0, 3), [255, 0, 0]);
    expect(right.sublist(0, 3), [0, 0, 255]);
  });

  testWidgets('follows the drag and never leaves the photo', (tester) async {
    // Dragging far right shows the left edge of the photo: all red
    final photo = (await crop(tester, drag: const Offset(2000, 0)))!;

    final left = (await tester.runAsync(() => _pixel(photo.bytes, 5, 50)))!;
    final right = (await tester.runAsync(() => _pixel(photo.bytes, 95, 50)))!;
    expect(left.sublist(0, 3), [255, 0, 0]);
    expect(right.sublist(0, 3), [255, 0, 0]);
  });
}
