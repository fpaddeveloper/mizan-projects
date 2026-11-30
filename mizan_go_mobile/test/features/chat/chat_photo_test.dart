import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/media/photo_picker.dart';
import 'package:mizan_go_mobile/features/chat/domain/chat_models.dart';

void main() {
  Map<String, Object?> message(Object? image, {String body = ''}) => {
    'id': 7,
    'conversation_id': 'c1',
    'kind': 'image',
    'body': body,
    'image': image,
    'created_at': '2026-11-11T10:00:00+07:00',
  };

  test('photo message keeps only a valid id', () {
    final ok = ChatMessage.fromJson(
      message({
        'id': '0f8fad5b-d9cb-469f-a165-70867728950e',
        'width': 400,
        'height': 300,
      }),
    );
    expect(ok.kind, MessageKind.image);
    expect(ok.image?.id, '0f8fad5b-d9cb-469f-a165-70867728950e');
    expect(ok.image?.aspectRatio, closeTo(4 / 3, 0.001));

    // Anything that could change the download path is dropped
    for (final id in ['../../me', 'https://evil.test/x', 'abc', 42]) {
      expect(
        ChatMessage.fromJson(message({'id': id})).image,
        isNull,
        reason: '$id',
      );
    }
  });

  test('photo preview for lists and banners', () {
    expect(ChatMessage.fromJson(message(null)).preview, '📷 Photo');
    expect(
      ChatMessage.fromJson(message(null, body: 'Bukti')).preview,
      '📷 Bukti',
    );
  });

  test('photo type comes from the bytes', () {
    Uint8List b(List<int> v) => Uint8List.fromList([...v, 0, 0, 0, 0]);

    expect(photoContentType(b([0xFF, 0xD8, 0xFF, 0xE0])), 'image/jpeg');
    expect(
      photoContentType(b([0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A])),
      'image/png',
    );
    expect(
      photoContentType(
        b([0x52, 0x49, 0x46, 0x46, 1, 2, 3, 4, 0x57, 0x45, 0x42, 0x50]),
      ),
      'image/webp',
    );
    expect(photoContentType(b('<svg>'.codeUnits)), isNull);
    expect(photoContentType(b('GIF89a'.codeUnits)), isNull);
    expect(photoContentType(Uint8List(0)), isNull);
  });
}
