import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_dimens.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/widgets/tag_chip.dart';
import '../../domain/race_models.dart';
import '../../../../core/l10n/l10n.dart';

/// Ranking rows as a sliver inside a white rounded card. Rows are built
/// lazily, so long rankings stay light. My row is tinted blue; while I'm
/// ranked below the loaded rows, my row is shown at the end after a gap.
class SliverRankingList extends StatelessWidget {
  const SliverRankingList({
    super.key,
    required this.board,
    this.fromRank = 1,
    this.showRole = false,
    this.loadingMore = false,
    this.highlightId,
    this.highlightKey,
  });

  final RaceBoard board;

  /// First rank to list (4 when the podium already shows #1–#3).
  final int fromRank;
  final bool showRole;

  /// A spinner row is shown at the end while the next page loads.
  final bool loadingMore;

  /// Row of the person just found with search: tinted for a moment and
  /// given [highlightKey] so the page can scroll to it.
  final String? highlightId;
  final Key? highlightKey;

  @override
  Widget build(BuildContext context) {
    final rows = board.standings.where((s) => s.rank >= fromRank).toList();
    final me = board.me;
    final lastLoaded = board.standings.isEmpty ? 0 : board.standings.last.rank;
    final meBelow = me != null && me.rank >= fromRank && me.rank > lastLoaded;

    final items = <_Item>[
      for (final standing in rows) _Item.row(standing),
      if (loadingMore) const _Item.loading(),
      if (meBelow) ...[const _Item.gap(), _Item.row(me)],
    ];
    if (items.isEmpty) {
      return const SliverToBoxAdapter(child: SizedBox.shrink());
    }

    return DecoratedSliver(
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(AppRadius.lg),
      ),
      sliver: SliverList.builder(
        itemCount: items.length,
        itemBuilder: (context, index) {
          final item = items[index];
          final last = index == items.length - 1;
          final standing = item.standing;
          if (standing != null) {
            final highlighted = standing.racer.id == highlightId;
            return _RankRow(
              key: highlighted ? highlightKey : null,
              highlighted: highlighted,
              standing: standing,
              metric: board.query.metric,
              isMe: board.isMe(standing),
              showRole: showRole,
              first: index == 0,
              last: last,
              divider: !last && items[index + 1].standing != null,
            );
          }
          return item.loading ? const _LoadingRow() : const _Gap();
        },
      ),
    );
  }
}

class _Item {
  const _Item.row(RaceStanding this.standing) : loading = false;
  const _Item.loading() : standing = null, loading = true;
  const _Item.gap() : standing = null, loading = false;

  final RaceStanding? standing;
  final bool loading;
}

class _RankRow extends StatelessWidget {
  const _RankRow({
    super.key,
    required this.highlighted,
    required this.standing,
    required this.metric,
    required this.isMe,
    required this.showRole,
    required this.first,
    required this.last,
    required this.divider,
  });

  final bool highlighted;
  final RaceStanding standing;
  final RaceMetric metric;
  final bool isMe;
  final bool showRole;
  final bool first;
  final bool last;
  final bool divider;

  @override
  Widget build(BuildContext context) {
    final textColor = isMe ? AppColors.primary : AppColors.ink;
    final name = isMe
        ? context.l10n.raceYouName(standing.racer.shortName)
        : standing.racer.name;
    const radius = Radius.circular(AppRadius.lg);
    return AnimatedContainer(
      duration: const Duration(milliseconds: 400),
      decoration: BoxDecoration(
        color: highlighted
            ? AppColors.goldSoft
            : isMe
            ? AppColors.primarySoft
            : AppColors.surface.withValues(alpha: 0),
        borderRadius: BorderRadius.vertical(
          top: first ? radius : Radius.zero,
          bottom: last ? radius : Radius.zero,
        ),
        border: divider
            ? const Border(bottom: BorderSide(color: AppColors.line))
            : null,
      ),
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.lg,
        vertical: 14,
      ),
      child: Row(
        children: [
          SizedBox(
            width: 40,
            child: Text(
              '${standing.rank}',
              style: AppText.subtitle.copyWith(
                color: textColor,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          Expanded(
            child: Row(
              children: [
                Flexible(
                  child: Text(
                    name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppText.body.copyWith(
                      color: textColor,
                      fontWeight: isMe ? FontWeight.w700 : FontWeight.w500,
                    ),
                  ),
                ),
                if (showRole) ...[
                  const SizedBox(width: 8),
                  TagChip(standing.racer.role),
                ],
              ],
            ),
          ),
          const SizedBox(width: 12),
          Text(
            metric.format(standing.value),
            style: AppText.body.copyWith(
              color: textColor,
              fontWeight: FontWeight.w700,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _LoadingRow extends StatelessWidget {
  const _LoadingRow();

  @override
  Widget build(BuildContext context) {
    return const Padding(
      padding: EdgeInsets.symmetric(vertical: AppSpacing.md),
      child: Center(
        child: SizedBox.square(
          dimension: 20,
          child: CircularProgressIndicator(strokeWidth: 2),
        ),
      ),
    );
  }
}

class _Gap extends StatelessWidget {
  const _Gap();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: AppColors.background,
      padding: const EdgeInsets.symmetric(vertical: 2),
      alignment: Alignment.center,
      child: Text(
        '···',
        style: AppText.label.copyWith(color: AppColors.inkFaint),
      ),
    );
  }
}
