import 'package:flutter/material.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

import '../../../core/auth/auth_session.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/l10n/language_picker.dart';
import '../../../core/layout/responsive.dart';
import '../../../core/media/photo_crop_page.dart';
import '../../../core/media/photo_picker.dart';
import '../../../core/net/http_json.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/person_avatar.dart';
import '../../../core/widgets/segmented_toggle.dart';
import '../../../core/widgets/side_scroll_hint.dart';
import '../../race/domain/race_models.dart';
import '../../religion/religion_dialog.dart';
import '../../legal/privacy_policy_page.dart';
import '../../tutorial/tutorial.dart';
import '../data/portfolio_repository.dart';
import '../domain/portfolio_models.dart';
import 'portfolio_chart.dart';

/// Who I am and how my own numbers are doing: the same metrics as the race,
/// charted for me alone over the last 12 months.
class ProfilePage extends StatefulWidget {
  const ProfilePage({
    super.key,
    required this.session,
    this.repository,
    this.prayerRepository,
    this.onHelp,
    this.onTutorial,
    this.onArrangeHome,
    this.tutorialKeys,
  });

  final AuthSession session;

  /// Opens the help bot; no Help row without it.
  final VoidCallback? onHelp;

  /// Plays the tutorial again; no Tutorial row without it.
  final VoidCallback? onTutorial;

  /// Opens Arrange Home; no row without it.
  final VoidCallback? onArrangeHome;

  /// Marks the parts the tutorial points at.
  final TutorialKeys? tutorialKeys;

  /// Defaults to the server; tests pass their own.
  final PortfolioRepository? repository;

  /// Holds the adzan setting.
  final PrayerRepository? prayerRepository;

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  late final _repository =
      widget.repository ?? PortfolioRepository(widget.session);
  late final _prayers = widget.prayerRepository ?? PrayerRepository();

