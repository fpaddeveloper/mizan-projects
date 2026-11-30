import 'dart:io';

import 'package:flutter/foundation.dart';

/// Downloads [uri] and returns its bytes, or `null` on any failure.
Future<Uint8List?> fetchBytes(Uri uri) async {
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.getUrl(uri);
    final response = await request.close();
    if (response.statusCode != HttpStatus.ok) return null;
    return await consolidateHttpClientResponseBytes(response);
  } catch (error) {
    debugPrint('fetchBytes failed for $uri: $error');
    return null;
  } finally {
    client.close();
  }
}
