import 'dart:typed_data';

import '../domain/chat_models.dart';
import 'chat_api.dart';

/// Chat photos downloaded this session, kept in memory only so nothing from
/// a chat is written to the phone's storage. Cleared on sign-out.
class ChatImageCache {
  ChatImageCache(this.api, {this.maxBytes = 48 * 1024 * 1024});

  final ChatApi api;
  final int maxBytes;

  // Insertion order = least recently used first
  final _entries = <String, Uint8List>{};
  final _loading = <String, Future<Uint8List>>{};
  int _size = 0;

  Future<Uint8List> load(ChatImageRef image, {bool thumb = false}) {
    final key = '${image.id}:${thumb ? 't' : 'f'}';
    final hit = _entries.remove(key);
    if (hit != null) {
      _entries[key] = hit;
      return Future.value(hit);
    }
    return _loading[key] ??= api
        .imageBytes(image, thumb: thumb)
        .then((bytes) {
          _put(key, bytes);
          return bytes;
        })
        .whenComplete(() => _loading.remove(key));
  }

  void _put(String key, Uint8List bytes) {
    _entries[key] = bytes;
    _size += bytes.length;
    while (_size > maxBytes && _entries.length > 1) {
      final oldest = _entries.keys.first;
      _size -= _entries.remove(oldest)!.length;
    }
  }

  void clear() {
    _entries.clear();
    _loading.clear();
    _size = 0;
  }
}
