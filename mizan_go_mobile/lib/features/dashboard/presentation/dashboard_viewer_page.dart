import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/net/http_json.dart';
import '../../../core/security/screen_guard.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/option_picker.dart';
import '../../../core/widgets/search_picker_sheet.dart';
import '../data/dashboard_repository.dart';
import '../domain/dashboard_models.dart';
import 'dashboard_report_sheet.dart';
import 'dashboard_unavailable.dart';
import '../../../core/l10n/l10n.dart';

/// One Looker Studio report in a web view, with its filter buttons in the
/// white top panel. Picking a value asks the server for the new URL.
///
/// While the dashboard is taken down for its daily check, users get the
/// "not available yet" animation instead. Its maintainers still see the
/// report, with a note that users can't, and [onFinish] when given.
class DashboardViewerPage extends StatefulWidget {
  const DashboardViewerPage({
    super.key,
    required this.dashboard,
    required this.repository,
    this.onFinish,
  });

  final Dashboard dashboard;
  final DashboardRepository repository;

  /// Shows the dashboard to users again; returns whether it worked. Only
  /// passed from the maintenance page.
  final Future<bool> Function()? onFinish;

  @override
  State<DashboardViewerPage> createState() => _DashboardViewerPageState();
}

class _DashboardViewerPageState extends State<DashboardViewerPage> {
  late final WebViewController _web;

  /// Filter id → picked value; missing = All.
  late final Map<String, String> _selections = {
    for (final f in widget.dashboard.filters)
      if (f.selected != null) f.paramId: f.selected!,
  };

  /// 0..1 while the report loads, null when done.
  double? _progress = 0;
  String? _error;

  /// Bumped on every filter change, so a slow older reply is ignored.
  int _request = 0;

  /// The report can't be opened: taken down and this user isn't its
  /// maintainer.
  late bool _unavailable = !widget.dashboard.canOpen;

  /// Taken down, but this user maintains it and sees it anyway.
  late bool _hiddenFromUsers =
      !widget.dashboard.available && widget.dashboard.canOpen;

  bool _finishing = false;

  /// What the server said about this dashboard while it was open.
  _Update _update = _Update.none;

