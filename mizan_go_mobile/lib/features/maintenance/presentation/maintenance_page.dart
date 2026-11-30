import 'dart:typed_data';

import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../dashboard/data/dashboard_repository.dart';
import '../../dashboard/domain/dashboard_models.dart';
import '../../dashboard/presentation/dashboard_viewer_page.dart';
import '../application/maintenance_controller.dart';
import '../domain/maintenance_models.dart';
import '../../../core/l10n/l10n.dart';

/// The dashboards this user maintains and the reports users sent about them
/// (every report, for the helpdesk). Each morning at 06:00 WIB the dashboards
/// are taken down; open one to check it, then tap Finish. It is shown to
/// users again once every maintainer of it tapped Finish. A report gets
/// follow-ups for its reporter, a takedown, or Finish.
class MaintenancePage extends StatefulWidget {
  const MaintenancePage({
    super.key,
    required this.controller,
    required this.dashboardRepository,
  });

  final MaintenanceController controller;
  final DashboardRepository dashboardRepository;

  @override
  State<MaintenancePage> createState() => _MaintenancePageState();
}

class _MaintenancePageState extends State<MaintenancePage> {
  /// Dashboard ids with a request in flight; -1 = Finish all.
  final _busy = <int>{};

  MaintenanceController get _c => widget.controller;

  @override
  void initState() {
    super.initState();
    _c.load();
  }

