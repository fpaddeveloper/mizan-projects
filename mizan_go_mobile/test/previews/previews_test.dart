import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/core/theme/app_theme.dart';
import 'package:mizan_go_mobile/previews/app_lock_preview.dart';
import 'package:mizan_go_mobile/previews/campaign_preview.dart';
import 'package:mizan_go_mobile/previews/chat_preview.dart';
import 'package:mizan_go_mobile/previews/home_preview.dart';
import 'package:mizan_go_mobile/previews/maintenance_preview.dart';
import 'package:mizan_go_mobile/previews/prayer_preview.dart';
import 'package:mizan_go_mobile/previews/signup_preview.dart';
import 'package:mizan_go_mobile/previews/dashboard_preview.dart';
import 'package:mizan_go_mobile/previews/inbox_preview.dart';
import 'package:mizan_go_mobile/previews/login_preview.dart';
import 'package:mizan_go_mobile/previews/profile_preview.dart';
import 'package:mizan_go_mobile/previews/race_preview.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Every preview opens without errors, so they keep working as the pages
/// change. What each page shows is tested next to the page itself.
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

  // Each preview with a text from its fake data (or a finder for words only a screen reader gets), to show the
  // data arrived
  final previews = <String, (Widget Function(), Object)>{
    'login': (loginPreview, 'Continue with'),
    'race': (racePreview, 'Rudi A.'),
    'inbox': (inboxPreview, 'You moved up to #4'),
    'inbox empty': (inboxEmptyPreview, 'Notifications'),
    'dashboard': (dashboardPreview, 'CASA Lock'),
    'dashboard empty': (dashboardEmptyPreview, 'Dashboard'),
    'profile': (profilePreview, 'Rudi Arman'),
    'profile without sales code': (profileNoSalesCodePreview, 'Dewi Lestari'),
    'dashboard category': (dashboardCategoryPreview, 'Funding Overview'),
    'maintenance': (maintenancePreview, 'CASA Lock Overview'),
    'signup form': (signupFormPreview, 'Complete your profile'),
    'signup waiting': (signupWaitingPreview, 'Waiting for approval'),
    'signup rejected': (signupRejectedPreview, 'Kode sales 2316'),
    'app lock maintenance': (
      appLockMaintenancePreview,
      'MIZAN sedang diperbarui',
    ),
    'app lock update': (appLockUpdatePreview, '1.2.0'),
    'call center': (callCenterPreview, 'Siti Rahmawati'),
    'chat room as requester': (chatRoomPreview, 'terima kasih banyak'),
    'chat room as agent': (chatRoomAgentPreview, 'Dashboard CASA Lock'),
    'help': (helpPreview, 'Account'),
    'campaign page': (campaignPagePreview, 'Funding Race Q4'),
    'campaign banners': (
      campaignBannersPreview,
      () => find.bySemanticsLabel('Funding Race Q4'),
    ),
    // The card is drawn by Rive; its words are in the screen reader label
    'prayer card': (
      prayerCardPreview,
      () => find.bySemanticsLabel(RegExp('Jakarta')),
    ),
    'home': (homePreview, 'Rudi'),
  };

  for (final MapEntry(key: name, value: (build, shows)) in previews.entries) {
    testWidgets('the $name preview opens and survives a hot reload', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(393, 852) * 3;
      tester.view.devicePixelRatio = 3;
      addTearDown(tester.view.reset);

      await tester.pumpWidget(
        MaterialApp(theme: AppTheme.light(), home: build()),
      );
      await _settle(tester);

      expect(_realError(tester.takeException()), isNull);
      expect(
        shows is Finder Function() ? shows() : find.textContaining('$shows'),
        findsWidgets,
      );

      // Saving a file hot reloads; the page must load again, not spin
      unawaited(tester.binding.reassembleApplication());
      await _settle(tester);
      expect(_realError(tester.takeException()), isNull);
      expect(
        shows is Finder Function() ? shows() : find.textContaining('$shows'),
        findsWidgets,
      );
      // Pages with clocks or retries leave timers; end them with the page
      await tester.pumpWidget(const SizedBox());
      await tester.pump(const Duration(minutes: 2));
    });
  }
}

/// Overflows depend on the test font, whose letters are wider than Inter;
/// the previewer shows the real ones.
Object? _realError(Object? error) =>
    error is FlutterError && error.message.contains('overflowed')
    ? null
    : error;

/// Gives the fake server time to answer, frame by frame: some pages load in
/// steps, like the Call Center after the agent's desks.
Future<void> _settle(WidgetTester tester) async {
  for (var i = 0; i < 12; i++) {
    await tester.pump(const Duration(milliseconds: 250));
  }
}
