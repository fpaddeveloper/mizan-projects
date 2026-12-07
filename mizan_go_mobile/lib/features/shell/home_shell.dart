import 'dart:async';

import 'package:flutter/material.dart';
import 'package:mizan_prayer/mizan_prayer.dart';

import '../../core/auth/auth_session.dart';
import '../../core/layout/responsive.dart';
import '../../core/l10n/l10n.dart';
import '../../core/push/daily_reminders.dart';
import '../../core/push/missed_notifications.dart';
import '../../core/push/local_notifications.dart';
import '../../core/push/push_service.dart';
import '../../core/realtime/app_realtime.dart';
import '../../core/realtime/live_updates.dart';
import '../../core/security/screen_guard.dart';
import '../../core/widgets/app_bottom_nav.dart';
import '../../core/widgets/notice_banner.dart';
import '../campaign/application/campaign_controller.dart';
import '../campaign/data/campaign_api.dart';
import '../campaign/domain/campaign_models.dart';
import '../campaign/presentation/campaign_popup.dart';
import '../chat/application/chat_controller.dart';
import '../chat/data/chat_api.dart';
import '../chat/data/chat_realtime.dart';
import '../chat/presentation/chat_page.dart';
import '../help/presentation/help_page.dart';
import '../dashboard/data/dashboard_repository.dart';
import '../dashboard/presentation/dashboard_page.dart';
import '../dashboard/presentation/dashboard_viewer_page.dart';
import '../inbox/application/inbox_controller.dart';
import '../inbox/data/inbox_api.dart';
import '../inbox/presentation/inbox_page.dart';
import '../maintenance/application/maintenance_controller.dart';
import '../maintenance/presentation/maintenance_page.dart';
import '../home/home_page.dart';
import '../home/home_parts.dart';
import '../home/home_parts_page.dart';
import '../profile/presentation/profile_page.dart';
import '../race/data/race_repository.dart';
import '../religion/religion_dialog.dart';
import '../tutorial/tutorial.dart';
import '../campaign/presentation/campaign_page.dart';
import '../../core/net/external_link.dart';
import '../race/presentation/race_page.dart';
import '../race/presentation/widgets/race_intro_overlay.dart';
import 'tab_history.dart';

/// Main screen with the bottom navigation: Home, Dashboard, Race, Chat,
/// My Profile. Opens on Home.
///
/// The race and dashboard intros are drawn here, above the whole screen, so
/// they cover the page and bottom bar from the same frame their tab opens.
class HomeShell extends StatefulWidget {
  const HomeShell({
    super.key,
    required this.session,
    required this.realtime,
    required this.raceRepository,
    required this.prayerRepository,
    required this.dashboardRepository,
  });

  final AuthSession session;

