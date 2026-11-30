import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:local_auth/local_auth.dart';

import '../l10n/l10n.dart';

/// Which biometric the phone has, for the button text.
enum BiometricKind {
  face,
  fingerprint,
  other;

  String get label => switch (this) {
    face => Platform.isIOS ? 'Face ID' : _strings.biometricFaceUnlock,
    fingerprint => Platform.isIOS ? 'Touch ID' : _strings.biometricFingerprint,
    other => _strings.biometricOther,
  };

  static AppLocalizations get _strings => AppLocale.instance.strings;
}

/// Face ID, Touch ID or fingerprint, to open a saved session without
/// typing the password again.
class BiometricUnlock {
  BiometricUnlock([LocalAuthentication? auth])
    : _auth = auth ?? LocalAuthentication();

  final LocalAuthentication _auth;

  /// The enrolled biometric, or `null` when the phone has none set up.
  Future<BiometricKind?> available() async {
    try {
      if (!await _auth.isDeviceSupported()) return null;
      final kinds = await _auth.getAvailableBiometrics();
      if (kinds.isEmpty) return null;
      if (kinds.contains(BiometricType.face)) return BiometricKind.face;
      if (kinds.contains(BiometricType.fingerprint)) {
        return BiometricKind.fingerprint;
      }
      return BiometricKind.other;
    } catch (error) {
      debugPrint('Biometrics unavailable: $error');
      return null;
    }
  }

  /// Shows the system prompt; `false` when the person cancels or it fails.
  Future<bool> authenticate() async {
    try {
      return await _auth.authenticate(
        localizedReason: AppLocale.instance.strings.biometricReason,
        persistAcrossBackgrounding: true,
      );
    } on LocalAuthException catch (error) {
      debugPrint('Biometric login failed: ${error.code}');
      return false;
    }
  }
}
