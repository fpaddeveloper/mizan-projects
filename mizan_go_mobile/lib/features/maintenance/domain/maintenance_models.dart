import 'package:flutter/foundation.dart';

import '../../dashboard/domain/dashboard_models.dart';

/// One maintainer's part in a taken-down dashboard: it comes back once
/// every maintainer it had at takedown tapped Finish.
@immutable
class MaintenanceCheck {
  const MaintenanceCheck({
    required this.name,
    required this.checked,
    required this.me,
  });

  factory MaintenanceCheck.fromJson(Map<String, Object?> json) =>
      MaintenanceCheck(
        name: json['name'] as String? ?? '',
        checked: json['checked'] == true,
        me: json['me'] == true,
      );

  final String name;
  final bool checked;

  /// The signed-in user.
  final bool me;
}

/// What a Finish did.
enum FinishResult {
  /// Shown to users again.
  opened,

  /// Counted; the dashboard waits for its other maintainers.
  checked,

  /// Not saved (no connection, or it wasn't down).
  failed,
}

/// What a maintainer or the helpdesk wrote back about a report. The reporter
/// gets each one as a notification.
@immutable
class ReportReply {
  const ReportReply({
    required this.body,
    required this.createdAt,
    this.name,
    this.me = false,
  });

  factory ReportReply.fromJson(Map<String, Object?> json) => ReportReply(
    body: json['body'] as String? ?? '',
    name: json['name'] as String?,
    me: json['me'] == true,
    createdAt:
        DateTime.tryParse(json['createdAt'] as String? ?? '') ?? DateTime.now(),
  );

  final String body;

  /// Who wrote it; null when that account is gone.
  final String? name;

  /// The signed-in user wrote it.
  final bool me;
  final DateTime createdAt;
}

/// A problem a user reported on a dashboard this user maintains (or on any
/// dashboard, for the helpdesk).
@immutable
class MaintenanceReport {
  const MaintenanceReport({
    required this.id,
    required this.dashboardId,
    required this.dashboardTitle,
    required this.reason,
    required this.createdAt,
    this.category,
    this.note,
    this.reporter,
    this.hasPhoto = false,
    this.waiting = false,
    this.canTakedown = false,
    this.replies = const [],
  });

  factory MaintenanceReport.fromJson(Map<String, Object?> json) =>
      MaintenanceReport(
        id: (json['id'] as num).toInt(),
        dashboardId: (json['dashboardId'] as num).toInt(),
        dashboardTitle: json['dashboardTitle'] as String? ?? '',
        category: json['category'] as String?,
        reason: ReportReason.values
            .where((r) => r.key == json['reason'])
            .firstOrNull,
        note: json['note'] as String?,
        reporter: json['reporter'] as String?,
        createdAt:
            DateTime.tryParse(json['createdAt'] as String? ?? '') ??
            DateTime.now(),
        hasPhoto: json['hasPhoto'] == true,
        waiting: json['waiting'] == true,
        canTakedown: json['canTakedown'] == true,
        replies: [
          for (final item in (json['replies'] as List? ?? const []))
            ReportReply.fromJson((item as Map).cast<String, Object?>()),
        ],
      );

  final int id;
  final int dashboardId;
  final String dashboardTitle;
  final String? category;

  /// `null` for a reason this app version doesn't know.
  final ReportReason? reason;
  final String? note;
  final String? reporter;
  final DateTime createdAt;
  final bool hasPhoto;

  /// The dashboard is taken down for it; it closes when the dashboard is
  /// back.
  final bool waiting;

  /// This user may take the dashboard down for it.
  final bool canTakedown;

  /// Follow-ups sent so far, oldest first.
  final List<ReportReply> replies;
}
