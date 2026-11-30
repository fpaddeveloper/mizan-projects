import 'package:flutter/foundation.dart';

import '../../../core/utils/formatters.dart';
import '../../../core/l10n/l10n.dart';

/// Whose ranking is shown: only people with my role, or everybody.
enum RaceScope {
  myRole,
  topPerson;

  String get label => switch (this) {
    myRole => l10nNow.raceScopeMyRole,
    topPerson => l10nNow.raceScopeTopPerson,
  };
}

/// Time window of the ranking. [season] is the current calendar year.
enum RacePeriod { today, season }

/// What people are ranked by. Every metric is a Rupiah volume (never a count
/// of accounts).
enum RaceMetric {
  position,
  acquisition,
  averageBalance,
  reward;

  String get label => switch (this) {
    position => l10nNow.raceMetricPosition,
    acquisition => l10nNow.raceMetricAcquisition,
    averageBalance => l10nNow.raceMetricAverageBalance,
    reward => l10nNow.raceMetricReward,
  };

  String format(num value) => formatRupiahCompact(value);
}

@immutable
class RaceQuery {
  const RaceQuery({
    this.scope = RaceScope.myRole,
    this.period = RacePeriod.today,
    this.metric = RaceMetric.acquisition,
  });

  final RaceScope scope;
  final RacePeriod period;
  final RaceMetric metric;

  RaceQuery copyWith({
    RaceScope? scope,
    RacePeriod? period,
    RaceMetric? metric,
  }) => RaceQuery(
    scope: scope ?? this.scope,
    period: period ?? this.period,
    metric: metric ?? this.metric,
  );

  @override
  bool operator ==(Object other) =>
      other is RaceQuery &&
      other.scope == scope &&
      other.period == period &&
      other.metric == metric;

  @override
  int get hashCode => Object.hash(scope, period, metric);
}

/// A sales person in the race.
@immutable
class Racer {
  const Racer({
    required this.id,
    required this.name,
    required this.shortName,
    required this.role,
    this.photoUrl,
  });

  /// From the `/api/race` JSON.
  factory Racer.fromJson(Map<String, Object?> json) {
    final name = (json['name'] as String?) ?? json['marketing_name']! as String;
    return Racer(
      id: json['marketing_name']! as String,
      name: name,
      shortName: shortNameOf(name),
      role: (json['role'] as String?) ?? '—',
      photoUrl: json['photo_url'] as String?,
    );
  }

  final String id;
  final String name;

  /// Name that fits on the podium, e.g. "Sari W.".
  final String shortName;

  /// Role code, e.g. "GBRM", "PBRM", "HFO".
  final String role;
  final String? photoUrl;

  /// "Ira Repti Restiani" → "Ira R."; single words (or sales codes) stay as is.
  static String shortNameOf(String name) {
    final parts = name.trim().split(RegExp(r'\s+'));
    if (parts.length < 2) return name.trim();
    return '${parts.first} ${parts.last[0].toUpperCase()}.';
  }

  /// Name on the podium: the first two words, without degrees after a
  /// comma. "Rr Mahardika Prastiti, SH" → "Rr Mahardika".
  String get podiumName {
    final words = name.split(',').first.trim().split(RegExp(r'\s+'));
    return words.take(2).join(' ');
  }

  String get initials {
    final parts = name.trim().split(RegExp(r'\s+'));
    final first = parts.first[0];
    final last = parts.length > 1 ? parts.last[0] : '';
    return (first + last).toUpperCase();
  }
}

/// One row of the ranking.
@immutable
class RaceStanding {
  const RaceStanding({
    required this.racer,
    required this.rank,
    required this.value,
    required this.volume,
    this.rankChange,
  });

  /// From the `/api/race` JSON. Every metric is already a Rupiah volume.
  factory RaceStanding.fromJson(Map<String, Object?> json) {
    final value = json['value']! as num;
    return RaceStanding(
      racer: Racer.fromJson(json),
      rank: (json['rank']! as num).toInt(),
      value: value,
      volume: value,
    );
  }

  final Racer racer;
  final int rank;

  /// Score for the selected [RaceMetric].
  final num value;

  /// Volume in Rupiah, shown under the name on the podium.
  final num volume;

  /// Places gained since the previous period (negative = dropped).
  final int? rankChange;
}

/// The roles among [roles], most people first, as the server labels the
/// everybody ranking: "GBRM & PBRM", "Senior, Junior & Trainee", or the first
/// three and "+N" when there are more. "All roles" when nobody has one.
String rolesLabel(Iterable<String> roles) {
  final counts = <String, int>{};
  for (final role in roles.map((r) => r.trim())) {
    if (role.isEmpty || role == '—') continue;
    counts[role] = (counts[role] ?? 0) + 1;
  }
  final names = counts.keys.toList()
    ..sort((a, b) {
      final byCount = counts[b]!.compareTo(counts[a]!);
      return byCount != 0 ? byCount : a.compareTo(b);
    });
  return switch (names.length) {
    0 => 'All roles',
    1 => names.single,
    > 3 => '${names.take(3).join(', ')} +${names.length - 3}',
    _ => '${names.take(names.length - 1).join(', ')} & ${names.last}',
  };
}

/// Monthly values of one person for the season chart (January first).
@immutable
class RaceTrendLine {
  const RaceTrendLine({required this.racer, required this.monthly});

  final Racer racer;
  final List<double> monthly;
}

/// Everything the race screen needs for one [RaceQuery].
@immutable
class RaceBoard {
  const RaceBoard({
    required this.query,
    required this.scopeLabel,
    required this.updatedAt,
    required this.standings,
    required this.me,
    this.trend = const [],
    this.participants,
    this.monthly = false,
  });

  final RaceQuery query;

  /// From the data: "GBRM only" for my role, the roles in the ranking
  /// ("GBRM & PBRM") for everybody.
  final String scopeLabel;
  final DateTime updatedAt;

  /// Data are month-end snapshots: [updatedAt] is a date, not a time.
  final bool monthly;

  /// Sorted by rank, best first.
  final List<RaceStanding> standings;

  /// The signed-in user's row; null when they have no sales code or no data.
  final RaceStanding? me;

  /// Season only: #1–#3 followed by me.
  final List<RaceTrendLine> trend;

  /// Everybody in scope, when the server sends a shortened list.
  final int? participants;

  int get participantCount => participants ?? standings.length;

  /// More people to load below [standings].
  bool get hasMore => standings.length < participantCount;

  /// This board with [more] ranking rows appended (duplicates ignored).
  RaceBoard withMore(List<RaceStanding> more) {
    final last = standings.isEmpty ? 0 : standings.last.rank;
    return RaceBoard(
      query: query,
      scopeLabel: scopeLabel,
      updatedAt: updatedAt,
      standings: [...standings, ...more.where((s) => s.rank > last)],
      me: me,
      trend: trend,
      participants: participants,
      monthly: monthly,
    );
  }

  List<RaceStanding> get podium => standings.take(3).toList();
  bool isMe(RaceStanding standing) => standing.racer.id == me?.racer.id;
}
