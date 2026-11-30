import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Where the refresh token lives between launches: the iOS Keychain or, on
/// Android, storage encrypted with a key from the Android Keystore. Never in
/// SharedPreferences, which is a plain file a rooted phone or a backup can
/// read.
class TokenStore {
  TokenStore({FlutterSecureStorage? storage})
    : _storage =
          storage ??
          const FlutterSecureStorage(
            // Stays on this phone: left out of iCloud backups and of restores
            // onto another device
            iOptions: IOSOptions(
              accessibility: KeychainAccessibility.first_unlock_this_device,
            ),
          );

  final FlutterSecureStorage _storage;

  static const _key = 'auth.refresh_token';

  Future<String?> read() async {
    final token = await _storage.read(key: _key);
    if (token != null) return token;
    return _moveFromPreferences();
  }

  Future<void> write(String token) => _storage.write(key: _key, value: token);

  Future<void> delete() async {
    await _storage.delete(key: _key);
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_key);
  }

  /// Versions before this one kept the token in SharedPreferences: move it
  /// over once so nobody is signed out by the update, and wipe the old copy.
  Future<String?> _moveFromPreferences() async {
    final prefs = await SharedPreferences.getInstance();
    final legacy = prefs.getString(_key);
    if (legacy == null) return null;
    await write(legacy);
    await prefs.remove(_key);
    return legacy;
  }
}
