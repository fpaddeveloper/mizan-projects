import 'dart:io';

import 'package:flutter/material.dart';

import '../../../core/media/photo_picker.dart';
import '../../../core/net/http_json.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../data/dashboard_repository.dart';
import '../domain/dashboard_models.dart';
import '../../../core/l10n/l10n.dart';

/// Opens the "Report a problem" sheet for [dashboard]. Returns true when the
/// report was sent.
Future<bool> showDashboardReportSheet({
  required BuildContext context,
  required Dashboard dashboard,
  required DashboardRepository repository,
  Map<String, String> selections = const {},
}) async {
  final sent = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    builder: (_) => DashboardReportSheet(
      dashboard: dashboard,
      repository: repository,
      selections: selections,
    ),
  );
  return sent ?? false;
}

/// Pick a reason, add a note and a screenshot if needed, send. Errors stay inside the sheet so
/// the note isn't lost.
class DashboardReportSheet extends StatefulWidget {
  const DashboardReportSheet({
    super.key,
    required this.dashboard,
    required this.repository,
    this.selections = const {},
  });

  final Dashboard dashboard;
  final DashboardRepository repository;
  final Map<String, String> selections;

  static const noteLimit = 500;

  @override
  State<DashboardReportSheet> createState() => _DashboardReportSheetState();
}

class _DashboardReportSheetState extends State<DashboardReportSheet> {
  final _note = TextEditingController();
  ReportReason? _reason;
  PickedPhoto? _screenshot;
  bool _sending = false;
  String? _error;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _pickScreenshot() async {
    final PickedPhoto? photo;
    try {
      // Same size and limit as a chat photo; the server checks it again
      photo = await pickPhoto(context, maxSide: 2048);
    } on PhotoPickException catch (error) {
      setState(() => _error = error.message);
      return;
    }
    if (photo != null && mounted) {
      setState(() {
        _screenshot = photo;
        _error = null;
      });
    }
  }

  Future<void> _send() async {
    final reason = _reason;
    if (reason == null || _sending) return;
    setState(() {
      _sending = true;
      _error = null;
    });
    try {
      await widget.repository.report(
        widget.dashboard.id,
        reason: reason,
        note: _note.text,
        selections: widget.selections,
        screenshot: _screenshot,
      );
      if (mounted) Navigator.of(context).pop(true);
    } catch (error) {
      debugPrint('Dashboard report failed: $error');
      if (!mounted) return;
      setState(() {
        _sending = false;
        _error = _message(error);
      });
    }
  }

  String _message(Object error) {
    if (error is HttpJsonException) {
      if (error.status == HttpStatus.tooManyRequests) {
        return l10nNow.dashReportTooMany;
      }
      // The server explains why it refused the screenshot
      final body = error.body;
      final errors = body is Map ? body['errors'] : null;
      final image = errors is Map ? errors['image'] : null;
      if (image is List && image.isNotEmpty) return '${image.first}';
    }
    return l10nNow.dashReportFailed;
  }

  @override
  Widget build(BuildContext context) {
    final error = _error;
    final screenshot = _screenshot;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.page,
            0,
            AppSpacing.page,
            AppSpacing.lg,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(context.l10n.dashReportProblem, style: AppText.title),
              const SizedBox(height: 2),
              Text(
                widget.dashboard.title,
                style: AppText.caption,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: AppSpacing.lg),
              for (final reason in ReportReason.values) ...[
                _ReasonTile(
                  label: reason.label,
                  selected: reason == _reason,
                  onTap: _sending
                      ? null
                      : () => setState(() => _reason = reason),
                ),
                const SizedBox(height: AppSpacing.sm),
              ],
              const SizedBox(height: AppSpacing.sm),
              TextField(
                controller: _note,
                enabled: !_sending,
                minLines: 2,
                maxLines: 4,
                maxLength: DashboardReportSheet.noteLimit,
                textCapitalization: TextCapitalization.sentences,
                decoration: InputDecoration(
                  hintText: context.l10n.dashReportWhat,
                ),
              ),
              if (screenshot == null)
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: _sending ? null : _pickScreenshot,
                    icon: const Icon(Icons.add_photo_alternate_outlined),
                    label: Text(context.l10n.dashAddScreenshot),
                  ),
                )
              else
                _ScreenshotPreview(
                  photo: screenshot,
                  onRemove: _sending
                      ? null
                      : () => setState(() => _screenshot = null),
                ),
              const SizedBox(height: AppSpacing.sm),
              if (error != null) ...[
                Text(
                  error,
                  style: AppText.caption.copyWith(color: AppColors.dangerText),
                ),
                const SizedBox(height: AppSpacing.sm),
              ],
              const SizedBox(height: AppSpacing.sm),
              FilledButton(
                onPressed: _reason == null || _sending ? null : _send,
                child: Text(
                  _sending
                      ? context.l10n.dashSending
                      : context.l10n.dashSendReport,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The picked screenshot with a button to take it off.
class _ScreenshotPreview extends StatelessWidget {
  const _ScreenshotPreview({required this.photo, required this.onRemove});

  final PickedPhoto photo;
  final VoidCallback? onRemove;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(AppRadius.md),
          child: Image.memory(
            photo.bytes,
            width: 72,
            height: 72,
            fit: BoxFit.cover,
            semanticLabel: context.l10n.dashScreenshot,
          ),
        ),
        const SizedBox(width: AppSpacing.md),
        Expanded(
          child: Text(
            context.l10n.dashScreenshotAttached,
            style: AppText.caption,
          ),
        ),
        IconButton(
          onPressed: onRemove,
          tooltip: context.l10n.dashRemoveScreenshot,
          icon: const Icon(Icons.close_rounded, color: AppColors.inkMuted),
        ),
      ],
    );
  }
}

/// Outlined choice row; the picked one is tinted with a check.
class _ReasonTile extends StatelessWidget {
  const _ReasonTile({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      selected: selected,
      child: Material(
        color: selected ? AppColors.primarySoft : AppColors.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.md),
          side: BorderSide(
            color: selected ? AppColors.primaryLight : AppColors.line,
          ),
        ),
        child: InkWell(
          borderRadius: BorderRadius.circular(AppRadius.md),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    label,
                    style: AppText.body.copyWith(
                      fontWeight: FontWeight.w600,
                      color: selected ? AppColors.primary : AppColors.ink,
                    ),
                  ),
                ),
                Icon(
                  selected ? Icons.check_circle_rounded : Icons.circle_outlined,
                  size: 20,
                  color: selected ? AppColors.primary : AppColors.inkFaint,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
