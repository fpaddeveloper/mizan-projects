import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../l10n/l10n.dart';

/// A photo picked on this phone, in memory only.
class PickedPhoto {
  const PickedPhoto(this.bytes, this.contentType);

  final Uint8List bytes;
  final String contentType;
}

/// The user picked something we can't send. [message] can be shown as is.
class PhotoPickException implements Exception {
  const PhotoPickException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// Asks camera or gallery, then returns the photo scaled to [maxSide] pixels,
/// or null when the user cancels.
///
/// The picker's temporary copy is deleted right away, so the photo only stays
/// in memory. The server still checks and redraws everything it receives.
Future<PickedPhoto?> pickPhoto(
  BuildContext context, {
  required double maxSide,
  int maxBytes = 10 * 1024 * 1024,
}) async {
  final source = await showModalBottomSheet<ImageSource>(
    context: context,
    builder: (context) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ListTile(
            leading: const Icon(Icons.photo_camera_outlined),
            title: Text(context.l10n.photoTake),
            onTap: () => Navigator.pop(context, ImageSource.camera),
          ),
          ListTile(
            leading: const Icon(Icons.photo_library_outlined),
            title: Text(context.l10n.photoGallery),
            onTap: () => Navigator.pop(context, ImageSource.gallery),
          ),
        ],
      ),
    ),
  );
  if (source == null) return null;

  final XFile? file;
  try {
    file = await ImagePicker().pickImage(
      source: source,
      maxWidth: maxSide,
      maxHeight: maxSide,
      imageQuality: 85,
      // No location or other metadata, and no full photo library access on iOS
      requestFullMetadata: false,
    );
  } catch (error) {
    throw PhotoPickException(
      source == ImageSource.camera
          ? l10nNow.photoCameraDenied
          : l10nNow.photoLibraryDenied,
    );
  }
  if (file == null) return null;

  final Uint8List bytes;
  try {
    bytes = await file.readAsBytes();
  } finally {
    try {
      await File(file.path).delete();
    } catch (_) {}
  }

  final type = photoContentType(bytes);
  if (type == null) {
    throw PhotoPickException(l10nNow.photoWrongType);
  }
  if (bytes.length > maxBytes) {
    throw PhotoPickException(l10nNow.photoTooLarge);
  }
  return PickedPhoto(bytes, type);
}

/// `image/jpeg`, `image/png` or `image/webp` from the first bytes, or null
/// for anything else.
String? photoContentType(Uint8List bytes) {
  bool starts(List<int> sig, [int offset = 0]) {
    if (bytes.length < offset + sig.length) return false;
    for (var i = 0; i < sig.length; i++) {
      if (bytes[offset + i] != sig[i]) return false;
    }
    return true;
  }

  if (starts([0xFF, 0xD8, 0xFF])) return 'image/jpeg';
  if (starts([0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A])) {
    return 'image/png';
  }
  if (starts([0x52, 0x49, 0x46, 0x46]) && starts([0x57, 0x45, 0x42, 0x50], 8)) {
    return 'image/webp';
  }
  return null;
}
