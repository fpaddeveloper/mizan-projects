import 'dart:convert';
import 'dart:io';

/// Thrown when a request fails or the body isn't valid JSON.
class FetchException implements Exception {
  const FetchException(this.uri, this.message);

  final Uri uri;
  final String message;

  @override
  String toString() => 'FetchException($uri): $message';
}

/// GETs [uri] and decodes the JSON body.
Future<Object?> fetchJson(Uri uri) async {
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  try {
    final request = await client.getUrl(uri);
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    final response = await request.close().timeout(const Duration(seconds: 15));
    final body = await response.transform(utf8.decoder).join();
    if (response.statusCode != HttpStatus.ok) {
      throw FetchException(uri, 'HTTP ${response.statusCode}');
    }
    return jsonDecode(body);
  } on FetchException {
    rethrow;
  } catch (error) {
    throw FetchException(uri, '$error');
  } finally {
    client.close();
  }
}