  /// The live connection to the server; chat listens on its socket too.
  final AppRealtime realtime;
  final RaceRepository raceRepository;
  final DashboardRepository dashboardRepository;
  final PrayerRepository prayerRepository;

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> with WidgetsBindingObserver {
  static const _homeTab = 0;
  static const _dashboardTab = 1;
  static const _raceTab = 2;
  static const _callCenterTab = 3;
  static const _profileTab = 4;

  int _index = _homeTab;
  final _history = TabHistory(home: _homeTab);
  bool _showIntro = false;

  // Lives as long as the user is signed in; HomeShell goes away on sign-out
  late final ChatController _chat = () {
    return ChatController(
      api: ChatApi(widget.session),
      realtime: ChatRealtime(socket: widget.realtime.socket),
      userId: widget.session.profile!.id,
    );
  }();
  late final _push = PushService(widget.session);
  late final _reminders = DailyReminders(
    fetch: () => widget.session.getJson('/api/reminders'),
  );
  late final _missed = MissedNotifications(
    fetch: (query) =>
        widget.session.getJson('/api/notifications/missed', query: query),
  );
  late final _inbox = InboxController(InboxApi(widget.session));
  late final _maintenance = MaintenanceController(widget.session);
  late final _campaigns = CampaignController(
    api: CampaignApi(widget.session),
    userId: widget.session.profile!.id,
  );

  // At most one campaign popup each time the app opens, and none when it
  // was opened from a notification
  bool _campaignChecked = false;
  bool _openedFromPush = false;
  final _subscriptions = <StreamSubscription<Object?>>[];

  final _tutorialKeys = TutorialKeys();

  // The tutorial running now (null when none), and a number per run so a
  // new run starts fresh
  List<TutorialStep>? _tour;
  var _tourRun = 0;

  // Around the tab bar or side rail: taps there go through the tutorial
  final _navKey = GlobalKey(debugLabel: 'nav');

  // Asked on every open and return to the app until a religion is saved
  Future<void>? _religionQuestion;
  bool? _adzanAllowed;

  // How this person arranged their Home; follows the profile
  late HomeParts _homeParts = _homePartsOf(widget.session);
  final _messenger = GlobalKey<ScaffoldMessengerState>();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _subscriptions
      ..add(_chat.banners.listen(_showBanner))
      ..add(
        _push.opened.listen((target) {
          _openedFromPush = true;
          _openTarget(target);
        }),
      )
      ..add(_push.arrived.listen(_onPush))
      ..add(widget.realtime.changes.listen(_onLive))
      ..add(LocalNotifications.instance.tapped.listen(_openReminder));
    LocalNotifications.instance.launchPayload().then((payload) {
      if (payload != null) _openReminder(payload);
    });
    widget.session.addSignOutHook(_reminders.clear);
    widget.session.addSignOutHook(MissedNotifications.reset);
    _chat.start();
    // The push token decides whether the missed-notification check is needed
    _push.start().whenComplete(_missed.check);
    MissedNotifications.scheduleInBackground();
    _reminders.sync();
    _inbox.refreshUnread();
    _maintenance.load();
    widget.session.addListener(_followReligion);
    widget.session.addListener(_followHomeParts);
    _followReligion();
    final asked = Completer<void>();
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => _askReligion().whenComplete(asked.complete),
    );
    // After the religion question: the tutorial the first time, else the
    // campaign popup
    final campaignsLoaded = _campaigns.load();
    asked.future.then((_) async {
      if (await _firstTutorial()) return;
      await campaignsLoaded;
      await _showCampaignPopup();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    widget.session.removeListener(_followReligion);
    widget.session.removeListener(_followHomeParts);
    widget.session.removeSignOutHook(_reminders.clear);
    widget.session.removeSignOutHook(MissedNotifications.reset);
    for (final s in _subscriptions) {
      s.cancel();
    }
    _push.dispose();
    _inbox.dispose();
    _maintenance.dispose();
    _campaigns.dispose();
    _chat.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _inbox.refreshUnread();
      _maintenance.load();
      _campaigns.load();
      _reminders.sync();
      _missed.check();
      _askReligion();
      // Home may have been arranged on another phone meanwhile
      widget.session.reloadProfile().catchError((Object e) {
        debugPrint('Profile not reloaded: $e');
      });
    }
  }

  static HomeParts _homePartsOf(AuthSession session) =>
      HomeParts.fromJson(session.profile?.home);

  void _followHomeParts() {
    // Locked or signed out: keep what is shown until the shell goes
    if (widget.session.profile == null) return;
    final parts = _homePartsOf(widget.session);
    if (parts == _homeParts || !mounted) return;
    setState(() => _homeParts = parts);
  }

  /// Pops up the religion question while the profile has none.
  Future<void> _askReligion() {
    if (!mounted || widget.session.profile?.religion != null) {
      return Future.value();
    }
    return _religionQuestion ??= askReligion(
      context,
      widget.session,
      required: true,
    ).whenComplete(() => _religionQuestion = null);
  }

  /// The adzan rings only for religions that have it.
  void _followReligion() {
    final allowed = widget.session.profile?.religion?.playsAdzan ?? false;
    if (allowed == _adzanAllowed) return;
    _adzanAllowed = allowed;
    widget.prayerRepository.setAdzanAllowed(allowed).catchError((Object e) {
      debugPrint('Adzan setting not applied: $e');
    });
  }

  /// Plays the whole tutorial if this phone hasn't seen it. Returns
  /// whether it started.
  Future<bool> _firstTutorial() async {
    if (await TutorialSeen.get()) return false;
    if (!mounted || _openedFromPush || _index != _homeTab) return false;
    if (ModalRoute.of(context)?.isCurrent == false) return false;
    await TutorialSeen.set();
    // Let Home lay out (and its cards appear) before pointing at them
    await Future<void>.delayed(const Duration(milliseconds: 300));
    if (!mounted) return false;
    _startTour(TutorialSection.values.toSet());
    return true;
  }

