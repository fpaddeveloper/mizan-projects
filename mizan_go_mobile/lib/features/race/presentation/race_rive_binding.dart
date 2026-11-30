import 'dart:async';

import 'package:rive/rive.dart';

import '../../../core/rive/mizan_rive.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/utils/formatters.dart';
import '../domain/race_models.dart';
import '../../../core/l10n/l10n.dart';

/// Fills the "Leaderboard" view model used by the "Race Podium" and
/// "Intro Top 3" artboards.
void bindLeaderboard(ViewModelInstance vm, RaceBoard board) {
  const slots = ['first', 'second', 'third'];
  final podium = board.podium;
  for (var i = 0; i < slots.length; i++) {
    final slot = slots[i];
    final standing = i < podium.length ? podium[i] : null;
    final racer = standing?.racer;
    _setString(vm, '$slot/initials', racer?.initials ?? '');
    _setString(vm, '$slot/name', racer?.podiumName ?? '');
    _setString(
      vm,
      '$slot/value',
      standing == null ? '' : formatRupiahCompact(standing.volume),
    );
    _bindPhoto(vm, '$slot/photo', racer?.photoUrl);
  }

  final t = l10nNow;
  final today = board.query.period == RacePeriod.today;
  final allRoles = board.query.scope == RaceScope.topPerson;
  _setString(vm, 'youRank', _rank(board));
  _setString(vm, 'youTitle', switch ((today, allRoles)) {
    (true, false) => t.raceYouToday,
    (true, true) => t.raceYouTodayAll,
    (false, false) => t.raceYouSeason,
    (false, true) => t.raceYouSeasonAll,
  });
  _setString(vm, 'youSubtitle', _rankOf(board));

  _setString(
    vm,
    'eyebrow',
    '${board.query.scope.label.toUpperCase()} · ${t.raceToday.toUpperCase()}',
  );
  _setString(vm, 'title', t.raceTopChampions);
  _setString(vm, 'subtitle', asOfText(board));
}

/// "As of Oct 2026" for month-end data, else "Thu, 5 Nov · updated 13:00".
String asOfText(RaceBoard board) => board.monthly
    ? l10nNow.profileAsOfMonth(
        monthShort(board.updatedAt.month),
        board.updatedAt.year,
      )
    : l10nNow.raceUpdated(
        formatShortDate(board.updatedAt),
        formatTime(board.updatedAt),
      );

String _rank(RaceBoard board) => board.me == null ? '–' : '${board.me!.rank}';

String _rankOf(RaceBoard board) => board.me == null
    ? l10nNow.raceNotRanked
    : l10nNow.raceRankOf(board.me!.rank, '${board.participantCount}');

/// Fills the "RaceChart" view model used by the "Season Trend" artboard.
void bindSeasonChart(ViewModelInstance vm, RaceBoard board) {
  final metric = board.query.metric;
  final unit = _ChartUnit.forMax(
    board.trend
        .expand((line) => line.monthly)
        .fold(0.0, (a, b) => b > a ? b : a),
  );
  for (var i = 0; i < 4; i++) {
    final key = 'racer${i + 1}';
    final line = i < board.trend.length ? board.trend[i] : null;
    final isMe = line != null && line.racer.id == board.me?.racer.id;
    _setString(
      vm,
      '$key/name',
      line == null ? '' : (isMe ? l10nNow.raceYou : line.racer.shortName),
    );
    _setString(
      vm,
      '$key/volume',
      line == null ? '' : metric.format(line.monthly.last),
    );
    _setString(
      vm,
      '$key/values',
      line == null
          ? ''
          : line.monthly
                .map((v) => (v / unit.divisor).toStringAsFixed(1))
                .join(','),
    );
    vm.color('$key/color')?.value = AppColors.chartSeries[i];
  }

  final standings = board.standings;
  final lead = standings.length > 1
      ? standings[0].value - standings[1].value
      : 0;
  _setString(
    vm,
    'leadText',
    standings.isEmpty
        ? ''
        : l10nNow.raceLeadsBy(
            standings.first.racer.shortName,
            metric.format(lead),
          ),
  );
  _setString(vm, 'cardTitle', l10nNow.raceMonthlyTrend(metric.label));
  _setString(vm, 'cardSubtitle', l10nNow.raceTop3AndYou(unit.label));

  final allRoles = board.query.scope == RaceScope.topPerson;
  _setString(vm, 'youRank', _rank(board));
  _setString(
    vm,
    'youTitle',
    allRoles ? l10nNow.raceYouSeasonAll : l10nNow.raceYouSeason,
  );
  _setString(vm, 'youSubtitle', _rankOf(board));

  vm.trigger('replay')?.trigger();
}

void _setString(ViewModelInstance vm, String path, String value) {
  vm.string(path)?.value = value;
}

void _bindPhoto(ViewModelInstance vm, String path, String? url) {
  final property = vm.image(path);
  if (property == null) return;
  if (url == null || url.isEmpty) {
    property.value = null;
    return;
  }
  unawaited(
    MizanRive.networkImage(url)
        .then((image) {
          if (image != null) property.value = image;
        })
        .catchError((Object _) {}),
  );
}

/// Axis unit picked from the largest value, so the chart reads e.g. "48"
/// rather than "0.000048" or "48000000000".
class _ChartUnit {
  const _ChartUnit(this.divisor, this.label);

  factory _ChartUnit.forMax(double max) => switch (max) {
    >= 1e12 => _ChartUnit(1e12, l10nNow.raceUnitTrillion),
    >= 1e9 => _ChartUnit(1e9, l10nNow.raceUnitBillion),
    >= 1e6 => _ChartUnit(1e6, l10nNow.raceUnitMillion),
    >= 1e3 => _ChartUnit(1e3, l10nNow.raceUnitThousand),
    _ => _ChartUnit(1, l10nNow.raceUnitRupiah),
  };

  final double divisor;
  final String label;
}
