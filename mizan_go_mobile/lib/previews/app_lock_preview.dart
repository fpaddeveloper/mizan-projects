import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../core/app_gate/app_gate.dart';
import '../features/app_lock/app_lock_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Maintenance',
  group: 'App lock',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget appLockMaintenancePreview() => Fresh(
  () => AppLockPage(
    gate: _FixedGate(
      AppGateStatus.fromJson({
        'reason': 'maintenance',
        'maintenance': {
          'message':
              'MIZAN sedang diperbarui dengan perbaikan terbaru. '
              'Terima kasih sudah menunggu.',
          'ends_at': '2026-11-21T01:00:00Z',
        },
      }),
    ),
  ),
);

@Preview(
  name: 'Update required',
  group: 'App lock',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget appLockUpdatePreview() => Fresh(
  () => AppLockPage(
    gate: _FixedGate(
      AppGateStatus.fromJson({
        'reason': 'update_required',
        'update': {
          'current_version': '1.0.0',
          'min_version': '1.2.0',
          'latest_version': '1.3.0',
          'store_url':
              'https://play.google.com/store/apps/details?id=com.mizan.go',
          'message': 'Versi baru membawa perbaikan login dan Dashboard.',
        },
      }),
    ),
  ),
);

/// Always answers [fixed]; "Try again" only spins for a moment.
class _FixedGate extends AppGate {
  _FixedGate(this.fixed) : super(apiBaseUrl: '');

  final AppGateStatus fixed;
  bool _busy = false;

  @override
  AppGateStatus get status => fixed;

  @override
  bool get ready => true;

  @override
  bool get checking => _busy;

  @override
  String? get version => '1.0.0';

  @override
  Future<void> check() async {
    _busy = true;
    notifyListeners();
    await Future<void>.delayed(const Duration(seconds: 1));
    _busy = false;
    notifyListeners();
  }
}
