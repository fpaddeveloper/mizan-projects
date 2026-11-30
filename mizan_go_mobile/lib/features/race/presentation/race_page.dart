import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/rive/mizan_rive.dart';
import '../../../core/rive/rive_artboard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/option_picker.dart';
import '../../../core/widgets/scroll_hint.dart';
import '../../../core/widgets/section_header.dart';
import '../../../core/widgets/segmented_toggle.dart';
import '../../../core/widgets/underline_tabs.dart';
import '../data/race_repository.dart';
import '../domain/race_models.dart';
import 'race_rive_binding.dart';
import 'widgets/racer_search_sheet.dart';
import 'widgets/ranking_list.dart';
import '../../../core/l10n/l10n.dart';
import '../../tutorial/tutorial.dart';

/// Sales race leaderboard: My Role / Top Person × Today / Season.
class RacePage extends StatefulWidget {
  const RacePage({super.key, required this.repository, this.tutorialKeys});

  final RaceRepository repository;

  /// Marks the parts the tutorial points at.
  final TutorialKeys? tutorialKeys;

  @override
  State<RacePage> createState() => _RacePageState();
}

class _RacePageState extends State<RacePage> {
  RaceQuery _query = const RaceQuery();

  /// First page from the repository; drives the Rive podium and chart.
  RaceBoard? _firstPage;

  /// [_firstPage] plus the ranking pages loaded while scrolling.
  RaceBoard? _board;
  bool _loadingMore = false;

  /// Side padding that keeps the race in a centered column on big screens.
  double _gutter = AppSpacing.page;

  /// Widest the race column gets. Past this the podium and season chart
  /// only grow taller and push the ranking off screen.
  static const _columnWidth = 640.0;
  String? _error;
  StreamSubscription<RaceBoard>? _subscription;

  final _scroll = ScrollController();

  /// The ranking sliver, and the row of the person found with search.
  final _rankingKey = GlobalKey();
  final _foundKey = GlobalKey();

  /// Person found with search; their row is tinted for a few seconds.
  String? _foundId;
  Timer? _foundTimer;

  /// The back-to-top button shows after about a screen and a half of scroll.
  final _showTop = ValueNotifier(false);

  @override
  void initState() {
    super.initState();
    _watch();
  }

