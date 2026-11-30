import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/app_gate/app_gate.dart';
import 'package:mizan_go_mobile/core/net/http_json.dart';
import 'package:mizan_go_mobile/features/app_lock/app_lock_page.dart';

void main() {
  test('reads a required update from the server status', () {
    final status = AppGateStatus.fromJson({
      'locked': true,
      'reason': 'update_required',
      'maintenance': {'active': false, 'message': null, 'ends_at': null},
      'update': {
        'required': true,
        'recommended': false,
        'current_version': '1.0.0',
        'min_version': '1.2.0',
        'latest_version': '1.3.0',
        'store_url':
            'https://play.google.com/store/apps/details?id=com.mizan.go',
        'message': 'New things inside.',
      },
    });

    expect(status.locked, isTrue);
    expect(status.reason, AppLockReason.updateRequired);
    expect(status.minVersion, '1.2.0');
    expect(status.storeUrl?.host, 'play.google.com');
  });

  test('an open status does not lock', () {
    final status = AppGateStatus.fromJson({'locked': false, 'reason': null});

    expect(status.locked, isFalse);
  });

  test('a refused API call locks the app straight away', () {
    final gate = AppGate(recheckEvery: const Duration(hours: 1));
    HttpJsonHooks.onAppLocked = (json) =>
        gate.debugSetStatus(AppGateStatus.fromJson(json));

    final error = HttpJsonException(Uri.parse('http://api.test/api/me'), 503, {
      'code': 'maintenance',
      'app': {
        'reason': 'maintenance',
        'maintenance': {'message': 'Back soon'},
      },
    });
    expect(error.isAppLocked, isTrue);
    HttpJsonHooks.onAppLocked!(
      ((error.body! as Map)['app'] as Map).cast<String, Object?>(),
    );

    expect(gate.status.reason, AppLockReason.maintenance);
    expect(gate.status.maintenanceMessage, 'Back soon');
    gate.debugSetStatus(AppGateStatus.open);
  });

  testWidgets('maintenance screen shows the message and the expected time', (
    tester,
  ) async {
    final gate = AppGate(recheckEvery: const Duration(hours: 1))
      ..debugSetStatus(
        AppGateStatus(
          reason: AppLockReason.maintenance,
          maintenanceMessage: 'Upgrading servers',
          maintenanceEndsAt: DateTime.utc(2026, 11, 14, 5),
        ),
      );

    await tester.pumpWidget(MaterialApp(home: AppLockPage(gate: gate)));

    expect(find.text('UNDER MAINTENANCE'), findsOneWidget);
    expect(find.text('Upgrading servers'), findsOneWidget);
    expect(find.textContaining('12:00 WIB'), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
    gate.debugSetStatus(AppGateStatus.open);
  });

  testWidgets('update screen shows the versions and a store button', (
    tester,
  ) async {
    final gate = AppGate(recheckEvery: const Duration(hours: 1))
      ..debugSetStatus(
        AppGateStatus(
          reason: AppLockReason.updateRequired,
          currentVersion: '1.0.0',
          minVersion: '1.2.0',
          storeUrl: Uri.parse('https://play.google.com/x'),
        ),
      );

    await tester.pumpWidget(MaterialApp(home: AppLockPage(gate: gate)));

    expect(find.text('UPDATE REQUIRED'), findsOneWidget);
    expect(find.text('1.0.0'), findsOneWidget);
    expect(find.text('1.2.0 or newer'), findsOneWidget);
    expect(find.text('Update now'), findsOneWidget);
    expect(find.text('I already updated'), findsOneWidget);
    gate.debugSetStatus(AppGateStatus.open);
  });
}