  Future<void> _run(
    int key,
    Future<bool> Function() action,
    String done,
  ) async {
    setState(() => _busy.add(key));
    final ok = await action();
    if (!mounted) return;
    setState(() => _busy.remove(key));
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(content: Text(ok ? done : context.l10n.maintNotSaved)),
      );
  }

  void _snack(String text) => ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(text)));

  Future<void> _finish(Dashboard d) async {
    setState(() => _busy.add(d.id));
    final result = await _c.finish(d.id);
    if (!mounted) return;
    setState(() => _busy.remove(d.id));
    final l10n = context.l10n;
    _snack(switch (result) {
      FinishResult.opened => l10n.maintIsLive(d.title),
      FinishResult.checked => l10n.maintCheckedWaiting(
        d.title,
        _c.waitingOn(d).join(', '),
      ),
      FinishResult.failed => l10n.maintNotSaved,
    });
  }

  Future<void> _finishAll() async {
    final count = _c.waiting;
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(context.l10n.maintFinishAllTitle(count)),
        content: Text(context.l10n.maintFinishAllBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(context.l10n.commonCancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: Text(context.l10n.maintFinishAll),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    setState(() => _busy.add(-1));
    final saved = await _c.finishAll();
    if (!mounted) return;
    setState(() => _busy.remove(-1));
    final shared = _c.dashboards.any((d) => !d.available);
    _snack(
      !saved
          ? context.l10n.maintNotSaved
          : shared
          ? context.l10n.maintAllChecked
          : context.l10n.maintAllLive,
    );
  }

  Future<void> _takedownForReport(MaintenanceReport r) async {
    final note = await showDialog<String>(
      context: context,
      builder: (_) => _TakedownDialog(title: r.dashboardTitle),
    );
    if (note == null || !mounted) return;
    await _run(
      -100 - r.id,
      () => _c.takedownForReport(r.id, note: note),
      context.l10n.maintReportTakenDown(r.dashboardTitle),
    );
  }

  Future<void> _followUp(MaintenanceReport r) async {
    final name = r.reporter ?? '';
    final text = await showDialog<String>(
      context: context,
      builder: (_) => _TextDialog(
        title: context.l10n.maintFollowUpTitle(name),
        hint: context.l10n.maintFollowUpHint,
        action: context.l10n.maintFollowUpSend,
        required: true,
      ),
    );
    if (text == null || !mounted) return;
    await _run(
      -100 - r.id,
      () => _c.replyToReport(r.id, text),
      context.l10n.maintFollowUpSent(name),
    );
  }

  Future<void> _finishReport(MaintenanceReport r) async {
    final name = r.reporter ?? '';
    final note = await showDialog<String>(
      context: context,
      builder: (_) => _TextDialog(
        title: context.l10n.maintFinishReportTitle,
        body: context.l10n.maintFinishReportBody(name),
        hint: context.l10n.maintFinishNote,
        action: context.l10n.maintFinishReport,
      ),
    );
    if (note == null || !mounted) return;
    await _run(
      -100 - r.id,
      () => _c.finishReport(r.id, note: note),
      context.l10n.maintReportClosed(name),
    );
  }

  /// Opens the reported dashboard: as its maintainer, or as any user sees it
  /// (the helpdesk).
  Future<void> _openReported(MaintenanceReport r) async {
    final mine = _c.dashboards.where((d) => d.id == r.dashboardId).firstOrNull;
    if (mine != null) return _open(mine);
    try {
      final all = await widget.dashboardRepository.fetchAll();
      final d = all.where((d) => d.id == r.dashboardId).firstOrNull;
      if (!mounted) return;
      if (d == null) return _snack(context.l10n.maintCantOpen);
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => DashboardViewerPage(
            dashboard: d,
            repository: widget.dashboardRepository,
          ),
        ),
      );
    } catch (_) {
      if (mounted) _snack(context.l10n.maintNotSaved);
    }
  }

  Future<void> _takedown(Dashboard d) async {
    final note = await showDialog<String>(
      context: context,
      builder: (_) => _TakedownDialog(title: d.title),
    );
    if (note == null || !mounted) return;
    await _run(
      d.id,
      () => _c.takedown(d.id, note: note),
      context.l10n.maintIsHidden(d.title),
    );
  }

  Future<void> _open(Dashboard d) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => DashboardViewerPage(
          dashboard: d,
          repository: widget.dashboardRepository,
          onFinish: d.available || _c.checkedByMe(d)
              ? null
              : () async => await _c.finish(d.id) != FinishResult.failed,
        ),
      ),
    );
    _c.load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.homeMaintenance)),
      body: ListenableBuilder(
        listenable: _c,
        builder: (context, _) {
          final list = _c.dashboards;
          return RefreshIndicator(
            onRefresh: _c.load,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.page,
                AppSpacing.md,
                AppSpacing.page,
                AppSpacing.xxl,
              ),
              children: [
                if (list.isNotEmpty) ...[
                  _Summary(
                    waiting: _c.waiting,
                    others: _c.waitingOnOthers,
                    next: _c.nextTakedown,
                  ),
                  const SizedBox(height: AppSpacing.lg),
                ],
                if (_c.reports.isNotEmpty) ...[
                  Text(
                    '${context.l10n.maintReports} (${_c.reports.length})',
                    style: AppText.subtitle,
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  for (final r in _c.reports) ...[
                    _ReportCard(
                      report: r,
                      busy: _busy.contains(-100 - r.id),
                      photo: r.hasPhoto ? () => _c.reportPhoto(r.id) : null,
                      onOpen: () => _openReported(r),
                      onTakedown: r.canTakedown
                          ? () => _takedownForReport(r)
                          : null,
                      onFollowUp: () => _followUp(r),
                      onFinish: () => _finishReport(r),
                    ),
                    const SizedBox(height: AppSpacing.md),
                  ],
                  const SizedBox(height: AppSpacing.md),
                ],
                if (list.isEmpty && (!_c.isHelpdesk || _c.reports.isEmpty))
                  Padding(
                    padding: EdgeInsets.all(AppSpacing.xl),
                    child: Text(
                      _c.isHelpdesk
                          ? context.l10n.homeNoReports
                          : context.l10n.maintNoneAssigned,
                      style: AppText.caption,
                      textAlign: TextAlign.center,
                    ),
                  ),
                for (final d in list) ...[
                  _DashboardRow(
                    dashboard: d,
                    checkedByMe: _c.checkedByMe(d),
                    waitingOn: _c.waitingOn(d),
                    busy: _busy.contains(d.id) || _busy.contains(-1),
                    onOpen: () => _open(d),
                    onFinish: () => _finish(d),
                    onTakedown: () => _takedown(d),
                  ),
                  const SizedBox(height: AppSpacing.md),
                ],
              ],
            ),
          );
        },
      ),
      bottomNavigationBar: ListenableBuilder(
        listenable: _c,
        builder: (context, _) {
          if (_c.waiting < 2) return const SizedBox.shrink();
          return SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.page,
                AppSpacing.sm,
                AppSpacing.page,
                AppSpacing.sm,
              ),
              child: FilledButton.icon(
                onPressed: _busy.isEmpty ? _finishAll : null,
                icon: const Icon(Icons.done_all_rounded),
                label: Text(context.l10n.maintFinishAllCount(_c.waiting)),
              ),
            ),
          );
        },
      ),
    );
  }
}