  @override
  void initState() {
    super.initState();
    _web = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(AppColors.background)
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (p) {
            if (mounted) setState(() => _progress = p < 100 ? p / 100 : null);
          },
          onPageFinished: (_) {
            if (mounted) setState(() => _progress = null);
          },
          onWebResourceError: (error) {
            if (error.isForMainFrame ?? true) {
              debugPrint('Dashboard page failed: ${error.description}');
              if (mounted) {
                setState(() {
                  _progress = null;
                  _error = l10nNow.dashReportNotOpened;
                });
              }
            }
          },
        ),
      );
    if (_unavailable) {
      _progress = null;
    } else {
      _open(widget.dashboard.url);
    }
    widget.repository.revision.addListener(_dashboardsChanged);
  }

  @override
  void dispose() {
    widget.repository.revision.removeListener(_dashboardsChanged);
    super.dispose();
  }

  /// The server said dashboards changed. "Not available yet" opens by
  /// itself once it is back; an open report is never closed under the user,
  /// they get a note instead and reload when they want.
  Future<void> _dashboardsChanged() async {
    if (_unavailable) return _recheck();
    try {
      final all = await widget.repository.fetchAll();
      final fresh = all.where((d) => d.id == widget.dashboard.id).firstOrNull;
      if (!mounted || fresh == null) return;
      setState(() {
        if (!fresh.canOpen) {
          _update = _Update.inProgress;
        } else {
          _hiddenFromUsers = !fresh.available;
          if (_update == _Update.inProgress) _update = _Update.done;
        }
      });
    } catch (error) {
      debugPrint('Dashboard state not checked: $error');
    }
  }

  void _open(String url) {
    widget.repository
        .markViewed(widget.dashboard.id)
        .catchError((Object e) => debugPrint('Recent not saved: $e'));
    _show(url);
  }

  /// Asks the server again whether the dashboard is back.
  Future<void> _recheck() async {
    setState(() => _progress = 0);
    try {
      final all = await widget.repository.fetchAll();
      final fresh = all.where((d) => d.id == widget.dashboard.id).firstOrNull;
      if (!mounted) return;
      if (fresh == null || !fresh.canOpen) {
        setState(() => _progress = null);
        return;
      }
      setState(() {
        _unavailable = false;
        _hiddenFromUsers = !fresh.available;
      });
      _open(fresh.url);
    } catch (error) {
      debugPrint('Dashboard recheck failed: $error');
      if (mounted) setState(() => _progress = null);
    }
  }

  Future<void> _finish() async {
    final finish = widget.onFinish;
    if (finish == null) return;
    setState(() => _finishing = true);
    final ok = await finish();
    if (!mounted) return;
    setState(() {
      _finishing = false;
      if (ok) _hiddenFromUsers = false;
    });
  }

  void _show(String url) {
    setState(() {
      _error = null;
      _progress = 0;
    });
    _web.loadRequest(Uri.parse(url));
  }

  Future<void> _reload() async {
    final request = ++_request;
    setState(() {
      _error = null;
      _progress = 0;
    });
    try {
      final url = await widget.repository.urlFor(
        widget.dashboard.id,
        Map.of(_selections),
      );
      if (mounted && request == _request) _show(url);
    } on HttpJsonException catch (error) {
      // 423: taken down since this page opened
      if (error.status == 423 && mounted && request == _request) {
        setState(() {
          _progress = null;
          _unavailable = true;
        });
        return;
      }
      debugPrint('Dashboard URL failed: $error');
      if (mounted && request == _request) {
        setState(() {
          _progress = null;
          _error = l10nNow.dashFilterFailed;
        });
      }
    } catch (error) {
      debugPrint('Dashboard URL failed: $error');
      if (mounted && request == _request) {
        setState(() {
          _progress = null;
          _error = l10nNow.dashFilterFailed;
        });
      }
    }
  }

  void _pick(DashboardFilter filter, String? value) {
    if (value == _selections[filter.paramId]) return;
    setState(() {
      if (value == null) {
        _selections.remove(filter.paramId);
      } else {
        _selections[filter.paramId] = value;
      }
    });
    _reload();
  }

  Future<void> _report() async {
    final sent = await showDashboardReportSheet(
      context: context,
      dashboard: widget.dashboard,
      repository: widget.repository,
      selections: Map.of(_selections),
    );
    if (!sent || !mounted) return;
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(context.l10n.dashReportSent)));
  }

  @override
  Widget build(BuildContext context) {
    final filters = widget.dashboard.filters;
    final progress = _progress;
    final error = _error;
    return SecureArea(
      child: Scaffold(
        body: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _TopPanel(
              title: widget.dashboard.title,
              onReport: _report,
              filters: [
                if (!_unavailable)
                  for (final f in filters)
                    _FilterButton(
                      filter: f,
                      selected: _selections[f.paramId],
                      onChanged: (value) => _pick(f, value),
                    ),
              ],
            ),
            SizedBox(
              height: 2,
              child: progress == null
                  ? null
                  : LinearProgressIndicator(
                      value: progress == 0 ? null : progress,
                      backgroundColor: Colors.transparent,
                    ),
            ),
            if (_update != _Update.none && !_unavailable)
              _UpdateBanner(
                update: _update,
                onReload: () {
                  setState(() => _update = _Update.none);
                  _reload();
                },
              ),
            if (_hiddenFromUsers && !_unavailable)
              _HiddenBanner(
                finishing: _finishing,
                onFinish: widget.onFinish == null ? null : _finish,
              ),
            Expanded(
              child: _unavailable
                  ? DashboardUnavailable(
                      onRetry: progress == null ? _recheck : null,
                    )
                  : error != null
                  ? Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(error, style: AppText.caption),
                          TextButton(
                            onPressed: _reload,
                            child: Text(context.l10n.commonTryAgain),
                          ),
                        ],
                      ),
                    )
                  : WebViewWidget(controller: _web),
            ),
          ],
        ),
      ),
    );
  }
}

/// White panel at the top: back button, title, report button, and the
/// filter buttons.
class _TopPanel extends StatelessWidget {
  const _TopPanel({
    required this.title,
    required this.onReport,
    required this.filters,
  });

