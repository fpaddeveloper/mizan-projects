import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

import '../../core/auth/auth_session.dart';
import '../../core/layout/responsive.dart';
import '../../core/l10n/l10n.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/person_avatar.dart';
import '../campaign/application/campaign_controller.dart';
import '../campaign/domain/campaign_models.dart';
import '../campaign/presentation/campaign_banner.dart';
import '../chat/application/chat_controller.dart';
import '../chat/presentation/chat_page.dart';
import '../help/presentation/help_page.dart';
import '../dashboard/data/dashboard_repository.dart';
import '../dashboard/domain/dashboard_models.dart';
import '../dashboard/presentation/dashboard_page.dart';
import '../dashboard/presentation/dashboard_viewer_page.dart';
import '../inbox/application/inbox_controller.dart';
import '../maintenance/application/maintenance_controller.dart';
import '../race/data/race_repository.dart';
import '../race/domain/race_models.dart';
import '../tutorial/tutorial.dart';
import 'home_parts.dart';

/// Tabs Home can jump to.
enum HomeTarget { dashboard, race, callCenter, profile }

/// First tab: a greeting, prayer times, and a short look at every other
/// feature (race, chat, dashboards). Each card opens its tab.
class HomePage extends StatefulWidget {
  const HomePage({
    super.key,
    required this.session,
    required this.prayerRepository,
    required this.raceRepository,
    required this.dashboardRepository,
    required this.chat,
    required this.inbox,
    required this.maintenance,
    required this.campaigns,
    required this.onCampaign,
    required this.onInbox,
    required this.onMaintenance,
    required this.onOpen,
    required this.active,
    this.parts = HomePart.values,
    this.opens = const {...HomeTarget.values},
    this.tutorialKeys,
  });

  final AuthSession session;
  final PrayerRepository prayerRepository;
  final RaceRepository raceRepository;
  final DashboardRepository dashboardRepository;
  final ChatController chat;
  final InboxController inbox;

  /// Dashboards this user brings back every morning; the card shows only
  /// for maintainers.
  final MaintenanceController maintenance;

  /// Visit reports; the card shows only for people the admin allowed.
  /// Campaign banners for this user, under the prayer times.
  final CampaignController campaigns;
  final ValueChanged<Campaign> onCampaign;
  final VoidCallback onInbox;
  final VoidCallback onMaintenance;
  final ValueChanged<HomeTarget> onOpen;

  /// Whether this tab is on screen; dashboards reload when it comes back.
  final bool active;

  /// Which parts show, in order, as this person arranged Home.
  final List<HomePart> parts;

  /// Tabs this person has; a part whose tab is hidden loses its Open
  /// button.
  final Set<HomeTarget> opens;

  /// Marks the cards the Home tutorial points at.
  final TutorialKeys? tutorialKeys;

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  // Same defaults as the Race tab opens with
  static const _raceQuery = RaceQuery();

  // Kept here, not in a StreamBuilder: the card moves when the screen turns
  // and the layout changes, and the stream can be listened to only once
  StreamSubscription<RaceBoard>? _raceWatch;
  RaceBoard? _raceBoard;
  bool _raceFailed = false;
  List<Dashboard>? _dashboards;

  @override
  void initState() {
    super.initState();
    _watchRace();
    _loadDashboards();
    widget.dashboardRepository.revision.addListener(_dashboardsChanged);
  }

  @override
  void dispose() {
    widget.dashboardRepository.revision.removeListener(_dashboardsChanged);
    _raceWatch?.cancel();
    super.dispose();
  }

  // Off screen it loads when Home opens again
  void _dashboardsChanged() {
    if (widget.active) _loadDashboards();
  }

  void _watchRace() {
    _raceWatch?.cancel();
    _raceWatch = widget.raceRepository
        .watchBoard(_raceQuery)
        .listen(
          (board) {
            if (mounted) {
              setState(() {
                _raceBoard = board;
                _raceFailed = false;
              });
            }
          },
          onError: (Object error) {
            debugPrint('Home race failed: $error');
            if (mounted) setState(() => _raceFailed = true);
          },
        );
  }

  @override
  void didUpdateWidget(HomePage old) {
    super.didUpdateWidget(old);
    if (widget.active && !old.active) _loadDashboards();
  }

