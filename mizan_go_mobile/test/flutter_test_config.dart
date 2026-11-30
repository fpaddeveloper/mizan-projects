import 'dart:async';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:mizan_go_mobile/core/prayer/prayer_setup.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

/// Every test starts with an empty Keychain / Keystore, in memory, and the
/// prayer card without Rive (tests run without the native library).
Future<void> testExecutable(FutureOr<void> Function() testMain) async {
  FlutterSecureStorage.setMockInitialValues({});
  setUpPrayer();
  MizanPrayer.riveEnabled = false;
  await testMain();
}
