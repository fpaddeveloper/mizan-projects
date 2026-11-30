import 'dart:async';

import 'package:flutter/material.dart';
import 'package:rive/rive.dart';

import 'app.dart';
import 'core/l10n/app_locale.dart';
import 'core/prayer/prayer_setup.dart';
import 'core/push/local_notifications.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await RiveNative.init();
  await AppLocale.instance.load();
  setUpPrayer();
  // Channels must exist before a push arrives so it rings with the Mizan sound
  unawaited(LocalNotifications.instance.init());
  runApp(const MizanApp());
}