  Future<void> _loadDashboards() async {
    try {
      final list = await widget.dashboardRepository.fetchAll();
      if (mounted) setState(() => _dashboards = list);
    } catch (error) {
      debugPrint('Home dashboards failed: $error');
      if (mounted && _dashboards == null) {
        setState(() => _dashboards = const []);
      }
    }
  }

  Future<void> _refresh() async {
    _watchRace();
    await Future.wait([
      _loadDashboards(),
      widget.inbox.refreshUnread(),
      widget.chat.loadMine(),
      widget.chat.loadAgentDesks(),
      widget.maintenance.load(),
      widget.campaigns.load(),
    ]);
  }

  String? _openLabel(HomeTarget target) =>
      widget.opens.contains(target) ? context.l10n.commonOpen : null;

  @override
  Widget build(BuildContext context) {
    final profile = widget.session.profile;
    final greeting = _Greeting(
      name: profile?.name ?? '',
      photoUrl: profile?.avatarUrl,
      onAvatar: () => widget.onOpen(HomeTarget.profile),
      inbox: widget.inbox,
      onInbox: widget.onInbox,
    );
    final keys = widget.tutorialKeys;
    final prayer = KeyedSubtree(
      key: keys?.homePrayer,
      child: _ScaledFrom(
        width: 360,
        child: PrayerCard(repository: widget.prayerRepository),
      ),
    );
    final campaigns = CampaignBanners(
      controller: widget.campaigns,
      onOpen: widget.onCampaign,
    );
    final race = _Section(
      title: context.l10n.homeRaceToday,
      action: _openLabel(HomeTarget.race),
      onAction: () => widget.onOpen(HomeTarget.race),
      child: KeyedSubtree(
        key: keys?.homeRace,
        child: _RaceCard(
          board: _raceBoard,
          failed: _raceFailed,
          onTap: () => widget.onOpen(HomeTarget.race),
        ),
      ),
    );
    final chat = _Section(
      title: context.l10n.homeHelp,
      action: context.l10n.commonOpen,
      onAction: () => openHelp(context, widget.chat),
      child: ListenableBuilder(
        key: keys?.homeHelp,
        listenable: widget.chat,
        builder: (context, _) => _HelpCard(
          chat: widget.chat,
          onCallCenter: () => widget.onOpen(HomeTarget.callCenter),
        ),
      ),
    );
    final maintenance = ListenableBuilder(
      listenable: widget.maintenance,
      builder: (context, _) => widget.maintenance.isMaintainer
          ? _Section(
              title: context.l10n.homeMaintenance,
              action: context.l10n.commonOpen,
              onAction: widget.onMaintenance,
              child: _MaintenanceCard(
                maintenance: widget.maintenance,
                onTap: widget.onMaintenance,
              ),
            )
          : const SizedBox.shrink(),
    );
    final dashboards = _dashboards == null || _dashboards!.isNotEmpty
        ? _Section(
            title: context.l10n.homeDashboards,
            action: widget.opens.contains(HomeTarget.dashboard)
                ? context.l10n.homeSeeAll
                : null,
            onAction: () => widget.onOpen(HomeTarget.dashboard),
            padded: false,
            child: _DashboardStrip(
              dashboards: _dashboards,
              onTap: (d) => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => DashboardViewerPage(
                    dashboard: d,
                    repository: widget.dashboardRepository,
                  ),
                ),
              ),
            ),
          )
        : null;

    final cards = <HomePart, Widget?>{
      HomePart.maintenance: maintenance,
      HomePart.race: race,
      HomePart.help: chat,
      HomePart.dashboards: dashboards,
    };
    return SafeArea(
      bottom: false,
      child: RefreshIndicator(
        onRefresh: _refresh,
        child: LayoutBuilder(
          builder: (context, constraints) {
            final screen = MediaQuery.sizeOf(context);
            final landscape = screen.width > screen.height;
            // The prayer card is never taller than about half the screen,
            // nor wider than a big phone in a single column
            final prayerWidth = screen.height * 0.55 * 390 / 208;
            // Two columns on tablets either way round and phones on their side
            final wide = constraints.maxWidth >= 660;
            if (!wide) {
              final cardWidth = math.min(prayerWidth, 480.0);
              final column = ListView(
                padding: const EdgeInsets.only(bottom: AppSpacing.xxl),
                children: [
                  greeting,
                  for (final part in widget.parts)
                    ...switch (part) {
                      HomePart.prayer => [
                        MaxWidth(maxWidth: cardWidth, child: prayer),
                        const SizedBox(height: AppSpacing.xl),
                      ],
                      HomePart.campaigns => [
                        MaxWidth(maxWidth: cardWidth, child: campaigns),
                      ],
                      _ => [?cards[part]],
                    },
                ],
              );
              // A small phone on its side: one column in the middle
              return landscape
                  ? MaxWidth(maxWidth: ContentWidth.narrow, child: column)
                  : column;
            }
            // Wide: the prayer card stays top left at about a big phone's
            // width; every other part goes under the shorter column in this
            // person's order, so nothing leaves a gap; dashboards below both
            final inset = sideGutter(
              constraints.maxWidth,
              ContentWidth.wide,
              min: AppSpacing.sm,
            );
            final leftWidth = math.min(
              prayerWidth,
              (constraints.maxWidth * 0.4).clamp(340.0, 440.0),
            );
            Widget spaced(Widget child) => Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.lg),
              child: child,
            );
            return ListView(
              padding: EdgeInsets.fromLTRB(
                inset,
                AppSpacing.md,
                inset,
                AppSpacing.xxl,
              ),
              children: [
                greeting,
                _HomeColumns(
                  leftWidth: leftWidth,
                  children: [
                    if (widget.parts.contains(HomePart.prayer)) spaced(prayer),
                    for (final part in widget.parts)
                      ?switch (part) {
                        HomePart.prayer || HomePart.dashboards => null,
                        HomePart.campaigns => spaced(campaigns),
                        _ => cards[part],
                      },
                  ],
                ),
                if (widget.parts.contains(HomePart.dashboards)) ?dashboards,
              ],
            );
          },
        ),
      ),
    );
  }
}