/// How many still wait, and when the next daily takedown is.
class _Summary extends StatelessWidget {
  const _Summary({
    required this.waiting,
    required this.others,
    required this.next,
  });

  final int waiting;

  /// Checked by this user, waiting for other maintainers.
  final int others;
  final DateTime? next;

  @override
  Widget build(BuildContext context) {
    final next = this.next;
    final clear = waiting == 0 && others == 0;
    final color = clear ? AppColors.success : AppColors.warning;
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppRadius.xl),
      ),
      child: Row(
        children: [
          Icon(
            clear ? Icons.verified_rounded : Icons.schedule_rounded,
            color: color,
            size: 28,
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  clear
                      ? context.l10n.homeDashboardsLive
                      : waiting == 0
                      ? context.l10n.homeWaitingOthers(others)
                      : context.l10n.homeDashboardsWaiting(waiting),
                  style: AppText.subtitle,
                ),
                const SizedBox(height: 2),
                Text(
                  next == null
                      ? context.l10n.maintDailyTakedown
                      : context.l10n.maintNextTakedown(
                          formatWib(next, withDay: true),
                        ),
                  style: AppText.caption,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _DashboardRow extends StatelessWidget {
  const _DashboardRow({
    required this.dashboard,
    required this.checkedByMe,
    required this.waitingOn,
    required this.busy,
    required this.onOpen,
    required this.onFinish,
    required this.onTakedown,
  });

  final Dashboard dashboard;

  /// Tapped Finish already; the dashboard waits for [waitingOn].
  final bool checkedByMe;

  /// Other maintainers who still have to tap Finish.
  final List<String> waitingOn;
  final bool busy;
  final VoidCallback onOpen;
  final VoidCallback onFinish;
  final VoidCallback onTakedown;

  @override
  Widget build(BuildContext context) {
    final d = dashboard;
    final down = !d.available;
    final waitingForOthers = down && checkedByMe;
    final since = d.downSince;
    return Material(
      color: AppColors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        side: const BorderSide(color: AppColors.line),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              d.title,
              style: AppText.subtitle,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
            if (d.category != null) Text(d.category!, style: AppText.caption),
            const SizedBox(height: AppSpacing.sm),
            Row(
              children: [
                Icon(
                  waitingForOthers
                      ? Icons.how_to_reg_outlined
                      : down
                      ? Icons.visibility_off_outlined
                      : Icons.check_circle,
                  size: 16,
                  color: down ? AppColors.warning : AppColors.success,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    waitingForOthers
                        ? context.l10n.maintYouChecked(waitingOn.join(', '))
                        : down
                        ? since == null
                              ? context.l10n.maintHidden
                              : context.l10n.maintHiddenSince(formatWib(since))
                        : context.l10n.maintLive,
                    style: AppText.caption.copyWith(
                      color: down ? AppColors.warning : AppColors.success,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                OutlinedButton.icon(
                  onPressed: onOpen,
                  icon: const Icon(Icons.open_in_new_rounded, size: 18),
                  label: Text(context.l10n.maintCheck),
                ),
                const Spacer(),
                if (busy)
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: AppSpacing.md),
                    child: SizedBox.square(
                      dimension: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    ),
                  )
                else if (waitingForOthers)
                  const SizedBox.shrink()
                else if (down)
                  FilledButton(
                    onPressed: onFinish,
                    child: Text(context.l10n.maintFinish),
                  )
                else
                  TextButton(
                    onPressed: onTakedown,
                    style: TextButton.styleFrom(
                      foregroundColor: AppColors.danger,
                    ),
                    child: Text(context.l10n.maintTakeDown),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// A report from a user: what is wrong, who sent it, and what to do.
class _ReportCard extends StatelessWidget {
  const _ReportCard({
    required this.report,
    required this.busy,
    required this.photo,
    required this.onOpen,
    required this.onTakedown,
    required this.onFollowUp,
    required this.onFinish,
  });

  final MaintenanceReport report;
  final bool busy;

  /// Loads the screenshot; null without one.
  final Future<Uint8List> Function()? photo;
  final VoidCallback onOpen;

  /// Null when this user may not take the dashboard down.
  final VoidCallback? onTakedown;
  final VoidCallback onFollowUp;
  final VoidCallback onFinish;

  @override
  Widget build(BuildContext context) {
    final r = report;
    final photo = this.photo;
    final note = r.note;
    return Material(
      color: AppColors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        side: BorderSide(
          color: r.waiting
              ? AppColors.line
              : AppColors.warning.withValues(alpha: 0.5),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.flag_outlined,
                  size: 18,
                  color: AppColors.warning,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    r.reason?.label ?? r.dashboardTitle,
                    style: AppText.subtitle,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 2),
            Text(
              [r.dashboardTitle, ?r.category].join(' · '),
              style: AppText.caption,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
            if (note != null && note.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.sm),
              Text(note, style: AppText.body),
            ],
            if (photo != null) ...[
              const SizedBox(height: AppSpacing.sm),
              _ReportPhoto(load: photo),
            ],
            const SizedBox(height: AppSpacing.sm),
            Text(
              context.l10n.maintReportFrom(
                r.reporter ?? '-',
                formatWib(r.createdAt, withDay: true),
              ),
              style: AppText.caption,
            ),
            for (final reply in r.replies) ...[
              const SizedBox(height: AppSpacing.sm),
              _ReplyBubble(reply: reply),
            ],
            if (r.waiting) ...[
              const SizedBox(height: AppSpacing.sm),
              Text(
                context.l10n.maintReportWaiting,
                style: AppText.caption.copyWith(color: AppColors.warning),
              ),
            ],
            const SizedBox(height: AppSpacing.md),
            Wrap(
              spacing: AppSpacing.sm,
              runSpacing: AppSpacing.sm,
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                OutlinedButton.icon(
                  onPressed: onOpen,
                  icon: const Icon(Icons.open_in_new_rounded, size: 18),
                  label: Text(context.l10n.maintCheck),
                ),
                if (busy)
                  const Padding(
                    padding: EdgeInsets.all(AppSpacing.sm),
                    child: SizedBox.square(
                      dimension: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    ),
                  )
                else
                  Wrap(
                    spacing: AppSpacing.sm,
                    children: [
                      TextButton(
                        onPressed: onFollowUp,
                        child: Text(context.l10n.maintFollowUp),
                      ),
                      if (!r.waiting && onTakedown != null)
                        TextButton(
                          onPressed: onTakedown,
                          style: TextButton.styleFrom(
                            foregroundColor: AppColors.danger,
                          ),
                          child: Text(context.l10n.maintTakeDown),
                        ),
                      TextButton(
                        onPressed: onFinish,
                        child: Text(context.l10n.maintFinishReport),
                      ),
                    ],
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// One follow-up sent to the reporter, with who sent it and when.
class _ReplyBubble extends StatelessWidget {
  const _ReplyBubble({required this.reply});

  final ReportReply reply;

  @override
  Widget build(BuildContext context) {
    final who = reply.me ? context.l10n.maintReplyYou : reply.name ?? '-';
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.md,
        vertical: AppSpacing.sm,
      ),
      decoration: BoxDecoration(
        color: AppColors.primarySoft,
        borderRadius: BorderRadius.circular(AppRadius.md),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(reply.body, style: AppText.body),
          const SizedBox(height: 2),
          Text(
            '$who · ${formatWib(reply.createdAt, withDay: true)}',
            style: AppText.caption,
          ),
        ],
      ),
    );
  }
}

/// The reporter's screenshot; tap to see it whole.
class _ReportPhoto extends StatefulWidget {
  const _ReportPhoto({required this.load});

  final Future<Uint8List> Function() load;

  @override
  State<_ReportPhoto> createState() => _ReportPhotoState();
}

class _ReportPhotoState extends State<_ReportPhoto> {
  late final Future<Uint8List> _bytes = widget.load();

  void _zoom(Uint8List bytes) => showDialog<void>(
    context: context,
    builder: (context) => Dialog(
      insetPadding: const EdgeInsets.all(AppSpacing.lg),
      child: InteractiveViewer(child: Image.memory(bytes)),
    ),
  );

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Uint8List>(
      future: _bytes,
      builder: (context, snapshot) {
        final bytes = snapshot.data;
        return Semantics(
          image: true,
          label: context.l10n.maintReportPhoto,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(AppRadius.md),
            child: SizedBox(
              height: 140,
              child: bytes == null
                  ? ColoredBox(
                      color: AppColors.line,
                      child: Center(
                        child: snapshot.hasError
                            ? const Icon(
                                Icons.broken_image_outlined,
                                color: AppColors.inkFaint,
                              )
                            : const SizedBox.square(
                                dimension: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                ),
                              ),
                      ),
                    )
                  : GestureDetector(
                      onTap: () => _zoom(bytes),
                      child: Image.memory(
                        bytes,
                        fit: BoxFit.cover,
                        width: double.infinity,
                      ),
                    ),
            ),
          ),
        );
      },
    );
  }
}

/// Confirms a takedown, with an optional note for the admin's log. Returns
/// the note ('' when left empty), or null when cancelled.
class _TakedownDialog extends StatefulWidget {
  const _TakedownDialog({required this.title});

  final String title;

  @override
  State<_TakedownDialog> createState() => _TakedownDialogState();
}

class _TakedownDialogState extends State<_TakedownDialog> {
  final _note = TextEditingController();

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(context.l10n.maintTakeDownTitle(widget.title)),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(context.l10n.maintTakeDownBody, style: AppText.caption),
          const SizedBox(height: AppSpacing.md),
          TextField(
            controller: _note,
            maxLength: 300,
            maxLines: 3,
            minLines: 1,
            decoration: InputDecoration(
              labelText: context.l10n.maintReason,
              hintText: context.l10n.maintReasonHint,
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(context.l10n.commonCancel),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(context, _note.text),
          style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
          child: Text(context.l10n.maintTakeDown),
        ),
      ],
    );
  }
}

/// Asks for a text: a follow-up ([required]), or an optional last word.
/// Returns it ('' when left empty), or null when cancelled.
class _TextDialog extends StatefulWidget {
  const _TextDialog({
    required this.title,
    required this.hint,
    required this.action,
    this.body,
    this.required = false,
  });

  final String title;
  final String? body;
  final String hint;
  final String action;
  final bool required;

  @override
  State<_TextDialog> createState() => _TextDialogState();
}

class _TextDialogState extends State<_TextDialog> {
  final _text = TextEditingController();

  @override
  void initState() {
    super.initState();
    _text.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final body = widget.body;
    final ready = !widget.required || _text.text.trim().isNotEmpty;
    return AlertDialog(
      title: Text(widget.title),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (body != null) ...[
            Text(body, style: AppText.caption),
            const SizedBox(height: AppSpacing.md),
          ],
          TextField(
            controller: _text,
            autofocus: widget.required,
            maxLength: 1000,
            maxLines: 5,
            minLines: 2,
            textCapitalization: TextCapitalization.sentences,
            decoration: InputDecoration(hintText: widget.hint),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(context.l10n.commonCancel),
        ),
        FilledButton(
          onPressed: ready ? () => Navigator.pop(context, _text.text) : null,
          child: Text(widget.action),
        ),
      ],
    );
  }
}
