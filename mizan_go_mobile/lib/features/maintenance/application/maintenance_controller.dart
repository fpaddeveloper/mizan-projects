import 'package:flutter/foundation.dart';

import '../../../core/auth/auth_session.dart';
import '../../dashboard/domain/dashboard_models.dart';
import '../domain/maintenance_models.dart';

/// Dashboards delegated to the signed-in user, and the reports users sent
/// about them (every report, for the helpdesk). Every day at 06:00 WIB the
/// server takes the dashboards down; users see "not available yet" until
/// every maintainer of one checked it and tapped Finish. Shared by the Home
/// card and the maintenance page.
class MaintenanceController extends ChangeNotifier {
  MaintenanceController(this.session);

  final AuthSession session;

  List<Dashboard> _dashboards = const [];
  Map<int, List<MaintenanceCheck>> _checks = const {};
  List<MaintenanceReport> _reports = const [];
  DateTime? _nextTakedown;
  bool _helpdesk = false;

  /// In admin order. Empty = this user maintains nothing.
  List<Dashboard> get dashboards => _dashboards;

  /// Open reports, newest first.
  List<MaintenanceReport> get reports => _reports;

  /// Reports that still need this user to act.
  List<MaintenanceReport> get newReports =>
      _reports.where((r) => !r.waiting).toList();

  /// When the server takes them down again (06:00 WIB).
  DateTime? get nextTakedown => _nextTakedown;

  /// The admin made this user the helpdesk, who takes every report.
  bool get isHelpdesk => _helpdesk;

  /// Whether this user has anything here: dashboards, or every report.
  bool get isMaintainer => _dashboards.isNotEmpty || _helpdesk;

  /// Who checks taken-down dashboard [id]; empty while it is live.
  List<MaintenanceCheck> checksOf(int id) => _checks[id] ?? const [];

  /// Whether this user already tapped Finish on taken-down [d].
  bool checkedByMe(Dashboard d) => checksOf(d.id).any((c) => c.me && c.checked);

  /// The other maintainers [d] still waits for.
  List<String> waitingOn(Dashboard d) => [
    for (final c in checksOf(d.id))
      if (!c.me && !c.checked) c.name,
  ];

  /// Taken-down dashboards this user checked, waiting for other maintainers.
  int get waitingOnOthers =>
      _dashboards.where((d) => !d.available && checkedByMe(d)).length;

  /// Taken-down dashboards waiting for this user's Finish.
  int get waiting =>
      _dashboards.where((d) => !d.available && !checkedByMe(d)).length;

  Future<void> load() async {
    try {
      _apply(await session.getJson('/api/maintenance/dashboards'));
    } catch (error) {
      debugPrint('Maintenance list failed: $error');
    }
  }

  /// This user's Finish on dashboard [id].
  Future<FinishResult> finish(int id) async {
    try {
      final json = await session.postJson(
        '/api/maintenance/dashboards/$id/finish',
        const {},
      );
      _apply(json);
      return switch ((json as Map?)?['result']) {
        'opened' => FinishResult.opened,
        'checked' => FinishResult.checked,
        _ => FinishResult.failed,
      };
    } catch (error) {
      debugPrint('Maintenance finish $id failed: $error');
      return FinishResult.failed;
    }
  }

  /// Finishes this user's part of every dashboard waiting for them.
  Future<bool> finishAll() => _post('/api/maintenance/dashboards/finish-all');

  /// Hides dashboard [id] from users until every maintainer taps Finish.
  Future<bool> takedown(int id, {String? note}) =>
      _post('/api/maintenance/dashboards/$id/takedown', _note(note));

  /// Takes the dashboard of report [id] down; the report closes when it
  /// is back.
  Future<bool> takedownForReport(int id, {String? note}) =>
      _post('/api/maintenance/reports/$id/takedown', _note(note));

  /// A follow-up on report [id] for its reporter; can be sent many times.
  Future<bool> replyToReport(int id, String body) =>
      _post('/api/maintenance/reports/$id/replies', {'body': body.trim()});

  /// Closes report [id] with an optional last word, and tells the reporter.
  Future<bool> finishReport(int id, {String? note}) =>
      _post('/api/maintenance/reports/$id/finish', _note(note));

  /// The screenshot of report [id].
  Future<Uint8List> reportPhoto(int id) =>
      session.getBytes('/api/maintenance/reports/$id/photo');

  static Map<String, Object?> _note(String? note) {
    final text = note?.trim() ?? '';
    return {if (text.isNotEmpty) 'note': text};
  }

  Future<bool> _post(
    String path, [
    Map<String, Object?> body = const {},
  ]) async {
    try {
      _apply(await session.postJson(path, body));
      return true;
    } catch (error) {
      debugPrint('Maintenance $path failed: $error');
      return false;
    }
  }

  void _apply(Object? json) {
    final map = (json as Map? ?? const {}).cast<String, Object?>();
    final items = [
      for (final item in (map['dashboards'] as List? ?? const []))
        (item as Map).cast<String, Object?>(),
    ];
    _dashboards = [for (final item in items) Dashboard.fromJson(item)];
    _checks = {
      for (final item in items)
        (item['id'] as num).toInt(): [
          for (final c in (item['checks'] as List? ?? const []))
            MaintenanceCheck.fromJson((c as Map).cast<String, Object?>()),
        ],
    };
    _reports = [
      for (final item in (map['reports'] as List? ?? const []))
        MaintenanceReport.fromJson((item as Map).cast<String, Object?>()),
    ];
    _nextTakedown = DateTime.tryParse(map['nextTakedown'] as String? ?? '');
    _helpdesk = map['helpdesk'] == true;
    notifyListeners();
  }
}