  /// From My Profile: everything from the start, or one tab.
  Future<void> _chooseTutorial() async {
    final sections = await askTutorial(context);
    if (sections == null || !mounted) return;
    _startTour(sections);
  }

  void _startTour(Set<TutorialSection> sections) {
    final steps = tutorialSteps(
      context.l10n,
      _tutorialKeys,
      sections: sections,
      adzan: _adzanAllowed ?? false,
    );
    if (steps.isEmpty) return;
    setState(() {
      _tour = steps;
      _tourRun++;
    });
  }

  /// Picking another tab, Back or a notification ends the tutorial.
  void _stopTour() {
    if (_tour == null) return;
    setState(() => _tour = null);
  }

  /// Brings up the tab of a tutorial step, and gives it a moment to lay out.
  Future<void> _showTutorialSection(TutorialSection section) async {
    final tab = switch (section) {
      TutorialSection.home => _homeTab,
      TutorialSection.race => _raceTab,
      TutorialSection.profile => _profileTab,
    };
    if (_index == tab) return;
    _select(tab, byTutorial: true);
    await WidgetsBinding.instance.endOfFrame;
    await Future<void>.delayed(const Duration(milliseconds: 250));
  }

  /// Pops up the newest campaign this user hasn't seen, once per app open,
  /// only on Home and only when its poster has loaded.
  Future<void> _showCampaignPopup() async {
    if (_campaignChecked || !mounted) return;
    _campaignChecked = true;
    if (_openedFromPush || _index != _homeTab) return;
    final campaign = await _campaigns.nextPopup();
    if (campaign == null || !mounted) return;
    if (!await loadCampaignPoster(context, campaign)) return;
    if (!mounted || _openedFromPush || _index != _homeTab) return;
    // Another dialog (Face ID offer, religion) is up: not on top of it; the
    // campaign stays unseen and pops up next time
    if (ModalRoute.of(context)?.isCurrent == false) return;
    await _campaigns.markSeen(campaign);
    if (!mounted) return;
    if (await showCampaignPopup(context, campaign)) _openCampaign(campaign);
  }