  final String title;
  final VoidCallback onReport;
  final List<Widget> filters;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(bottom: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            AppSpacing.sm,
            AppSpacing.xs,
            AppSpacing.sm,
            filters.isEmpty ? AppSpacing.sm : AppSpacing.md,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  const BackButton(color: AppColors.ink),
                  Expanded(
                    child: Text(
                      title,
                      style: AppText.title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  IconButton(
                    onPressed: onReport,
                    tooltip: context.l10n.dashReportProblem,
                    icon: const Icon(
                      Icons.report_outlined,
                      color: AppColors.inkMuted,
                    ),
                  ),
                ],
              ),
              if (filters.isNotEmpty) ...[
                const SizedBox(height: AppSpacing.xs),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(
                    horizontal: AppSpacing.md,
                  ),
                  child: Row(
                    children: [
                      for (final (i, button) in filters.indexed) ...[
                        if (i > 0) const SizedBox(width: AppSpacing.sm),
                        button,
                      ],
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

/// Outlined button "Branch  Bogor" with a chevron; opens the choices.
/// Long lists open a sheet with a search field.
class _FilterButton extends StatelessWidget {
  const _FilterButton({
    required this.filter,
    required this.selected,
    required this.onChanged,
  });

  final DashboardFilter filter;
  final String? selected;

  /// Picked value; `null` = All.
  final ValueChanged<String?> onChanged;

  /// "All" is the empty string inside the sheets, since they return null
  /// when dismissed.
  static const _all = '';

  static String _labelOf(String value) =>
      value == _all ? l10nNow.dashFilterAll : value;

  Future<void> _open(BuildContext context) async {
    final options = [_all, ...filter.values];
    final current = selected ?? _all;
    final picked = options.length > 8
        ? await showSearchPickerSheet<String>(
            context: context,
            title: filter.label,
            hint: context.l10n.dashFilterSearch(filter.label.toLowerCase()),
            load: () async => options,
            labelOf: _labelOf,
            selected: current,
          )
        : await showOptionSheet<String>(
            context: context,
            title: filter.label,
            options: options,
            selected: current,
            labelOf: _labelOf,
          );
    if (picked != null && picked != current) {
      onChanged(picked == _all ? null : picked);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected == null ? AppColors.surface : AppColors.primarySoft,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.md),
        side: BorderSide(
          color: selected == null ? AppColors.line : AppColors.primaryLight,
        ),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(AppRadius.md),
        onTap: () => _open(context),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 8, 8, 8),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(filter.label, style: AppText.label),
              const SizedBox(width: 6),
              Text(
                _labelOf(selected ?? _all),
                style: AppText.body.copyWith(
                  fontWeight: FontWeight.w600,
                  color: selected == null ? AppColors.ink : AppColors.primary,
                ),
              ),
              const SizedBox(width: 2),
              Icon(
                Icons.keyboard_arrow_down_rounded,
                size: 20,
                color: selected == null ? AppColors.ink : AppColors.primary,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// For maintainers: users can't see this dashboard until it's finished.
class _HiddenBanner extends StatelessWidget {
  const _HiddenBanner({required this.finishing, this.onFinish});

  final bool finishing;
  final VoidCallback? onFinish;

  @override
  Widget build(BuildContext context) {
    final onFinish = this.onFinish;
    return Container(
      color: AppColors.gold.withValues(alpha: 0.16),
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.page,
        AppSpacing.sm,
        AppSpacing.sm,
        AppSpacing.sm,
      ),
      child: Row(
        children: [
          const Icon(
            Icons.schedule_rounded,
            size: 18,
            color: AppColors.warning,
          ),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Text(
              onFinish == null
                  ? context.l10n.dashHiddenUntilFinished
                  : context.l10n.dashHiddenCheckFinish,
              style: AppText.caption.copyWith(color: AppColors.ink),
            ),
          ),
          if (onFinish != null)
            FilledButton(
              onPressed: finishing ? null : onFinish,
              child: finishing
                  ? const SizedBox.square(
                      dimension: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(context.l10n.maintFinish),
            ),
        ],
      ),
    );
  }
}

enum _Update { none, inProgress, done }

/// The dashboard was taken down while open (its maintainers are updating
/// it), or came back since: then it can be reloaded.
class _UpdateBanner extends StatelessWidget {
  const _UpdateBanner({required this.update, required this.onReload});

  final _Update update;
  final VoidCallback onReload;

  @override
  Widget build(BuildContext context) {
    final done = update == _Update.done;
    return Container(
      color: (done ? AppColors.success : AppColors.gold).withValues(
        alpha: 0.16,
      ),
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.page,
        AppSpacing.sm,
        AppSpacing.sm,
        AppSpacing.sm,
      ),
      child: Row(
        children: [
          Icon(
            done ? Icons.check_circle_outline_rounded : Icons.sync_rounded,
            size: 18,
            color: done ? AppColors.success : AppColors.warning,
          ),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Text(
              done ? context.l10n.dashUpdated : context.l10n.dashBeingUpdated,
              style: AppText.caption.copyWith(color: AppColors.ink),
            ),
          ),
          if (done)
            TextButton(
              onPressed: onReload,
              child: Text(context.l10n.dashReload),
            ),
        ],
      ),
    );
  }
}