  @override
  void didUpdateWidget(RacePage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.repository != oldWidget.repository) _watch();
  }

  @override
  void dispose() {
    _subscription?.cancel();
    _foundTimer?.cancel();
    _scroll.dispose();
    _showTop.dispose();
    super.dispose();
  }

  void _watch() {
    _subscription?.cancel();
    final query = _query;
    setState(() => _error = null);
    _subscription = widget.repository
        .watchBoard(query)
        .listen(
          (board) {
            if (mounted && query == _query) {
              setState(() {
                _firstPage = board;
                _board = board;
              });
            }
          },
          onError: (Object error) {
            debugPrint('Race data failed: $error');
            if (mounted && query == _query) {
              setState(() => _error = l10nNow.raceNotLoaded);
            }
          },
        );
  }

  /// Loads the next ranking page when the list nears its end.
  bool _onScroll(ScrollNotification notification) {
    final metrics = notification.metrics;
    if (notification.depth != 0 || metrics.axis != Axis.vertical) return false;
    if (metrics.extentAfter < 600) _loadMore();
    _showTop.value = metrics.pixels > metrics.viewportDimension * 1.5;
    return false;
  }

  void _backToTop() {
    if (!_scroll.hasClients) return;
    // Far down a long ranking: jump closer first so the ride up stays short
    final far = _scroll.position.viewportDimension * 3;
    if (_scroll.offset > far) _scroll.jumpTo(far);
    _scroll.animateTo(
      0,
      duration: const Duration(milliseconds: 450),
      curve: Curves.easeOutCubic,
    );
  }

  Future<void> _loadMore() async {
    final board = _board;
    if (board == null || _loadingMore || !board.hasMore) return;
    final query = _query;
    setState(() => _loadingMore = true);
    try {
      final more = await widget.repository.fetchStandings(
        query,
        offset: board.standings.length,
      );
      if (mounted && query == _query && identical(board, _board)) {
        setState(
          () => _board = more.isEmpty ? _endOf(board) : board.withMore(more),
        );
      }
    } catch (error) {
      debugPrint('Loading more ranking failed: $error');
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  /// Stops paging when the server has nothing more to give.
  RaceBoard _endOf(RaceBoard board) => RaceBoard(
    query: board.query,
    scopeLabel: board.scopeLabel,
    updatedAt: board.updatedAt,
    standings: board.standings,
    me: board.me,
    trend: board.trend,
    participants: board.standings.length,
    monthly: board.monthly,
  );

  void _setQuery(RaceQuery query) {
    if (query == _query) return;
    _foundTimer?.cancel();
    setState(() {
      _query = query;
      _foundId = null;
    });
    _watch();
  }

  /// First rank in the ranking list (#1–#3 stand on the Today podium).
  int get _fromRank => _query.period == RacePeriod.today ? 4 : 1;

  Future<void> _openSearch() async {
    final board = _board;
    if (board == null) return;
    final query = _query;
    final found = await showRacerSearchSheet(
      context: context,
      scopeLabel: board.scopeLabel,
      metric: query.metric,
      meId: board.me?.racer.id,
      search: (term) => widget.repository.search(query, term),
    );
    if (found != null && mounted && query == _query) await _goTo(found);
  }

  /// Scrolls to [found]'s row, loading ranking pages until it is there.
  Future<void> _goTo(RaceStanding found) async {
    final query = _query;
    if (found.rank < _fromRank) {
      // On the podium at the top of the page
      _backToTop();
      return;
    }

    setState(() => _loadingMore = true);
    try {
      while (true) {
        final board = _board;
        if (!mounted || board == null || query != _query) return;
        final last = board.standings.isEmpty ? 0 : board.standings.last.rank;
        if (last >= found.rank || !board.hasMore) break;
        final more = await widget.repository.fetchStandings(
          query,
          offset: board.standings.length,
          limit: (found.rank - board.standings.length + 10).clamp(50, 200),
        );
        // Paging while scrolling may have changed the board meanwhile: retry
        if (!mounted || query != _query || !identical(board, _board)) continue;
        setState(
          () => _board = more.isEmpty ? _endOf(board) : board.withMore(more),
        );
      }
    } catch (error) {
      debugPrint('Loading the ranking up to #${found.rank} failed: $error');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(context.l10n.racePlaceNotOpened(found.racer.name)),
          ),
        );
      }
      return;
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }

    final rows = _board!.standings.where((s) => s.rank >= _fromRank).toList();
    final index = rows.indexWhere((s) => s.racer.id == found.racer.id);
    if (index < 0) return;

    _foundTimer?.cancel();
    setState(() => _foundId = found.racer.id);
    _foundTimer = Timer(const Duration(seconds: 3), () {
      if (mounted) setState(() => _foundId = null);
    });
    await _scrollToRow(index);
  }

  /// Rows are built only near the screen, so jump close to row [index] by
  /// the average row height, then let the built row scroll itself into view.
  Future<void> _scrollToRow(int index) async {
    for (var attempt = 0; attempt < 6; attempt++) {
      await WidgetsBinding.instance.endOfFrame;
      if (!mounted || !_scroll.hasClients) return;
      final row = _foundKey.currentContext;
      if (row != null && row.mounted) {
        await Scrollable.ensureVisible(
          row,
          alignment: 0.35,
          duration: const Duration(milliseconds: 350),
          curve: Curves.easeOutCubic,
        );
        return;
      }
      final sliver = _rankingKey.currentContext?.findRenderObject();
      if (sliver is! RenderSliver) return;
      final position = _scroll.position;
      final offset =
          sliver.constraints.precedingScrollExtent +
          index * (_rowExtent(sliver) ?? 52) -
          position.viewportDimension * 0.35;
      _scroll.jumpTo(
        offset.clamp(position.minScrollExtent, position.maxScrollExtent),
      );
    }
  }

  /// Average height of the ranking rows built so far.
  static double? _rowExtent(RenderSliver sliver) {
    final list = sliver is RenderProxySliver ? sliver.child : sliver;
    if (list is! RenderSliverMultiBoxAdaptor) return null;
    final last = list.lastChild;
    final offset = last == null ? null : list.childScrollOffset(last);
    if (last == null || offset == null) return null;
    return (offset + last.size.height) / (list.indexOf(last) + 1);
  }

  @override
  Widget build(BuildContext context) {
    final board = _board;
    final firstPage = _firstPage;
    return Scaffold(
      body: LayoutBuilder(
        builder: (context, constraints) {
          final size = MediaQuery.sizeOf(context);
          // Tablets on their side and phones in landscape: the podium or
          // chart beside the ranking instead of one tall column
          final twoPanes =
              _error == null &&
              board != null &&
              firstPage != null &&
              board.standings.isNotEmpty &&
              (constraints.maxWidth >= 840 ||
                  (size.width > size.height && constraints.maxWidth >= 640));
          if (twoPanes) {
            return _twoPanes(board, firstPage, constraints.maxWidth);
          }
          _gutter = sideGutter(constraints.maxWidth, _columnWidth);
          return _scrollView(board, firstPage);
        },
      ),
      floatingActionButton: ValueListenableBuilder(
        valueListenable: _showTop,
        builder: (context, show, _) => AnimatedScale(
          scale: show ? 1 : 0,
          duration: const Duration(milliseconds: 180),
          curve: Curves.easeOut,
          child: FloatingActionButton.small(
            heroTag: null,
            onPressed: show ? _backToTop : null,
            tooltip: context.l10n.raceBackToTop,
            backgroundColor: AppColors.primary,
            foregroundColor: AppColors.onDark,
            child: const Icon(Icons.arrow_upward_rounded),
          ),
        ),
      ),
    );
  }

  /// Where the ranking starts, with its title in view: the "See the
  /// ranking" pill shows until the ranking comes up from under the podium or
  /// chart.
  double? _rankingStart() {
    final sliver = _rankingKey.currentContext?.findRenderObject();
    if (sliver is! RenderSliver) return null;
    final header = _query.period == RacePeriod.today ? 0 : 64;
    return math.max(0, sliver.constraints.precedingScrollExtent - header - 8);
  }

  Widget _scrollView(RaceBoard? board, RaceBoard? firstPage) {
    final ranked =
        _error == null &&
        board != null &&
        firstPage != null &&
        board.standings.isNotEmpty;
    // Always a Stack, so the list keeps its state when the hint comes and goes
    return Stack(
      children: [
        _list(board, firstPage),
        if (ranked)
          Positioned(
            left: 0,
            right: 0,
            bottom: AppSpacing.lg,
            child: ScrollHint(
              controller: _scroll,
              label: context.l10n.raceSeeRanking,
              until: _rankingStart,
            ),
          ),
      ],
    );
  }

  Widget _list(RaceBoard? board, RaceBoard? firstPage) {
    return NotificationListener<ScrollNotification>(
      onNotification: _onScroll,
      child: CustomScrollView(
        controller: _scroll,
        slivers: [
          SliverToBoxAdapter(
            child: _Controls(
              key: widget.tutorialKeys?.raceControls,
              searchKey: widget.tutorialKeys?.raceSearch,
              gutter: _gutter,
              query: _query,
              board: board,
              metrics: widget.repository.metrics,
              onChanged: _setQuery,
              onSearch: _openSearch,
            ),
          ),
          if (_error != null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _Message(
                text: _error!,
                action: context.l10n.commonTryAgain,
                onAction: _watch,
              ),
            )
          else if (board == null || firstPage == null)
            const SliverFillRemaining(
              hasScrollBody: false,
              child: Center(child: CircularProgressIndicator()),
            )
          else if (board.standings.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _Message(text: context.l10n.raceNoData),
            )
          else if (_query.period == RacePeriod.today)
            ..._today(firstPage, board)
          else
            ..._season(firstPage, board),
          const SliverToBoxAdapter(child: SizedBox(height: AppSpacing.xxl)),
        ],
      ),
    );
  }

  List<Widget> _today(RaceBoard firstPage, RaceBoard board) => [
    SliverPadding(
      padding: EdgeInsets.fromLTRB(_gutter, AppSpacing.xxl, _gutter, 0),
      sliver: SliverToBoxAdapter(
        child: SectionHeader(
          title: context.l10n.racePodium,
          trailing: asOfText(firstPage),
        ),
      ),
    ),
    SliverToBoxAdapter(child: _podium(firstPage)),
    _padded(
      SliverRankingList(
        key: _rankingKey,
        board: board,
        fromRank: 4,
        showRole: _query.scope == RaceScope.topPerson,
        loadingMore: _loadingMore,
        highlightId: _foundId,
        highlightKey: _foundKey,
      ),
    ),
  ];

  List<Widget> _season(RaceBoard firstPage, RaceBoard board) {
    return [
      SliverToBoxAdapter(child: _seasonChart(firstPage)),
      SliverPadding(
        padding: EdgeInsets.fromLTRB(
          _gutter,
          AppSpacing.lg,
          _gutter,
          AppSpacing.md,
        ),
        sliver: SliverToBoxAdapter(
          child: SectionHeader(
            title: '${_query.metric.label} Ranking',
            trailing: asOfText(firstPage),
          ),
        ),
      ),
      _padded(
        SliverRankingList(
          key: _rankingKey,
          board: board,
          showRole: _query.scope == RaceScope.topPerson,
          loadingMore: _loadingMore,
          highlightId: _foundId,
          highlightKey: _foundKey,
        ),
        top: 0,
      ),
    ];
  }

  Widget _podium(RaceBoard firstPage) => MaxWidth(
    key: widget.tutorialKeys?.raceArt,
    maxWidth: _artWidth(390 / 388),
    child: RiveArtboard(
      asset: RiveAssets.racePodium,
      aspectRatio: 390 / 388,
      data: firstPage,
      bind: (vm) => bindLeaderboard(vm, firstPage),
    ),
  );

  Widget _seasonChart(RaceBoard firstPage) => MaxWidth(
    key: widget.tutorialKeys?.raceArt,
    maxWidth: _artWidth(390 / 464),
    child: RiveArtboard(
      asset: RiveAssets.seasonTrend,
      aspectRatio: 390 / 464,
      data: firstPage,
      bind: (vm) => bindSeasonChart(vm, firstPage),
    ),
  );

  /// The controls with the podium or season chart on the left, the ranking
  /// scrolling on its own on the right.
  Widget _twoPanes(RaceBoard board, RaceBoard firstPage, double width) {
    final today = _query.period == RacePeriod.today;
    _gutter = AppSpacing.lg;
    return Row(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SizedBox(
          width: (width * 0.42).clamp(340.0, 480.0),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _Controls(
                  key: widget.tutorialKeys?.raceControls,
                  searchKey: widget.tutorialKeys?.raceSearch,
                  gutter: _gutter,
                  query: _query,
                  board: board,
                  metrics: widget.repository.metrics,
                  onChanged: _setQuery,
                  onSearch: _openSearch,
                ),
                if (today)
                  Padding(
                    padding: EdgeInsets.fromLTRB(
                      _gutter,
                      AppSpacing.lg,
                      _gutter,
                      0,
                    ),
                    child: SectionHeader(
                      title: context.l10n.racePodium,
                      trailing: asOfText(firstPage),
                    ),
                  ),
                if (today) _podium(firstPage) else _seasonChart(firstPage),
                const SizedBox(height: AppSpacing.lg),
              ],
            ),
          ),
        ),
        Expanded(
          child: NotificationListener<ScrollNotification>(
            onNotification: _onScroll,
            child: CustomScrollView(
              controller: _scroll,
              slivers: [
                SliverSafeArea(
                  bottom: false,
                  left: false,
                  sliver: SliverPadding(
                    padding: EdgeInsets.fromLTRB(
                      _gutter,
                      AppSpacing.lg,
                      _gutter,
                      AppSpacing.md,
                    ),
                    sliver: SliverToBoxAdapter(
                      child: SectionHeader(
                        title: '${_query.metric.label} Ranking',
                        trailing: today ? null : asOfText(firstPage),
                      ),
                    ),
                  ),
                ),
                _padded(
                  SliverRankingList(
                    key: _rankingKey,
                    board: board,
                    fromRank: _fromRank,
                    showRole: _query.scope == RaceScope.topPerson,
                    loadingMore: _loadingMore,
                    highlightId: _foundId,
                    highlightKey: _foundKey,
                  ),
                  top: 0,
                ),
                const SliverToBoxAdapter(
                  child: SizedBox(height: AppSpacing.xxl),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  /// Width of a Rive board with [aspect], at most the column and never
  /// taller than the screen, so a phone on its side still sees all of it.
  double _artWidth(double aspect) =>
      math.min(_columnWidth, MediaQuery.sizeOf(context).height * 0.9 * aspect);

  Widget _padded(Widget sliver, {double top = AppSpacing.sm}) => SliverPadding(
    // The ranking rows sit a little wider than the headers
    padding: EdgeInsets.fromLTRB(
      _gutter - AppSpacing.xs,
      top,
      _gutter - AppSpacing.xs,
      0,
    ),
    sliver: sliver,
  );
}

/// White top panel: scope toggle, period tabs and metric picker.
class _Controls extends StatelessWidget {
  const _Controls({
    super.key,
    this.searchKey,
    required this.gutter,
    required this.query,
    required this.board,
    required this.metrics,
    required this.onChanged,
    required this.onSearch,
  });

  final Key? searchKey;
  final double gutter;
  final RaceQuery query;
  final RaceBoard? board;
  final List<RaceMetric> metrics;
  final ValueChanged<RaceQuery> onChanged;
  final VoidCallback onSearch;

  @override
  Widget build(BuildContext context) {
    final board = this.board;
    final short = isShortScreen(context);
    return ColoredBox(
      color: AppColors.surface,
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            gutter,
            short ? AppSpacing.sm : AppSpacing.md,
            gutter,
            short ? AppSpacing.sm : AppSpacing.lg,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SegmentedToggle<RaceScope>(
                options: RaceScope.values,
                selected: query.scope,
                labelOf: (scope) => scope.label,
                onChanged: (scope) => onChanged(query.copyWith(scope: scope)),
              ),
              const SizedBox(height: AppSpacing.sm),
              UnderlineTabs<RacePeriod>(
                options: RacePeriod.values,
                selected: query.period,
                labelOf: (period) => switch (period) {
                  RacePeriod.today => context.l10n.raceToday,
                  RacePeriod.season => context.l10n.raceSeason(
                    DateTime.now().year,
                  ),
                },
                onChanged: (period) =>
                    onChanged(query.copyWith(period: period)),
              ),
              SizedBox(height: short ? AppSpacing.sm : AppSpacing.lg),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      board == null
                          ? ''
                          : context.l10n.racePeople(
                              board.scopeLabel,
                              board.participantCount,
                            ),
                      style: AppText.caption,
                    ),
                  ),
                  KeyedSubtree(
                    key: searchKey,
                    child: _SearchButton(
                      onTap: board == null ? null : onSearch,
                    ),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  OptionPickerButton<RaceMetric>(
                    title: context.l10n.raceRankBy,
                    options: metrics,
                    selected: query.metric,
                    labelOf: (metric) => metric.label,
                    onChanged: (metric) =>
                        onChanged(query.copyWith(metric: metric)),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Outlined square button next to the metric picker that opens search.
class _SearchButton extends StatelessWidget {
  const _SearchButton({required this.onTap});

  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: context.l10n.raceFindSales,
      child: Material(
        color: AppColors.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.md),
          side: const BorderSide(color: AppColors.line),
        ),
        child: InkWell(
          borderRadius: BorderRadius.circular(AppRadius.md),
          onTap: onTap,
          child: const Padding(
            padding: EdgeInsets.all(10),
            child: Icon(Icons.search_rounded, color: AppColors.ink),
          ),
        ),
      ),
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final action = this.action;
    return Padding(
      padding: const EdgeInsets.all(AppSpacing.xxl),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(text, style: AppText.caption, textAlign: TextAlign.center),
          if (action != null)
            TextButton(onPressed: onAction, child: Text(action)),
        ],
      ),
    );
  }
}
