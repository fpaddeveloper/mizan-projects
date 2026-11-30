import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/core/theme/app_theme.dart';
import 'package:mizan_go_mobile/previews/home_preview.dart';
import 'package:mizan_go_mobile/previews/login_preview.dart';
import 'package:mizan_go_mobile/previews/race_preview.dart';
import 'package:mizan_go_mobile/previews/dashboard_preview.dart';
import 'package:mizan_go_mobile/previews/profile_preview.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Turning the phone or tablet swaps the layouts (bottom bar or side rail,
/// one column or two); every main page must survive it, such as Home's race
/// card that once listened to its stream twice.
void main() {
  setUpAll(() => RiveArtboard.enabled = false);
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    PackageInfo.setMockInitialValues(
      appName: 'Mizan',
      packageName: 'id.mizan',
      version: '1.0.0',
      buildNumber: '1',
      buildSignature: '',
    );
  });
  final pages = <String, Widget Function()>{
    'home': homePreview,
    'login': loginPreview,
    'race': racePreview,
    'dashboard': dashboardPreview,
    'profile': profilePreview,
  };
  for (final MapEntry(key: name, value: build) in pages.entries) {
    testWidgets('$name turns between sizes without errors', (tester) async {
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.reset);
      const sizes = [
        Size(704, 1280), // tablet portrait beside the rail
        Size(1184, 800), // tablet landscape beside the rail
        Size(393, 852), // phone portrait
        Size(830, 411), // phone landscape beside the rail
        Size(556, 360), // small phone landscape beside the rail
        Size(704, 1280),
      ];
      tester.view.physicalSize = sizes.first;
      await tester.pumpWidget(
        MaterialApp(theme: AppTheme.light(), home: build()),
      );
      for (final size in sizes) {
        tester.view.physicalSize = size;
        for (var i = 0; i < 8; i++) {
          await tester.pump(const Duration(milliseconds: 250));
        }
        final error = tester.takeException();
        expect(
          error is FlutterError && error.message.contains('overflowed')
              ? null
              : error,
          isNull,
          reason: '$size',
        );
      }
      await tester.pumpWidget(const SizedBox());
      await tester.pump(const Duration(minutes: 2));
    });
  }
}