  /// A campaign leads to its own page, a website (after asking), or a place
  /// in the app.
  Future<void> _openCampaign(Campaign campaign) async {
    final link = campaign.linkUrl;
    if (link != null) {
      await openExternalLink(context, link);
    } else if (campaign.body != null) {
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => CampaignPage(campaign: campaign),
        ),
      );
    } else {
      await _openTarget(campaign.target);
    }
  }

  // Chat pushes are covered by the chat's own banner
  /// The server said these parts changed; profile and gate are handled by
  /// AppRealtime.
  void _onLive(Set<LivePart> parts) {
    final dashboards = parts.contains(LivePart.dashboards);
    if (dashboards) widget.dashboardRepository.changed();
    // A maintainer's cards show whether each dashboard is down, too
    if (parts.contains(LivePart.maintenance) ||
        (dashboards && _maintenance.isMaintainer)) {
      _maintenance.load();
    }
    // The admin made this person the helpdesk, or someone else
    if (parts.contains(LivePart.helpdesk)) _chat.loadAgentDesks();
  }

  void _onPush(PushArrival push) {
    if (push.isChat) return;
    _inbox.refreshUnread();
    if (push.target.tab == 'maintenance') _maintenance.load();
    _messenger.currentState
      ?..hideCurrentSnackBar()
      ..showSnackBar(
        noticeSnackBar(
          icon: Icons.notifications_none_rounded,
          title: push.title.isEmpty ? 'MIZAN' : push.title,
          body: push.body,
          onOpen: () => _openTarget(push.target),
        ),
      );
  }

  /// A tapped notification booked on the phone opens what it is about: a
  /// daily reminder its tab, a missed notification or chat message its
  /// place. The adzan carries no payload, so it only opens the app.
  void _openReminder(String payload) {
    final target = PushTarget.fromPayload(payload);
    if (!const {
      'home',
      'dashboard',
      'race',
      'chat',
      'maintenance',
    }.contains(target.tab)) {
      return;
    }
    _openedFromPush = true;
    _openTarget(target);
  }

  /// Opens what a notification points to.
  Future<void> _openTarget(PushTarget target) async {
    _inbox.refreshUnread();
    switch (target.tab) {
      case 'chat' when target.conversationId != null:
        await openChatRoom(
          context,
          _chat,
          conversationId: target.conversationId,
        );
      case 'chat' when _chat.isAgent:
        _select(_callCenterTab);
      case 'chat':
        await openHelp(context, _chat);
      case 'race':
        _select(_raceTab);
      case 'maintenance':
        _select(_homeTab);
        await _openMaintenance();
      case 'dashboard':
        _select(_dashboardTab);
        final id = target.dashboardId;
        if (id == null) return;
        try {
          final all = await widget.dashboardRepository.fetchAll();
          final dashboard = all.where((d) => d.id == id).firstOrNull;
          if (dashboard == null || !mounted) return;
          await Navigator.of(context).push(
            MaterialPageRoute<void>(
              builder: (_) => DashboardViewerPage(
                dashboard: dashboard,
                repository: widget.dashboardRepository,
              ),
            ),
          );
        } catch (error) {
          debugPrint('Opening dashboard $id failed: $error');
        }
      default:
        _select(_homeTab);
    }
  }

  Future<void> _openMaintenance() => Navigator.of(context).push(
    MaterialPageRoute<void>(
      builder: (_) => MaintenancePage(
        controller: _maintenance,
        dashboardRepository: widget.dashboardRepository,
      ),
    ),
  );

  void _openInbox() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => InboxPage(controller: _inbox, onOpen: _openTarget),
      ),
    );
  }

  // A new message for a chat that isn't open; tap to open it
  void _showBanner(ChatBanner banner) {
    _messenger.currentState
      ?..hideCurrentSnackBar()
      ..showSnackBar(
        noticeSnackBar(
          icon: Icons.chat_bubble_outline_rounded,
          title: banner.title,
          body: banner.body,
          duration: const Duration(seconds: 4),
          onOpen: () => openChatRoom(
            context,
            _chat,
            conversationId: banner.conversationId,
          ),
        ),
      );
  }

  void _select(int index, {bool byTutorial = false}) {
    // Call Center for someone who isn't an agent, e.g. from a notification
    if (index == _index || !_tabs.contains(index)) return;
    if (!byTutorial) _stopTour();
    setState(() {
      // The race intro would cover what the tutorial points at
      if (index == _raceTab && !byTutorial) _showIntro = true;
      _history.moved(_index, index);
      _index = index;
    });
  }

  /// Android Back on a tab other than Home: the tab before, or Home.
  void _back() => setState(() {
    _showIntro = false;
    _index = _history.back(shown: _tabs.contains);
  });

  /// Pages in the stack that get a tab, in this order: Home, Race,
  /// Dashboard, then Call Center (agents only) and My Profile.
  List<int> get _tabs => [
    _homeTab,
    _raceTab,
    _dashboardTab,
    if (_chat.isAgent) _callCenterTab,
    _profileTab,
  ];

  List<AppNavItem> get _navItems => _navItemsIn(context.l10n);

  List<AppNavItem> _navItemsIn(AppLocalizations t) => [
    for (final tab in _tabs)
      switch (tab) {
        _homeTab => AppNavItem(image: 'home', label: t.navHome),
        _dashboardTab => AppNavItem(image: 'dashboard', label: t.navDashboard),
        _raceTab => AppNavItem(image: 'race', label: t.navRace),
        _callCenterTab => AppNavItem(
          image: 'call_center',
          label: t.navCallCenter,
          badge: _chat.agentBadge,
        ),
        _ => AppNavItem(image: 'profile', label: t.navProfile),
      },
  ];

  /// Position of the page on screen among the visible tabs.
  int get _navIndex {
    final i = _tabs.indexOf(_index);
    return i < 0 ? 0 : i;
  }

  void _selectNav(int i) => _select(_tabs[i]);

  @override
  Widget build(BuildContext context) {
    // Tablets and landscape get a side rail instead of the bottom bar
    final wide = isWideScreen(context);
    // Call Center without a desk: back to Home
    if (!_tabs.contains(_index)) _index = _homeTab;
    final tabs = <Widget>[
      HomePage(
        session: widget.session,
        prayerRepository: widget.prayerRepository,
        raceRepository: widget.raceRepository,
        dashboardRepository: widget.dashboardRepository,
        chat: _chat,
        inbox: _inbox,
        maintenance: _maintenance,
        campaigns: _campaigns,
        onCampaign: _openCampaign,
        onInbox: _openInbox,
        onMaintenance: _openMaintenance,
        active: _index == _homeTab,
        parts: _homeParts.shown,
        opens: {
          if (_tabs.contains(_raceTab)) HomeTarget.race,
          if (_tabs.contains(_dashboardTab)) HomeTarget.dashboard,
          if (_tabs.contains(_callCenterTab)) HomeTarget.callCenter,
          HomeTarget.profile,
        },
        tutorialKeys: _tutorialKeys,
        onOpen: (target) => _select(switch (target) {
          HomeTarget.dashboard => _dashboardTab,
          HomeTarget.race => _raceTab,
          HomeTarget.callCenter => _callCenterTab,
          HomeTarget.profile => _profileTab,
        }),
      ),
      DashboardPage(
        repository: widget.dashboardRepository,
        active: _index == _dashboardTab,
      ),
      RacePage(repository: widget.raceRepository, tutorialKeys: _tutorialKeys),
      CallCenterPage(controller: _chat, active: _index == _callCenterTab),
      ProfilePage(
        session: widget.session,
        prayerRepository: widget.prayerRepository,
        onHelp: () => openHelp(context, _chat),
        onTutorial: _chooseTutorial,
        onArrangeHome: () => openHomeParts(
          context,
          session: widget.session,
          // Maintenance only for maintainers; the rest everyone can have
          offer: {
            for (final part in HomePart.values)
              if (part != HomePart.maintenance || _maintenance.isMaintainer)
                part,
          },
        ),
        tutorialKeys: _tutorialKeys,
      ),
    ];
    // Hidden tabs stay alive but stop their animations (Rive, spinners), so
    // they don't keep asking for frames
    final pages = IndexedStack(
      index: _index,
      children: [
        for (final (i, tab) in tabs.indexed)
          TickerMode(enabled: i == _index, child: tab),
      ],
    );
    // Back leaves the app only from Home; elsewhere it goes to the tab before
    final shell = PopScope(
      canPop: _index == _homeTab && !_showIntro && _tour == null,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        // Back during the tutorial only ends it
        if (_tour != null) {
          _stopTour();
          return;
        }
        _back();
      },
      child: Stack(
        children: [
          ScaffoldMessenger(
            key: _messenger,
            child: Scaffold(
              body: wide
                  ? Row(
                      children: [
                        ListenableBuilder(
                          listenable: _chat,
                          builder: (context, _) => AppSideNav(
                            key: _navKey,
                            items: _navItems,
                            currentIndex: _navIndex,
                            onTap: _selectNav,
                          ),
                        ),
                        // The rail already keeps clear of the notch on the left
                        Expanded(
                          child: MediaQuery.removePadding(
                            context: context,
                            removeLeft: true,
                            child: pages,
                          ),
                        ),
                      ],
                    )
                  : pages,
              bottomNavigationBar: wide
                  ? null
                  : ListenableBuilder(
                      listenable: _chat,
                      builder: (context, _) => AppBottomNav(
                        key: _navKey,
                        items: _navItems,
                        currentIndex: _navIndex,
                        onTap: _selectNav,
                      ),
                    ),
            ),
          ),
          if (_showIntro)
            Positioned.fill(
              child: RaceIntroOverlay(
                repository: widget.raceRepository,
                onDone: () => setState(() => _showIntro = false),
              ),
            ),
          if (_tour case final steps?)
            Positioned.fill(
              child: TutorialLayer(
                key: ValueKey(_tourRun),
                steps: steps,
                showSection: _showTutorialSection,
                passThrough: _navKey,
                onClose: () => setState(() => _tour = null),
              ),
            ),
        ],
      ),
    );
    // Dashboard and Race numbers may not be captured; the pages they open
    // hold their own claim
    return SecureArea(
      enabled: _index == _dashboardTab || _index == _raceTab || _showIntro,
      child: shell,
    );
  }
}