class _Greeting extends StatelessWidget {
  const _Greeting({
    required this.name,
    required this.photoUrl,
    required this.onAvatar,
    required this.inbox,
    required this.onInbox,
  });

  final String name;
  final String? photoUrl;
  final VoidCallback onAvatar;
  final InboxController inbox;
  final VoidCallback onInbox;

  @override
  Widget build(BuildContext context) {
    final now = DateTime.now();
    final t = context.l10n;
    final greeting = switch (now.hour) {
      < 11 => t.homeGoodMorning,
      < 15 => t.homeGoodAfternoon,
      < 18 => t.homeGoodEvening,
      _ => t.homeGoodNight,
    };
    final first = name.trim().split(RegExp(r'\s+')).first;
    final words = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty);
    final initials = words.take(2).map((w) => w[0].toUpperCase()).join();

    final short = isShortScreen(context);
    return Padding(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.page,
        short ? AppSpacing.sm : AppSpacing.lg,
        AppSpacing.page,
        short ? AppSpacing.sm : AppSpacing.lg,
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(formatShortDate(now), style: AppText.label),
                const SizedBox(height: 2),
                Text(
                  first.isEmpty
                      ? greeting
                      : t.homeGreetingName(greeting, first),
                  style: AppText.title.copyWith(fontSize: 22),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.sm),
          ListenableBuilder(
            listenable: inbox,
            builder: (context, _) => IconButton(
              tooltip: inbox.unread > 0
                  ? t.homeNotificationsUnread(inbox.unread)
                  : t.homeNotifications,
              onPressed: onInbox,
              icon: Badge(
                isLabelVisible: inbox.unread > 0,
                label: Text(inbox.unread > 99 ? '99+' : '${inbox.unread}'),
                backgroundColor: AppColors.danger,
                child: const Icon(
                  Icons.notifications_none_rounded,
                  color: AppColors.ink,
                  size: 26,
                ),
              ),
            ),
          ),
          const SizedBox(width: AppSpacing.xs),
          Semantics(
            button: true,
            label: t.navProfile,
            child: GestureDetector(
              onTap: onAvatar,
              child: PersonAvatar(
                initials: initials,
                photoUrl: photoUrl,
                size: 44,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Section extends StatelessWidget {
  const _Section({
    required this.title,
    required this.child,
    this.action,
    this.onAction,
    this.padded = true,
  });

  final String title;
  final Widget child;
  final String? action;
  final VoidCallback? onAction;

  /// False for content that scrolls sideways to the screen edge.
  final bool padded;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.xl),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.page,
              0,
              AppSpacing.sm,
              AppSpacing.xs,
            ),
            child: Row(
              children: [
                Expanded(child: Text(title, style: AppText.subtitle)),
                if (action != null)
                  TextButton(onPressed: onAction, child: Text(action!)),
              ],
            ),
          ),
          Padding(
            padding: EdgeInsets.symmetric(
              horizontal: padded ? AppSpacing.page : 0,
            ),
            child: child,
          ),
        ],
      ),
    );
  }
}

