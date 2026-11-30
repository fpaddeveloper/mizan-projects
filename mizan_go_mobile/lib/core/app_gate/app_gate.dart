import 'dart:async';
import 'dart:io';

import 'package:flutter/widgets.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../config/app_config.dart';
import '../net/http_json.dart';

/// Why the app can't be used right now.
enum AppLockReason { maintenance, updateRequired }

/// What `GET /api/app/status` says about this build.
@immutable
class AppGateStatus {
  const AppGateStatus({
    this.reason,
    this.maintenanceMessage,
    this.maintenanceEndsAt,
    this.updateRecommended = false,
    this.currentVersion,
    this.minVersion,
    this.latestVersion,
    this.storeUrl,
    this.updateMessage,
  });

  factory AppGateStatus.fromJson(Map<String, Object?> json) {
    final maintenance =
        (json['maintenance'] as Map?)?.cast<String, Object?>() ?? {};
    final update = (json['update'] as Map?)?.cast<String, Object?>() ?? {};
    final store = update['store_url'] as String?;
    return AppGateStatus(
      reason: switch (json['reason']) {
        'maintenance' => AppLockReason.maintenance,
        'update_required' => AppLockReason.updateRequired,
        _ => null,
      },
      maintenanceMessage: maintenance['message'] as String?,
      maintenanceEndsAt: DateTime.tryParse(
        maintenance['ends_at'] as String? ?? '',
      ),
      updateRecommended: update['recommended'] == true,
      currentVersion: update['current_version'] as String?,
      minVersion: update['min_version'] as String?,
      latestVersion: update['latest_version'] as String?,
      storeUrl: store == null ? null : Uri.tryParse(store),
      updateMessage: update['message'] as String?,
    );
  }

  static const open = AppGateStatus();

  final AppLockReason? reason;
  final String? maintenanceMessage;
  final DateTime? maintenanceEndsAt;
  final bool updateRecommended;
  final String? currentVersion;
  final String? minVersion;
  final String? latestVersion;
  final Uri? storeUrl;
  final String? updateMessage;

  bool get locked => reason != null;
}

/// Keeps the app shut while the server says it is in maintenance or this
/// version is too old. Asks on start, when the app comes back to the front,
/// every minute while locked, and right away when any API call is refused.
/// When the server can't be reached the app stays usable.
class AppGate extends ChangeNotifier with WidgetsBindingObserver {
  AppGate({
    this.apiBaseUrl = AppConfig.apiBaseUrl,
    this.accessToken,
    this.recheckEvery = const Duration(minutes: 1),
  });

  final String apiBaseUrl;

  /// Lets admins through during maintenance when the server knows who asks.
  final String? Function()? accessToken;
  final Duration recheckEvery;

  static const _skippedKey = 'app_gate.skipped_update';

  AppGateStatus _status = AppGateStatus.open;
  bool _ready = false;
  bool _checking = false;
  String? _platform;
  String? _version;
  Timer? _timer;

  AppGateStatus get status => _status;

  /// The first check finished (or gave up), so the app knows what to show.
  bool get ready => _ready;
  bool get checking => _checking;
  String? get version => _version;

  Future<void> start() async {
    try {
      final info = await PackageInfo.fromPlatform();
      _version = info.version;
    } catch (error) {
      debugPrint('App version unknown: $error');
    }
    _platform = Platform.isIOS
        ? 'ios'
        : (Platform.isAndroid ? 'android' : null);
    HttpJsonHooks.headers = {
      'X-App-Platform': ?_platform,
      'X-App-Version': ?_version,
    };
    HttpJsonHooks.onAppLocked = (json) => _apply(AppGateStatus.fromJson(json));
    WidgetsBinding.instance.addObserver(this);
    await check().timeout(const Duration(seconds: 8), onTimeout: () {});
    _ready = true;
    notifyListeners();
  }

  Future<void> check() async {
    if (_checking) return;
    _checking = true;
    notifyListeners();
    try {
      final token = accessToken?.call();
      final json = await httpJson(
        'GET',
        Uri.parse('$apiBaseUrl/api/app/status').replace(
          queryParameters: {'platform': ?_platform, 'version': ?_version},
        ),
        bearer: token,
      );
      if (json is Map) {
        _apply(AppGateStatus.fromJson(json.cast<String, Object?>()));
      }
    } catch (error) {
      debugPrint('App status not checked: $error');
    } finally {
      _checking = false;
      notifyListeners();
    }
  }

  /// An optional update the user hasn't skipped yet.
  Future<bool> shouldOfferUpdate() async {
    final latest = _status.latestVersion;
    if (!_status.updateRecommended ||
        latest == null ||
        _status.storeUrl == null) {
      return false;
    }
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_skippedKey) != latest;
  }

  Future<void> skipUpdate() async {
    final latest = _status.latestVersion;
    if (latest == null) return;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_skippedKey, latest);
  }

  @visibleForTesting
  void debugSetStatus(AppGateStatus next) => _apply(next);

  void _apply(AppGateStatus next) {
    _status = next;
    _timer?.cancel();
    if (next.locked) _timer = Timer.periodic(recheckEvery, (_) => check());
    notifyListeners();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) check();
  }

  @override
  void dispose() {
    _timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    HttpJsonHooks.onAppLocked = null;
    super.dispose();
  }
}