  Portfolio? _portfolio;
  bool _failed = false;
  bool _uploadingPhoto = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final portfolio = await _repository.fetch();
      if (mounted) {
        setState(() {
          _portfolio = portfolio;
          _failed = false;
        });
      }
    } catch (error) {
      debugPrint('Portfolio failed: $error');
      if (mounted && _portfolio == null) setState(() => _failed = true);
    }
  }

  Future<void> _changePhoto() async {
    if (_uploadingPhoto) return;
    final PickedPhoto? picked;
    try {
      // Larger than the final photo so zooming in stays sharp
      picked = await pickPhoto(context, maxSide: 2048);
    } on PhotoPickException catch (error) {
      _toast(error.message);
      return;
    }
    if (picked == null || !mounted) return;
    final photo = await Navigator.of(context).push<PickedPhoto>(
      MaterialPageRoute(
        fullscreenDialog: true,
        builder: (_) => PhotoCropPage(bytes: picked!.bytes),
      ),
    );
    if (photo == null || !mounted) return;
    setState(() => _uploadingPhoto = true);
    final t = context.l10n;
    try {
      await widget.session.changePhoto(photo.bytes, photo.contentType);
      _toast(t.profilePhotoUpdated);
    } on HttpJsonException catch (error) {
      _toast(_photoError(t, error));
    } catch (error) {
      _toast(t.profilePhotoFailed);
    } finally {
      if (mounted) setState(() => _uploadingPhoto = false);
    }
  }

  Future<void> _viewPhoto() async {
    final url = widget.session.profile?.avatarUrl;
    if (url == null || url.isEmpty) return;
    final change = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        fullscreenDialog: true,
        builder: (_) => _PhotoPage(url: url),
      ),
    );
    if (change == true && mounted) await _changePhoto();
  }

  String _photoError(AppLocalizations t, HttpJsonException error) {
    final body = error.body;
    if (body is Map) {
      final field = (body['errors'] as Map?)?['photo'];
      if (field is List && field.isNotEmpty) return '${field.first}';
      if (body['detail'] is String) return body['detail'] as String;
    }
    if (error.status == 429) return t.profileTooManyChanges;
    if (error.status == null) return t.profileOffline;
    return t.profilePhotoFailed;
  }

  void _toast(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _signOut() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(context.l10n.profileSignOutTitle),
        content: Text(context.l10n.profileSignOutBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(context.l10n.commonCancel),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            style: TextButton.styleFrom(foregroundColor: AppColors.dangerText),
            child: Text(context.l10n.commonSignOut),
          ),
        ],
      ),
    );
    if (ok == true) await widget.session.signOut();
  }

  @override
  Widget build(BuildContext context) {
    final profile = widget.session.profile;
    final keys = widget.tutorialKeys;
    final identity = _Identity(
      key: keys?.profileCard,
      profile: profile,
      role: _portfolio?.role,
      uploading: _uploadingPhoto,
      onChangePhoto: _changePhoto,
      onViewPhoto: _viewPhoto,
    );
    final portfolio = _PortfolioSection(
      key: keys?.profileWorkstation,
      portfolio: _portfolio,
      failed: _failed,
      hasSalesCode: (profile?.marketingName ?? '').isNotEmpty,
      onRetry: _load,
    );
    final details = _Details(profile: profile);
    final settings = _Preferences(
      key: keys?.profileSettings,
      session: widget.session,
      prayers: _prayers,
      onHelp: widget.onHelp,
      onTutorial: widget.onTutorial,
      onArrangeHome: widget.onArrangeHome,
    );
    final signOut = OutlinedButton.icon(
      onPressed: _signOut,
      icon: const Icon(Icons.logout_rounded, size: 20),
      label: Text(context.l10n.commonSignOut),
      style: OutlinedButton.styleFrom(
        foregroundColor: AppColors.dangerText,
        backgroundColor: AppColors.surface,
        side: const BorderSide(color: AppColors.line),
        minimumSize: const Size.fromHeight(48),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.md),
        ),
      ),
    );
    final title = Text(context.l10n.navProfile, style: AppText.display);

    return SafeArea(
      bottom: false,
      child: RefreshIndicator(
        onRefresh: _load,
        child: LayoutBuilder(
          builder: (context, constraints) {
            final wide = constraints.maxWidth >= Breakpoints.wide;
            final gutter = sideGutter(constraints.maxWidth, ContentWidth.wide);
            final padding = EdgeInsets.fromLTRB(
              gutter,
              AppSpacing.page,
              gutter,
              AppSpacing.xxl * 2,
            );
            if (!wide) {
              return ListView(
                padding: padding,
                children: [
                  title,
                  const SizedBox(height: AppSpacing.lg),
                  identity,
                  const SizedBox(height: AppSpacing.xxl),
                  portfolio,
                  const SizedBox(height: AppSpacing.xxl),
                  details,
                  const SizedBox(height: AppSpacing.lg),
                  settings,
                  const SizedBox(height: AppSpacing.xl),
                  signOut,
                ],
              );
            }
            // Side by side, each column scrolls on its own: going down the
            // RM Workstation keeps the profile where it is
            const always = AlwaysScrollableScrollPhysics();
            return Padding(
              padding: EdgeInsets.symmetric(horizontal: gutter),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Padding(
                    padding: const EdgeInsets.only(
                      top: AppSpacing.page,
                      bottom: AppSpacing.lg,
                    ),
                    child: title,
                  ),
                  Expanded(
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        SizedBox(
                          width: 340,
                          child: ListView(
                            primary: false,
                            physics: always,
                            padding: EdgeInsets.only(bottom: padding.bottom),
                            children: [
                              identity,
                              const SizedBox(height: AppSpacing.lg),
                              details,
                              const SizedBox(height: AppSpacing.lg),
                              settings,
                              const SizedBox(height: AppSpacing.lg),
                              signOut,
                            ],
                          ),
                        ),
                        const SizedBox(width: AppSpacing.xxl),
                        Expanded(
                          child: ListView(
                            physics: always,
                            padding: EdgeInsets.only(bottom: padding.bottom),
                            children: [portfolio],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            );
          },
        ),
      ),
    );
  }
}

/// Navy card with my photo, name, job and a few chips.
class _Identity extends StatelessWidget {
  const _Identity({
    super.key,
    required this.profile,
    required this.role,
    required this.uploading,
    required this.onChangePhoto,
    required this.onViewPhoto,
  });

  final UserProfile? profile;
  final String? role;
  final bool uploading;
  final VoidCallback onChangePhoto;
  final VoidCallback onViewPhoto;

  @override
  Widget build(BuildContext context) {
    final p = profile;
    final name = p?.name ?? '';
    final words = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty);
    final initials = words.take(2).map((w) => w[0].toUpperCase()).join();
    final hasPhoto = (p?.avatarUrl ?? '').isNotEmpty;
    // Sales code sits right after the job title, e.g. "GBRM · AB123 · Sales"
    final subtitle = [
      if ((p?.jobTitle ?? '').isNotEmpty) p!.jobTitle!,
      if ((p?.marketingName ?? '').isNotEmpty) p!.marketingName!,
      if ((p?.division ?? '').isNotEmpty) p!.division!,
    ].join(' · ');
    final chips = [
      if ((role ?? '').isNotEmpty && role != p?.jobTitle)
        (Icons.workspace_premium_outlined, role!),
      if ((p?.branchName ?? '').isNotEmpty)
        (Icons.storefront_outlined, p!.branchName!),
    ];

    return ClipRRect(
      borderRadius: BorderRadius.circular(AppRadius.xl),
      child: DecoratedBox(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [AppColors.navy, AppColors.primaryDeep],
          ),
        ),
        child: Stack(
          children: [
            // Soft rings in the corner
            Positioned(
              right: -60,
              top: -70,
              child: _Ring(size: 200, opacity: 0.07),
            ),
            Positioned(
              right: 30,
              top: -30,
              child: _Ring(size: 110, opacity: 0.05),
            ),
            Padding(
              padding: const EdgeInsets.all(AppSpacing.xl),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Stack(
                        clipBehavior: Clip.none,
                        children: [
                          Semantics(
                            button: true,
                            label: hasPhoto
                                ? context.l10n.profileViewPhoto
                                : context.l10n.profileAddPhoto,
                            child: GestureDetector(
                              onTap: uploading
                                  ? null
                                  : hasPhoto
                                  ? onViewPhoto
                                  : onChangePhoto,
                              child: Container(
                                padding: const EdgeInsets.all(3),
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  border: Border.all(
                                    color: AppColors.onDark.withValues(
                                      alpha: 0.35,
                                    ),
                                    width: 1.5,
                                  ),
                                ),
                                child: PersonAvatar(
                                  initials: initials,
                                  photoUrl: p?.avatarUrl,
                                  size: 64,
                                  background: AppColors.primaryBright,
                                ),
                              ),
                            ),
                          ),
                          if (uploading)
                            const Positioned.fill(
                              child: IgnorePointer(
                                child: Center(
                                  child: SizedBox.square(
                                    dimension: 28,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2.5,
                                      color: AppColors.onDark,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          // Camera badge: always changes the photo. The
                          // padding makes the tap area bigger than the icon.
                          Positioned(
                            right: -8,
                            bottom: -8,
                            child: Semantics(
                              button: true,
                              label: context.l10n.profileChangePhoto,
                              child: GestureDetector(
                                behavior: HitTestBehavior.opaque,
                                onTap: uploading ? null : onChangePhoto,
                                child: Padding(
                                  padding: const EdgeInsets.all(6),
                                  child: Container(
                                    padding: const EdgeInsets.all(5),
                                    decoration: BoxDecoration(
                                      color: AppColors.surface,
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: AppColors.navy,
                                        width: 2,
                                      ),
                                    ),
                                    child: const Icon(
                                      Icons.photo_camera_outlined,
                                      size: 14,
                                      color: AppColors.navy,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(width: AppSpacing.lg),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              name,
                              style: AppText.title.copyWith(
                                color: AppColors.onDark,
                                fontSize: 20,
                              ),
                            ),
                            if (subtitle.isNotEmpty) ...[
                              const SizedBox(height: 2),
                              Text(
                                subtitle,
                                style: AppText.caption.copyWith(
                                  color: AppColors.onDarkMuted,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                  if (chips.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.lg),
                    Wrap(
                      spacing: AppSpacing.sm,
                      runSpacing: AppSpacing.sm,
                      children: [
                        for (final (icon, text) in chips)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 6,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.onDark.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(
                                AppRadius.pill,
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(icon, size: 14, color: AppColors.onDark),
                                const SizedBox(width: 6),
                                Text(
                                  text,
                                  style: AppText.label.copyWith(
                                    color: AppColors.onDark,
                                  ),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// My profile photo full screen, with pinch to zoom. Pops with true when the
/// user wants to change it.
class _PhotoPage extends StatelessWidget {
  const _PhotoPage({required this.url});

  final String url;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        title: Text(context.l10n.profilePhotoTitle),
      ),
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            Expanded(
              child: InteractiveViewer(
                maxScale: 5,
                child: Center(
                  child: Image.network(
                    url,
                    fit: BoxFit.contain,
                    loadingBuilder: (_, child, progress) => progress == null
                        ? child
                        : const CircularProgressIndicator(color: Colors.white),
                    errorBuilder: (_, _, _) => Text(
                      context.l10n.profilePhotoNotLoaded,
                      style: AppText.body.copyWith(color: Colors.white70),
                    ),
                  ),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(AppSpacing.page),
              child: FilledButton.icon(
                onPressed: () => Navigator.pop(context, true),
                icon: const Icon(Icons.photo_camera_outlined, size: 20),
                label: Text(context.l10n.profileChangePhoto),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  minimumSize: const Size.fromHeight(48),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Ring extends StatelessWidget {
  const _Ring({required this.size, required this.opacity});

  final double size;
  final double opacity;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: AppColors.onDark.withValues(alpha: opacity),
          width: 18,
        ),
      ),
    );
  }
}

/// "RM Workstation": a metric toggle, the picked month's value, my chart and
/// where I rank.
class _PortfolioSection extends StatefulWidget {
  const _PortfolioSection({
    super.key,
    required this.portfolio,
    required this.failed,
    required this.hasSalesCode,
    required this.onRetry,
  });

  final Portfolio? portfolio;
  final bool failed;
  final bool hasSalesCode;
  final VoidCallback onRetry;

  @override
  State<_PortfolioSection> createState() => _PortfolioSectionState();
}

class _PortfolioSectionState extends State<_PortfolioSection> {
  RaceMetric? _metric;

  /// Picked month per metric; defaults to the latest one with data.
  final _selected = <RaceMetric, int>{};

  @override
  Widget build(BuildContext context) {
    final portfolio = widget.portfolio;
    final metrics = portfolio?.metrics ?? const <MetricPortfolio>[];
    final current = metrics.isEmpty
        ? null
        : metrics.firstWhere(
            (m) => m.metric == _metric,
            orElse: () => metrics.first,
          );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.baseline,
          textBaseline: TextBaseline.alphabetic,
          children: [
            const Expanded(child: Text('RM Workstation', style: AppText.title)),
            if (current != null)
              Text(
                context.l10n.profileAsOfMonth(
                  monthShort(current.asOf.month),
                  current.asOf.year,
                ),
                style: AppText.caption,
              ),
          ],
        ),
        const SizedBox(height: AppSpacing.md),
        if (portfolio == null)
          _Card(
            child: SizedBox(
              height: 260,
              child: Center(
                child: widget.failed
                    ? Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            context.l10n.profilePortfolioNotLoaded,
                            style: AppText.caption,
                          ),
                          TextButton(
                            onPressed: widget.onRetry,
                            child: Text(context.l10n.commonTryAgain),
                          ),
                        ],
                      )
                    : const CircularProgressIndicator(),
              ),
            ),
          )
        else if (!portfolio.hasData || current == null)
          _Card(child: _NoPortfolio(hasSalesCode: widget.hasSalesCode))
        else ...[
          if (metrics.length > 1) ...[
            SegmentedToggle<RaceMetric>(
              options: [for (final m in metrics) m.metric],
              selected: current.metric,
              labelOf: (m) => m.label,
              onChanged: (m) => setState(() => _metric = m),
            ),
            const SizedBox(height: AppSpacing.md),
          ],
          _MetricCard(
            data: current,
            selected: _selected[current.metric] ?? _latestIndex(current),
            onSelect: (i) => setState(() => _selected[current.metric] = i),
          ),
        ],
        if (portfolio?.workstation case final ws?) ...[
          const SizedBox(height: AppSpacing.md),
          _Card(child: WorkstationTable(workstation: ws)),
        ],
      ],
    );
  }

  int _latestIndex(MetricPortfolio data) {
    final months = data.chartMonths;
    final i = months.lastIndexWhere((m) => m.value != null);
    return i < 0 ? months.length - 1 : i;
  }
}

class _MetricCard extends StatelessWidget {
  const _MetricCard({
    required this.data,
    required this.selected,
    required this.onSelect,
  });

  final MetricPortfolio data;
  final int selected;
  final ValueChanged<int> onSelect;

  @override
  Widget build(BuildContext context) {
    final chart = data.chartMonths;
    final month = chart[selected];
    final before = selected > 0 ? chart[selected - 1] : null;
    final value = month.value;
    final monthName = '${monthShort(month.month.month)} ${month.month.year}';
    final t = context.l10n;
    final caption = data.cumulative
        ? t.profileAcquiredThrough(
            data.seasonYear,
            monthShort(month.month.month),
          )
        : t.profileBalanceAtEnd(monthName);

    // Position: change against the month before. Acquisition: what the
    // picked month added to the running total.
    final change = data.cumulative
        ? data.valueIn(month.month) ?? 0
        : value != null && before?.value != null
        ? value - before!.value!
        : null;
    final changeText = change == null
        ? null
        : data.cumulative
        ? change == 0
              ? t.profileNothingAcquired(monthShort(month.month.month))
              : t.profileAcquiredIn(
                  formatRupiahCompact(change),
                  monthShort(month.month.month),
                )
        : change == 0
        ? t.profileSameAs(monthShort(before!.month.month))
        : t.profileVersus(
            '${change > 0 ? '+' : '−'}${formatRupiahCompact(change.abs())}',
            monthShort(before!.month.month),
          );

    final stats = <(String, String, String?)>[
      if (data.rankRole?.rank != null)
        (
          t.profileRankIn('${data.rankRole!.label}'),
          '#${data.rankRole!.rank}',
          t.commonRankOf('${data.rankRole!.of}'),
        ),
      if (data.rankAll.rank != null)
        (
          t.profileRankOverall,
          '#${data.rankAll.rank}',
          t.commonRankOf('${data.rankAll.of}'),
        ),
      ..._highest(t),
    ];

    return _Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(caption, style: AppText.caption),
          const SizedBox(height: AppSpacing.xs),
          Text(
            value == null ? t.commonNoData : formatRupiahCompact(value),
            style: AppText.display.copyWith(fontSize: 32),
          ),
          const SizedBox(height: AppSpacing.xs),
          if (change != null && changeText != null)
            Text(
              changeText,
              style: AppText.label.copyWith(
                fontSize: 13,
                color: change > 0
                    ? AppColors.success
                    : change < 0
                    ? AppColors.dangerText
                    : AppColors.inkMuted,
              ),
            )
          else
            const Text(' ', style: AppText.label),
          const SizedBox(height: AppSpacing.lg),
          PortfolioChart(
            months: chart,
            fromZero: data.cumulative,
            selected: selected,
            onSelect: onSelect,
          ),
          const SizedBox(height: AppSpacing.md),
          Text(
            data.cumulative
                ? t.profileRunningTotal(data.seasonYear)
                : t.profileMonthEnd,
            style: AppText.label.copyWith(
              color: AppColors.inkFaint,
              fontWeight: FontWeight.w500,
            ),
          ),
          if (stats.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.lg),
            const Divider(height: 1, color: AppColors.line),
            const SizedBox(height: AppSpacing.lg),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var i = 0; i < stats.length; i++) ...[
                  if (i > 0)
                    Container(
                      width: 1,
                      height: 40,
                      margin: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.md,
                      ),
                      color: AppColors.line,
                    ),
                  Expanded(child: _Stat(stat: stats[i])),
                ],
              ],
            ),
          ],
        ],
      ),
    );
  }

  /// Position: highest month-end balance of the 12 months. Acquisition:
  /// the month this season with the most acquired.
  List<(String, String, String?)> _highest(AppLocalizations t) {
    PortfolioMonth? best;
    final pool = data.cumulative
        ? data.months.where((m) => m.month.year == data.seasonYear)
        : data.months;
    for (final m in pool) {
      if (m.value != null && (best == null || m.value! > best.value!)) best = m;
    }
    if (best == null || best.value == 0) return const [];
    return [
      (
        data.cumulative ? t.profileBestMonth : t.profileHighest,
        formatRupiahCompact(best.value!),
        monthShort(best.month.month),
      ),
    ];
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.stat});

  final (String, String, String?) stat;

  @override
  Widget build(BuildContext context) {
    final (label, value, note) = stat;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: AppText.label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        const SizedBox(height: 4),
        Text.rich(
          TextSpan(
            children: [
              TextSpan(text: value, style: AppText.subtitle),
              if (note != null)
                TextSpan(
                  text: ' $note',
                  style: AppText.caption.copyWith(fontSize: 12),
                ),
            ],
          ),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
      ],
    );
  }
}

class _NoPortfolio extends StatelessWidget {
  const _NoPortfolio({required this.hasSalesCode});

  final bool hasSalesCode;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.xxl),
      child: Column(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              color: AppColors.primarySoft,
              borderRadius: BorderRadius.circular(AppRadius.lg),
            ),
            child: const Icon(
              Icons.insights_rounded,
              color: AppColors.primary,
              size: 28,
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Text(context.l10n.profileNoPortfolio, style: AppText.subtitle),
          const SizedBox(height: AppSpacing.xs),
          Text(
            hasSalesCode
                ? context.l10n.profileNoPortfolioYet
                : context.l10n.profileNoSalesCode,
            style: AppText.caption,
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}

/// Account details as a list with icons; empty fields are left out.
class _Details extends StatelessWidget {
  const _Details({required this.profile});

  final UserProfile? profile;

  @override
  Widget build(BuildContext context) {
    final p = profile;
    final t = context.l10n;
    final branch = [
      if ((p?.branchCode ?? '').isNotEmpty) p!.branchCode!,
      if ((p?.branchName ?? '').isNotEmpty) p!.branchName!,
    ].join(' · ');
    final rows = <(IconData, String, String?)>[
      (Icons.mail_outline_rounded, t.profileEmail, p?.email),
      (Icons.badge_outlined, t.signupNip, p?.nip),
      (Icons.sell_outlined, t.profileSalesCode, p?.marketingName),
      (Icons.work_outline_rounded, t.profileJobTitle, p?.jobTitle),
      (Icons.apartment_rounded, t.profileDivision, p?.division),
      (Icons.storefront_outlined, t.profileBranch, branch),
      (Icons.place_outlined, t.profileArea, p?.area),
    ].where((r) => (r.$3 ?? '').isNotEmpty).toList();

    return _Card(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.xs),
      child: Column(
        children: [
          for (var i = 0; i < rows.length; i++) ...[
            if (i > 0)
              const Divider(height: 1, indent: 52, color: AppColors.line),
            Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.md,
              ),
              child: Row(
                children: [
                  Icon(rows[i].$1, size: 20, color: AppColors.inkMuted),
                  const SizedBox(width: AppSpacing.lg),
                  Text(rows[i].$2, style: AppText.caption),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Text(
                      rows[i].$3!,
                      style: AppText.body.copyWith(fontSize: 14),
                      textAlign: TextAlign.end,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Religion and, for religions with the adzan, the adzan switch.
class _Preferences extends StatefulWidget {
  const _Preferences({
    super.key,
    required this.session,
    required this.prayers,
    this.onHelp,
    this.onTutorial,
    this.onArrangeHome,
  });

  final AuthSession session;
  final PrayerRepository prayers;
  final VoidCallback? onHelp;
  final VoidCallback? onTutorial;
  final VoidCallback? onArrangeHome;

  @override
  State<_Preferences> createState() => _PreferencesState();
}

class _PreferencesState extends State<_Preferences> {
  bool _adzan = true;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _read();
  }

  Future<void> _read() async {
    try {
      final on = await widget.prayers.adzan.enabled();
      if (mounted) setState(() => _adzan = on);
    } catch (error) {
      debugPrint('Adzan setting unreadable: $error');
    }
  }

  Future<void> _setAdzan(bool on) async {
    setState(() {
      _adzan = on;
      _busy = true;
    });
    try {
      await widget.prayers.setAdzanEnabled(on);
    } catch (error) {
      // Saved anyway; Home books it once prayer times load
      debugPrint('Adzan not booked yet: $error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final religion = widget.session.profile?.religion;
    final rowPadding = const EdgeInsets.symmetric(
      horizontal: AppSpacing.lg,
      vertical: AppSpacing.md,
    );
    final onHelp = widget.onHelp;
    final onTutorial = widget.onTutorial;
    final onArrangeHome = widget.onArrangeHome;
    return _Card(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.xs),
      child: Column(
        children: [
          if (onHelp != null) ...[
            Material(
              type: MaterialType.transparency,
              child: InkWell(
                onTap: onHelp,
                child: Padding(
                  padding: rowPadding,
                  child: Row(
                    children: [
                      const Icon(
                        Icons.support_agent_rounded,
                        size: 20,
                        color: AppColors.inkMuted,
                      ),
                      const SizedBox(width: AppSpacing.lg),
                      Expanded(
                        child: Text(
                          context.l10n.profileHelp,
                          style: AppText.caption,
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right_rounded,
                        size: 20,
                        color: AppColors.inkFaint,
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const Divider(height: 1, indent: 52, color: AppColors.line),
          ],
          if (onArrangeHome != null) ...[
            Material(
              type: MaterialType.transparency,
              child: InkWell(
                onTap: onArrangeHome,
                child: Padding(
                  padding: rowPadding,
                  child: Row(
                    children: [
                      const Icon(
                        Icons.dashboard_customize_outlined,
                        size: 20,
                        color: AppColors.inkMuted,
                      ),
                      const SizedBox(width: AppSpacing.lg),
                      Expanded(
                        child: Text(
                          context.l10n.profileArrangeHome,
                          style: AppText.caption,
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right_rounded,
                        size: 20,
                        color: AppColors.inkFaint,
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const Divider(height: 1, indent: 52, color: AppColors.line),
          ],
          if (onTutorial != null) ...[
            Material(
              type: MaterialType.transparency,
              child: InkWell(
                onTap: onTutorial,
                child: Padding(
                  padding: rowPadding,
                  child: Row(
                    children: [
                      const Icon(
                        Icons.lightbulb_outline_rounded,
                        size: 20,
                        color: AppColors.inkMuted,
                      ),
                      const SizedBox(width: AppSpacing.lg),
                      Expanded(
                        child: Text(
                          context.l10n.profileTutorial,
                          style: AppText.caption,
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right_rounded,
                        size: 20,
                        color: AppColors.inkFaint,
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const Divider(height: 1, indent: 52, color: AppColors.line),
          ],
          Material(
            type: MaterialType.transparency,
            child: InkWell(
              onTap: () => openPrivacyPolicy(context),
              child: Padding(
                padding: rowPadding,
                child: Row(
                  children: [
                    const Icon(
                      Icons.privacy_tip_outlined,
                      size: 20,
                      color: AppColors.inkMuted,
                    ),
                    const SizedBox(width: AppSpacing.lg),
                    Expanded(
                      child: Text(
                        context.l10n.privacyTitle,
                        style: AppText.caption,
                      ),
                    ),
                    const Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: AppColors.inkFaint,
                    ),
                  ],
                ),
              ),
            ),
          ),
          const Divider(height: 1, indent: 52, color: AppColors.line),
          Material(
            type: MaterialType.transparency,
            child: InkWell(
              onTap: () => askReligion(context, widget.session),
              child: Padding(
                padding: rowPadding,
                child: Row(
                  children: [
                    const Icon(
                      Icons.auto_awesome_outlined,
                      size: 20,
                      color: AppColors.inkMuted,
                    ),
                    const SizedBox(width: AppSpacing.lg),
                    Text(context.l10n.profileReligion, style: AppText.caption),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Text(
                        religion?.name ?? context.l10n.profileNotSet,
                        style: AppText.body.copyWith(
                          fontSize: 14,
                          color: religion == null ? AppColors.inkFaint : null,
                        ),
                        textAlign: TextAlign.end,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.xs),
                    const Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: AppColors.inkFaint,
                    ),
                  ],
                ),
              ),
            ),
          ),
          const Divider(height: 1, indent: 52, color: AppColors.line),
          Material(
            type: MaterialType.transparency,
            child: InkWell(
              onTap: () => askLanguage(context),
              child: Padding(
                padding: rowPadding,
                child: Row(
                  children: [
                    const Icon(
                      Icons.translate_rounded,
                      size: 20,
                      color: AppColors.inkMuted,
                    ),
                    const SizedBox(width: AppSpacing.lg),
                    Text(context.l10n.languageTitle, style: AppText.caption),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: ListenableBuilder(
                        listenable: AppLocale.instance,
                        builder: (context, _) => Text(
                          languageLabel(context, AppLocale.instance.chosen),
                          style: AppText.body.copyWith(fontSize: 14),
                          textAlign: TextAlign.end,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                    const SizedBox(width: AppSpacing.xs),
                    const Icon(
                      Icons.chevron_right_rounded,
                      size: 20,
                      color: AppColors.inkFaint,
                    ),
                  ],
                ),
              ),
            ),
          ),
          if (religion?.playsAdzan ?? false) ...[
            const Divider(height: 1, indent: 52, color: AppColors.line),
            Padding(
              padding: rowPadding.copyWith(
                top: AppSpacing.xs,
                bottom: AppSpacing.xs,
                right: AppSpacing.sm,
              ),
              child: MergeSemantics(
                child: Row(
                  children: [
                    const Icon(
                      Icons.mosque_outlined,
                      size: 20,
                      color: AppColors.inkMuted,
                    ),
                    const SizedBox(width: AppSpacing.lg),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            context.l10n.profileAdzan,
                            style: AppText.body.copyWith(fontSize: 14),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            context.l10n.profileAdzanBody,
                            style: AppText.caption,
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Switch.adaptive(
                      value: _adzan,
                      onChanged: _busy ? null : _setAdzan,
                      activeTrackColor: AppColors.brand,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// My RM Workstation as of the admin's last upload: a tab per sheet, each a
/// pivot of the sheet's columns with subtotals and a total, or tiles when the
/// sheet is only numbers.
class WorkstationTable extends StatefulWidget {
  const WorkstationTable({super.key, required this.workstation});

  final Workstation workstation;

  /// The colours of a subtotal: Funding teal, Financing gold, otherwise
  /// teal, blue or gold by tab.
  static ({Color bg, Color fg}) colorsOf(String sheet, int index) =>
      switch (sheet.toLowerCase()) {
        'funding' => (bg: AppColors.mint, fg: const Color(0xFF0E7C80)),
        'financing' => (bg: AppColors.goldSoft, fg: AppColors.warning),
        _ => (
          bg: _subtotal[index % _subtotal.length].withValues(alpha: 0.14),
          fg: _subtotal[index % _subtotal.length],
        ),
      };

  // Not navy, which the total row has
  static const _subtotal = [AppColors.teal, AppColors.primary, AppColors.gold];

  /// `1.045`, `12,5`; Rupiah compact for [WorkstationColumnKind.rupiah].
  static String format(Object? value, WorkstationColumnKind kind) {
    if (value is! num) return value?.toString() ?? '';
    if (kind == WorkstationColumnKind.rupiah) return formatRupiahCompact(value);
    final whole = value == value.roundToDouble();
    final digits = value.abs().truncate().toString();
    final out = StringBuffer(value < 0 ? '-' : '');
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && (digits.length - i) % 3 == 0) out.write('.');
      out.write(digits[i]);
    }
    if (!whole) {
      out
        ..write(l10nNow.decimalSeparator)
        ..write(value.abs().toStringAsFixed(2).split('.').last);
    }
    return out.toString();
  }

  @override
  State<WorkstationTable> createState() => _WorkstationTableState();
}

class _WorkstationTableState extends State<WorkstationTable> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final ws = widget.workstation;
    final asOf = ws.asOf;
    if (ws.sheets.isEmpty) return const SizedBox.shrink();
    final tab = _tab.clamp(0, ws.sheets.length - 1);
    final sheet = ws.sheets[tab];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (ws.sheets.length > 1)
          _SheetTabs(
            names: [for (final s in ws.sheets) s.name],
            selected: tab,
            onChanged: (i) => setState(() => _tab = i),
          )
        else
          Text(sheet.name, style: AppText.subtitle),
        if (sheet.facts.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.sm),
          Wrap(
            spacing: AppSpacing.md,
            runSpacing: 2,
            children: [
              for (final (label, value) in sheet.facts)
                Text.rich(
                  TextSpan(
                    children: [
                      TextSpan(text: '$label  '),
                      TextSpan(
                        text: value,
                        style: const TextStyle(
                          color: AppColors.ink,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                  style: AppText.caption,
                ),
            ],
          ),
        ],
        const SizedBox(height: AppSpacing.md),
        KeyedSubtree(
          key: ValueKey(tab),
          child: sheet.isFigures
              ? _SheetFigures(sheet: sheet)
              : _SheetPivot(
                  sheet: sheet,
                  subtotal: WorkstationTable.colorsOf(sheet.name, tab),
                ),
        ),
        if (asOf != null) ...[
          const SizedBox(height: AppSpacing.sm),
          Text(
            context.l10n.profileAsOfDate(
              '${asOf.day} ${monthShort(asOf.month)} ${asOf.year}',
            ),
            style: AppText.caption,
            textAlign: TextAlign.end,
          ),
        ],
      ],
    );
  }
}

/// The sheet names as pills that scroll sideways when they don't fit, with an
/// arrow on the side that is cut off. A tapped pill scrolls fully into view.
class _SheetTabs extends StatelessWidget {
  const _SheetTabs({
    required this.names,
    required this.selected,
    required this.onChanged,
  });

  final List<String> names;
  final int selected;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return SideScrollHint(
      builder: (controller) => SingleChildScrollView(
        controller: controller,
        scrollDirection: Axis.horizontal,
        child: _pills(),
      ),
    );
  }

  Widget _pills() {
    return Row(
      children: [
        for (var i = 0; i < names.length; i++)
          Padding(
            padding: EdgeInsets.only(right: i == names.length - 1 ? 0 : 8),
            child: Builder(
              builder: (context) => Semantics(
                button: true,
                selected: i == selected,
                child: Material(
                  color: i == selected ? AppColors.navy : AppColors.background,
                  shape: StadiumBorder(
                    side: BorderSide(
                      color: i == selected ? AppColors.navy : AppColors.line,
                    ),
                  ),
                  child: InkWell(
                    customBorder: const StadiumBorder(),
                    onTap: () {
                      onChanged(i);
                      // A pill cut off at the edge slides fully into view
                      Scrollable.ensureVisible(
                        context,
                        alignment: 0.5,
                        duration: const Duration(milliseconds: 300),
                        curve: Curves.easeOutCubic,
                      );
                    },
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 8,
                      ),
                      child: Text(
                        names[i],
                        style: AppText.label.copyWith(
                          color: i == selected
                              ? Colors.white
                              : AppColors.inkMuted,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// A sheet with only number columns: one tile per column.
class _SheetFigures extends StatelessWidget {
  const _SheetFigures({required this.sheet});

  final WorkstationSheet sheet;

  @override
  Widget build(BuildContext context) {
    final cells = sheet.figures?.cells ?? const [];
    return LayoutBuilder(
      builder: (context, constraints) {
        final columns = constraints.maxWidth >= 480 ? 3 : 2;
        final width =
            (constraints.maxWidth - AppSpacing.sm * (columns - 1)) / columns;
        return Wrap(
          spacing: AppSpacing.sm,
          runSpacing: AppSpacing.sm,
          children: [
            for (var i = 0; i < sheet.columns.length; i++)
              Container(
                width: width,
                padding: const EdgeInsets.all(AppSpacing.md),
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(AppRadius.md),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(sheet.columns[i].label, style: AppText.label),
                    const SizedBox(height: 4),
                    Text(
                      WorkstationTable.format(
                        i < cells.length ? cells[i] : null,
                        sheet.columns[i].kind,
                      ),
                      style: AppText.title.copyWith(
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ),
                    ),
                  ],
                ),
              ),
          ],
        );
      },
    );
  }
}

/// The sheet's pivot, always as wide as the card: numbers in full, text
/// columns sharing the rest and cut short with "…" when they don't fit.
/// Tapping a text column widens it to show it in full, and the table then
/// scrolls sideways; tapping again narrows it. A first column value is
/// written once for the rows under it; subtotals take the sheet's colour,
/// the total is navy, and their label spans the text columns.
class _SheetPivot extends StatefulWidget {
  const _SheetPivot({required this.sheet, required this.subtotal});

  final WorkstationSheet sheet;
  final ({Color bg, Color fg}) subtotal;

  @override
  State<_SheetPivot> createState() => _SheetPivotState();
}

class _SheetPivotState extends State<_SheetPivot> {
  static const _inset = 10.0;
  static const _gap = 10.0;
  static const _minText = 44.0;
  static const _icon = 16.0;
  static const _numbers = TextStyle(
    fontFeatures: [FontFeature.tabularFigures()],
  );

  /// Text columns tapped open to their full width.
  final _wide = <int>{};

  void _toggle(int column) => setState(
    () => _wide.contains(column) ? _wide.remove(column) : _wide.add(column),
  );

  @override
  Widget build(BuildContext context) {
    final sheet = widget.sheet;
    final columns = sheet.columns;
    final dims = columns.where((c) => c.isText).length;
    final scaler = MediaQuery.textScalerOf(context);
    // Measured in the font the texts are drawn with
    final base = DefaultTextStyle.of(context).style;

    ({Color bg, Color fg})? colorsOf(WorkstationRow r) => switch (r.kind) {
      WorkstationRowKind.line => null,
      WorkstationRowKind.subtotal => widget.subtotal,
      WorkstationRowKind.total => (bg: AppColors.navy, fg: Colors.white),
    };
    TextStyle styleOf(WorkstationRow r) {
      final colors = colorsOf(r);
      return (colors != null
              ? AppText.subtitle.copyWith(color: colors.fg)
              : AppText.body)
          .merge(_numbers);
    }

    // What each row shows: the label of a subtotal or total, then the cells
    final shown = <(WorkstationRow, String?, List<String>)>[];
    Object? above;
    for (final r in sheet.rows) {
      final cells = [
        for (var i = 0; i < columns.length; i++)
          WorkstationTable.format(
            i < r.cells.length ? r.cells[i] : null,
            columns[i].kind,
          ),
      ];
      switch (r.kind) {
        case WorkstationRowKind.total:
          shown.add((r, context.l10n.workstationTotal, cells));
          above = null;
        case WorkstationRowKind.subtotal:
          shown.add((r, context.l10n.profileTotalOf(cells.first), cells));
          above = null;
        case WorkstationRowKind.line:
          final first = r.cells.firstOrNull;
          if (dims > 1 && first != null && first == above) cells[0] = '';
          shown.add((r, null, cells));
          above = first;
      }
    }

    double measure(String text, TextStyle style) {
      if (text.isEmpty) return 0;
      final painter = TextPainter(
        text: TextSpan(text: text, style: base.merge(style)),
        textDirection: TextDirection.ltr,
        textScaler: scaler,
        maxLines: 1,
      )..layout();
      return painter.width.ceilToDouble() + 1;
    }

    // Each column's full width: its header or its widest cell
    final natural = [
      for (var i = 0; i < columns.length; i++)
        [
          measure(columns[i].label, AppText.label) +
              (columns[i].isText ? _icon + 2 : 0),
          for (final (r, label, cells) in shown)
            if (label == null || !columns[i].isText)
              measure(cells[i], styleOf(r)),
        ].reduce((a, b) => a > b ? a : b),
    ];
    return LayoutBuilder(
      builder: (context, constraints) {
        final textCols = [
          for (var i = 0; i < columns.length; i++)
            if (columns[i].isText) i,
        ];
        final gaps = _gap * (columns.length - 1) + _inset * 2;
        final numbersWidth = [
          for (var i = 0; i < columns.length; i++)
            if (!columns[i].isText) natural[i],
        ].fold<double>(0, (a, b) => a + b);
        final room = constraints.maxWidth - gaps - numbersWidth;
        final widths = List<double>.of(natural);
        final textNatural = textCols.fold<double>(0, (a, i) => a + natural[i]);
        if (textNatural <= room) {
          // Everything fits: the text columns share what is left over
          final extra = (room - textNatural) / textCols.length;
          for (final i in textCols) {
            widths[i] += extra;
          }
        } else {
          // Opened columns keep their width; the others share the rest
          var left = room;
          for (final i in textCols.where(_wide.contains)) {
            left -= natural[i];
          }
          final narrow = textCols.where((i) => !_wide.contains(i)).toList()
            ..sort((a, b) => natural[a].compareTo(natural[b]));
          for (var n = 0; n < narrow.length; n++) {
            final share = left / (narrow.length - n);
            final w = natural[narrow[n]] <= share
                ? natural[narrow[n]]
                : (share < _minText ? _minText : share);
            widths[narrow[n]] = w;
            left -= w;
          }
        }
        final cut = {
          for (final i in textCols)
            if (widths[i] < natural[i]) i,
        };
        final textWidth =
            textCols.fold<double>(0, (a, i) => a + widths[i]) +
            _gap * (textCols.length - 1);
        final total = widths.fold<double>(0, (a, b) => a + b) + gaps;
        final scrolls = total > constraints.maxWidth + 0.5;

        Widget cell(int i, Widget child) => Padding(
          padding: EdgeInsets.only(left: i == 0 ? 0 : _gap),
          child: SizedBox(
            width: widths[i],
            child: columns[i].isText
                ? GestureDetector(
                    behavior: HitTestBehavior.opaque,
                    onTap: cut.contains(i) || _wide.contains(i)
                        ? () => _toggle(i)
                        : null,
                    child: child,
                  )
                : child,
          ),
        );

        Widget text(String value, TextStyle style, WorkstationColumn c) => Text(
          value,
          style: style,
          maxLines: 1,
          softWrap: false,
          overflow: TextOverflow.ellipsis,
          textAlign: c.isText ? TextAlign.start : TextAlign.end,
        );

        final header = Container(
          padding: const EdgeInsets.fromLTRB(_inset, 0, _inset, 6),
          decoration: const BoxDecoration(
            border: Border(bottom: BorderSide(color: AppColors.line)),
          ),
          child: Row(
            children: [
              for (var i = 0; i < columns.length; i++)
                cell(
                  i,
                  Row(
                    mainAxisAlignment: columns[i].isText
                        ? MainAxisAlignment.start
                        : MainAxisAlignment.end,
                    children: [
                      Flexible(
                        child: text(
                          columns[i].label,
                          AppText.label,
                          columns[i],
                        ),
                      ),
                      if (cut.contains(i) || _wide.contains(i)) ...[
                        const SizedBox(width: 2),
                        Icon(
                          _wide.contains(i)
                              ? Icons.keyboard_double_arrow_left_rounded
                              : Icons.keyboard_double_arrow_right_rounded,
                          size: _icon,
                          color: AppColors.primary,
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        );

        final body = <Widget>[header];
        for (final (r, label, cells) in shown) {
          final colors = colorsOf(r);
          final style = styleOf(r);
          if (colors != null) body.add(const SizedBox(height: 6));
          body.add(
            Container(
              padding: const EdgeInsets.symmetric(
                horizontal: _inset,
                vertical: 10,
              ),
              decoration: colors == null
                  ? null
                  : BoxDecoration(
                      color: colors.bg,
                      borderRadius: BorderRadius.circular(AppRadius.sm),
                    ),
              child: Row(
                children: label == null
                    ? [
                        for (var i = 0; i < columns.length; i++)
                          cell(i, text(cells[i], style, columns[i])),
                      ]
                    : [
                        // Text columns come first, so the label takes their room
                        if (textCols.isNotEmpty)
                          SizedBox(
                            width: textWidth,
                            child: Text(
                              label,
                              style: style,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        for (var i = textCols.length; i < columns.length; i++)
                          cell(i, text(cells[i], style, columns[i])),
                      ],
              ),
            ),
          );
        }

        final table = SizedBox(
          width: scrolls ? total : constraints.maxWidth,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: body,
          ),
        );
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (scrolls)
              // Arrows by the header, where the columns go on
              SideScrollHint(
                arrowAlignment: -1,
                builder: (controller) => SingleChildScrollView(
                  controller: controller,
                  scrollDirection: Axis.horizontal,
                  child: table,
                ),
              )
            else
              table,
            if (cut.isNotEmpty || scrolls) ...[
              const SizedBox(height: AppSpacing.xs),
              Text(
                scrolls
                    ? context.l10n.workstationSwipe
                    : context.l10n.workstationTapToWiden,
                style: AppText.caption,
              ),
            ],
          ],
        );
      },
    );
  }
}

class _Card extends StatelessWidget {
  const _Card({
    required this.child,
    this.padding = const EdgeInsets.all(AppSpacing.xl),
  });

  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(AppRadius.xl),
        border: Border.all(color: AppColors.line),
      ),
      child: child,
    );
  }
}