class _Card extends StatelessWidget {
  const _Card({required this.child, this.onTap, this.color});

  final Widget child;
  final VoidCallback? onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: color ?? AppColors.surface,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.xl),
        side: color == null
            ? const BorderSide(color: AppColors.line)
            : BorderSide.none,
      ),
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: child,
        ),
      ),
    );
  }
}

/// My rank and Rupiah value in my role today, plus who leads.
class _RaceCard extends StatelessWidget {
  const _RaceCard({
    required this.board,
    required this.failed,
    required this.onTap,
  });

  final RaceBoard? board;
  final bool failed;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final b = board;
    if (b == null) {
      return _Card(
        color: AppColors.navy,
        onTap: onTap,
        child: SizedBox(
          height: 96,
          child: Center(
            child: failed
                ? Text(
                    context.l10n.homeRaceNotLoaded,
                    style: AppText.caption.copyWith(
                      color: AppColors.onDarkMuted,
                    ),
                  )
                : const CircularProgressIndicator(color: AppColors.onDark),
          ),
        ),
      );
    }

    final me = b.me;
    final leader = b.standings.isEmpty ? null : b.standings.first;
    final metric = b.query.metric;
    final total = b.participants;

    return _Card(
      color: AppColors.navy,
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '${metric.label} · ${b.scopeLabel}',
            style: AppText.label.copyWith(color: AppColors.onDarkMuted),
          ),
          const SizedBox(height: AppSpacing.sm),
          if (me != null)
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  '#${me.rank}',
                  style: AppText.display.copyWith(
                    color: me.rank == 1 ? AppColors.gold : AppColors.onDark,
                    fontSize: 40,
                  ),
                ),
                if (total != null)
                  Padding(
                    padding: const EdgeInsets.only(left: 6, bottom: 7),
                    child: Text(
                      context.l10n.commonRankOf('$total'),
                      style: AppText.body.copyWith(
                        color: AppColors.onDarkMuted,
                      ),
                    ),
                  ),
                const Spacer(),
                Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Text(
                    metric.format(me.value),
                    style: AppText.title.copyWith(color: AppColors.onDark),
                  ),
                ),
              ],
            )
          else
            Text(
              context.l10n.homeNotRanked,
              style: AppText.body.copyWith(color: AppColors.onDark),
            ),
          if (leader != null && leader.racer.id != me?.racer.id) ...[
            const SizedBox(height: AppSpacing.md),
            const Divider(height: 1, color: Color(0x33FFFFFF)),
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                const Icon(
                  Icons.emoji_events_rounded,
                  size: 18,
                  color: AppColors.gold,
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Text(
                    context.l10n.homeLeading(leader.racer.name),
                    style: AppText.caption.copyWith(color: AppColors.onDark),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Text(
                  metric.format(leader.value),
                  style: AppText.caption.copyWith(color: AppColors.onDarkMuted),
                ),
              ],
            ),
          ] else if (me?.rank == 1) ...[
            const SizedBox(height: AppSpacing.sm),
            Text(
              context.l10n.homeYouLead,
              style: AppText.caption.copyWith(color: AppColors.gold),
            ),
          ],
        ],
      ),
    );
  }
}

