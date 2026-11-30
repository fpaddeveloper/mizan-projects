import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/token_store.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({});
    SharedPreferences.setMockInitialValues({});
  });

  test('the token is kept in secure storage, not SharedPreferences', () async {
    final store = TokenStore();
    await store.write('refresh');
    expect(await store.read(), 'refresh');
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.containsKey('auth.refresh_token'), isFalse);
    expect(
      await const FlutterSecureStorage().read(key: 'auth.refresh_token'),
      'refresh',
    );
  });

  test('a token from an older version moves over once', () async {
    SharedPreferences.setMockInitialValues({'auth.refresh_token': 'old'});
    final store = TokenStore();
    expect(await store.read(), 'old');
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.containsKey('auth.refresh_token'), isFalse);
    expect(
      await const FlutterSecureStorage().read(key: 'auth.refresh_token'),
      'old',
    );
  });

  test('deleting removes both copies', () async {
    SharedPreferences.setMockInitialValues({'auth.refresh_token': 'old'});
    final store = TokenStore();
    await store.write('new');
    await store.delete();
    expect(await store.read(), isNull);
  });
}
