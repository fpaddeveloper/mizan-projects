import 'dart:convert';
import 'dart:io';
import 'dart:math';
import 'dart:typed_data';

import 'package:flutter/foundation.dart';

import '../l10n/app_locale.dart';

/// A failed HTTP call. [status] is null when the server wasn't reached.
class HttpJsonException implements Exception {
  const HttpJsonException(this.uri, this.status, this.body);

  final Uri uri;
  final int? status;
  final Object? body;

  bool get isUnauthorized => status == HttpStatus.unauthorized;

  /// The server refused because the app is in maintenance or too old.
  bool get isAppLocked {
    final body = this.body;
    return (status == 503 || status == 426) &&
        body is Map &&
        (body['code'] == 'maintenance' || body['code'] == 'update_required');
  }

  @override
  String toString() => 'HttpJsonException($status, $uri): $body';
}

/// App-wide settings for every call to mizan_go_server.
abstract final class HttpJsonHooks {
  /// Sent with every request, e.g. the app's platform and version.
  static Map<String, String> headers = const {};

  /// Called with the server's `app` status when it refuses a call because the
  /// app is in maintenance or must be updated.
  static void Function(Map<String, Object?> status)? onAppLocked;

  static void _apply(HttpClientRequest request) {
    // The server answers in the app's language where it has the text
    request.headers.set(
      HttpHeaders.acceptLanguageHeader,
      AppLocale.instance.current.languageCode,
    );
    headers.forEach(request.headers.set);
  }

  static void _check(int status, Object? body) {
    if (status != 503 && status != 426) return;
    if (body is! Map) return;
    final code = body['code'];
    final app = body['app'];
    if ((code == 'maintenance' || code == 'update_required') && app is Map) {
      onAppLocked?.call(app.cast<String, Object?>());
    }
  }
}

/// Sends a request and decodes the JSON reply. The body is either a [form]
/// or [json]. Throws [HttpJsonException] for non-2xx replies or network
/// errors.
Future<Object?> httpJson(
  String method,
  Uri uri, {
  String? bearer,
  Map<String, String>? form,
  Object? json,
}) async {
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.openUrl(method, uri);
    HttpJsonHooks._apply(request);
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    if (bearer != null) {
      request.headers.set(HttpHeaders.authorizationHeader, 'Bearer $bearer');
    }
    if (form != null) {
      request.headers.contentType = ContentType(
        'application',
        'x-www-form-urlencoded',
        charset: 'utf-8',
      );
      request.write(Uri(queryParameters: form).query);
    } else if (json != null) {
      request.headers.contentType = ContentType.json;
      request.write(jsonEncode(json));
    }
    final response = await request.close().timeout(const Duration(seconds: 20));
    final text = await response.transform(utf8.decoder).join();
    final body = text.isEmpty ? null : _tryDecode(text);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      HttpJsonHooks._check(response.statusCode, body);
      throw HttpJsonException(uri, response.statusCode, body);
    }
    return body;
  } on HttpJsonException {
    rethrow;
  } catch (error) {
    throw HttpJsonException(uri, null, '$error');
  } finally {
    client.close();
  }
}

Object? _tryDecode(String text) {
  try {
    return jsonDecode(text);
  } on FormatException {
    return text;
  }
}

/// A file in a multipart upload.
class UploadFile {
  const UploadFile({
    required this.field,
    required this.filename,
    required this.contentType,
    required this.bytes,
  });

  final String field;
  final String filename;
  final String contentType;
  final Uint8List bytes;
}

/// Sends [fields] and [files] as `multipart/form-data` and decodes the JSON
/// reply. Same errors as [httpJson].
Future<Object?> httpMultipart(
  Uri uri, {
  String? bearer,
  Map<String, String> fields = const {},
  List<UploadFile> files = const [],
}) async {
  final boundary = 'mizan-${_randomHex(16)}';
  final body = BytesBuilder(copy: false);
  void text(String value) => body.add(utf8.encode(value));
  for (final MapEntry(:key, :value) in fields.entries) {
    text('--$boundary\r\n');
    text('Content-Disposition: form-data; name="$key"\r\n\r\n');
    text('$value\r\n');
  }
  for (final file in files) {
    text('--$boundary\r\n');
    text(
      'Content-Disposition: form-data; name="${file.field}"; '
      'filename="${file.filename}"\r\n',
    );
    text('Content-Type: ${file.contentType}\r\n\r\n');
    body.add(file.bytes);
    text('\r\n');
  }
  text('--$boundary--\r\n');
  final bytes = body.takeBytes();

  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.postUrl(uri);
    HttpJsonHooks._apply(request);
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    if (bearer != null) {
      request.headers.set(HttpHeaders.authorizationHeader, 'Bearer $bearer');
    }
    request.headers.contentType = ContentType(
      'multipart',
      'form-data',
      parameters: {'boundary': boundary},
    );
    request.contentLength = bytes.length;
    request.add(bytes);
    final response = await request.close().timeout(const Duration(seconds: 90));
    final text = await response.transform(utf8.decoder).join();
    final decoded = text.isEmpty ? null : _tryDecode(text);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      HttpJsonHooks._check(response.statusCode, decoded);
      throw HttpJsonException(uri, response.statusCode, decoded);
    }
    return decoded;
  } on HttpJsonException {
    rethrow;
  } catch (error) {
    throw HttpJsonException(uri, null, '$error');
  } finally {
    client.close();
  }
}

/// GETs [uri] and returns the body as bytes. Same errors as [httpJson].
Future<Uint8List> httpBytes(Uri uri, {String? bearer}) async {
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.getUrl(uri);
    HttpJsonHooks._apply(request);
    if (bearer != null) {
      request.headers.set(HttpHeaders.authorizationHeader, 'Bearer $bearer');
    }
    final response = await request.close().timeout(const Duration(seconds: 30));
    if (response.statusCode != HttpStatus.ok) {
      await response.drain<void>();
      throw HttpJsonException(uri, response.statusCode, null);
    }
    return await consolidateHttpClientResponseBytes(response);
  } on HttpJsonException {
    rethrow;
  } catch (error) {
    throw HttpJsonException(uri, null, '$error');
  } finally {
    client.close();
  }
}

String _randomHex(int bytes) {
  final random = Random.secure();
  return [
    for (var i = 0; i < bytes; i++)
      random.nextInt(256).toRadixString(16).padLeft(2, '0'),
  ].join();
}