/// The way into the help bot, with unread helpdesk replies; the helpdesk
/// also sees the chats waiting for their reply.
class _HelpCard extends StatelessWidget {
  const _HelpCard({required this.chat, required this.onCallCenter});

  final ChatController chat;
  final VoidCallback onCallCenter;

  @override
  Widget build(BuildContext context) {
    final mine = chat.myConversations ?? const [];
    final unread = mine.where((c) => c.unread > 0).toList();
    final unreadCount = unread.fold(0, (s, c) => s + c.unread);
    final desk = chat.helpdesk;

    final rows = <Widget>[
      InkWell(
        onTap: () => openHelp(context, chat),
        borderRadius: BorderRadius.circular(AppRadius.md),
        child: Row(
          children: [
            const MascotAvatar(size: 44),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.l10n.homeNeedHelp, style: AppText.subtitle),
                  const SizedBox(height: 2),
                  Text(context.l10n.homeNeedHelpBody, style: AppText.caption),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded, color: AppColors.inkFaint),
          ],
        ),
      ),
      if (unreadCount > 0)
        _ChatRow(
          icon: Icons.mark_chat_unread_outlined,
          color: AppColors.primary,
          title: context.l10n.homeNewReplies(unreadCount),
          subtitle: unread.map((c) => c.desk.name).toSet().join(', '),
          onTap: unread.length == 1
              ? () =>
                    openChatRoom(context, chat, conversationId: unread.first.id)
              : () => openHelp(context, chat),
        ),
      if (desk != null)
        _ChatRow(
          icon: Icons.support_agent_rounded,
          color: desk.unread > 0 ? AppColors.warning : AppColors.success,
          title: desk.unread == 0
              ? context.l10n.homeChatsAnswered
              : context.l10n.homeChatsUnread(desk.unread),
          subtitle: context.l10n.homeChatsOpen(desk.open),
          onTap: onCallCenter,
        ),
    ];

    return _Card(
      child: Column(
        children: [
          for (var i = 0; i < rows.length; i++) ...[
            if (i > 0) const Divider(height: AppSpacing.xl),
            rows[i],
          ],
        ],
      ),
    );
  }
}

class _ChatRow extends StatelessWidget {
  const _ChatRow({
    required this.icon,
    required this.color,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final Color color;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(AppRadius.md),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(AppRadius.md),
            ),
            child: Icon(icon, color: color, size: 22),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppText.subtitle),
                if (subtitle.isNotEmpty)
                  Text(
                    subtitle,
                    style: AppText.caption,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right_rounded, color: AppColors.inkFaint),
        ],
      ),
    );
  }
}

/// How many of my dashboards still wait for my Finish, and new reports.
class _MaintenanceCard extends StatelessWidget {
  const _MaintenanceCard({required this.maintenance, required this.onTap});

  final MaintenanceController maintenance;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final waiting = maintenance.waiting;
    final others = maintenance.waitingOnOthers;
    final next = maintenance.nextTakedown;
    final reports = maintenance.newReports;
    final latest = reports.firstOrNull;
    return _Card(
      child: Column(
        children: [
          if (latest != null) ...[
            _ChatRow(
              icon: Icons.flag_outlined,
              color: AppColors.danger,
              title: context.l10n.homeReportsNew(reports.length),
              subtitle: [
                latest.dashboardTitle,
                ?latest.reason?.label,
              ].join(' · '),
              onTap: onTap,
            ),
            if (maintenance.dashboards.isNotEmpty)
              const SizedBox(height: AppSpacing.md),
          ],
          if (maintenance.dashboards.isEmpty) ...[
            // The helpdesk without dashboards of their own
            if (latest == null)
              _ChatRow(
                icon: Icons.verified_rounded,
                color: AppColors.success,
                title: context.l10n.homeNoReports,
                subtitle: context.l10n.homeReportsHelpdesk,
                onTap: onTap,
              ),
          ] else if (waiting == 0 && others > 0)
            _ChatRow(
              icon: Icons.how_to_reg_outlined,
              color: AppColors.warning,
              title: context.l10n.homeWaitingOthers(others),
              subtitle: context.l10n.homeWaitingOthersHint,
              onTap: onTap,
            )
          else
            _ChatRow(
              icon: waiting == 0
                  ? Icons.verified_rounded
                  : Icons.schedule_rounded,
              color: waiting == 0 ? AppColors.success : AppColors.warning,
              title: waiting == 0
                  ? context.l10n.homeDashboardsLive
                  : context.l10n.homeDashboardsWaiting(waiting),
              subtitle: waiting == 0 && next != null
                  ? context.l10n.homeNextTakedown(formatWib(next))
                  : context.l10n.homeHiddenUntilFinish,
              onTap: onTap,
            ),
        ],
      ),
    );
  }
}

/// The first few dashboards as cards that scroll sideways.
class _DashboardStrip extends StatelessWidget {
  const _DashboardStrip({required this.dashboards, required this.onTap});

  final List<Dashboard>? dashboards;
  final ValueChanged<Dashboard> onTap;

  @override
  Widget build(BuildContext context) {
    final list = dashboards;
    if (list == null) {
      return const SizedBox(
        height: 120,
        child: Center(child: CircularProgressIndicator()),
      );
    }
    return DashboardMiniStrip(dashboards: list.take(6).toList(), onTap: onTap);
  }
}

/// Lays [child] out at least [width] wide and shrinks it to fit a narrower
/// slot. The prayer card is a Rive layout that reflows at fixed sizes, so
/// in a narrow column (a phone on its side) its text and slots crowd
/// together; shrunk whole it looks as it does on a phone.
class _ScaledFrom extends StatelessWidget {
  const _ScaledFrom({required this.width, required this.child});

  final double width;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        if (constraints.maxWidth >= width) return child;
        return FittedBox(
          fit: BoxFit.fitWidth,
          alignment: Alignment.topCenter,
          child: SizedBox(width: width, child: child),
        );
      },
    );
  }
}

/// Two columns, [leftWidth] and the rest: the first child starts the left
/// one, then each child goes under the shorter column (the left on a tie),
/// so parts of any height fill in around each other with no gaps.
class _HomeColumns extends MultiChildRenderObjectWidget {
  const _HomeColumns({required this.leftWidth, required super.children});

  final double leftWidth;

  @override
  RenderObject createRenderObject(BuildContext context) =>
      _RenderHomeColumns(leftWidth);

  @override
  void updateRenderObject(
    BuildContext context,
    _RenderHomeColumns renderObject,
  ) {
    renderObject.leftWidth = leftWidth;
  }
}

class _HomeColumnsParentData extends ContainerBoxParentData<RenderBox> {}

class _RenderHomeColumns extends RenderBox
    with
        ContainerRenderObjectMixin<RenderBox, _HomeColumnsParentData>,
        RenderBoxContainerDefaultsMixin<RenderBox, _HomeColumnsParentData> {
  _RenderHomeColumns(this._leftWidth);

  double _leftWidth;
  set leftWidth(double value) {
    if (value == _leftWidth) return;
    _leftWidth = value;
    markNeedsLayout();
  }

  @override
  void setupParentData(RenderBox child) {
    if (child.parentData is! _HomeColumnsParentData) {
      child.parentData = _HomeColumnsParentData();
    }
  }

  @override
  void performLayout() {
    final width = constraints.maxWidth;
    final left = math.min(_leftWidth, width);
    var leftHeight = 0.0;
    var rightHeight = 0.0;
    var child = firstChild;
    while (child != null) {
      final data = child.parentData! as _HomeColumnsParentData;
      final toLeft = leftHeight <= rightHeight;
      child.layout(
        BoxConstraints.tightFor(width: toLeft ? left : width - left),
        parentUsesSize: true,
      );
      if (toLeft) {
        data.offset = Offset(0, leftHeight);
        leftHeight += child.size.height;
      } else {
        data.offset = Offset(left, rightHeight);
        rightHeight += child.size.height;
      }
      child = data.nextSibling;
    }
    size = constraints.constrain(
      Size(width, math.max(leftHeight, rightHeight)),
    );
  }

  @override
  void paint(PaintingContext context, Offset offset) =>
      defaultPaint(context, offset);

  @override
  bool hitTestChildren(BoxHitTestResult result, {required Offset position}) =>
      defaultHitTestChildren(result, position: position);
}
