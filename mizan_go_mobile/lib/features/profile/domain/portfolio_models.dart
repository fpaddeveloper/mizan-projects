import 'package:flutter/foundation.dart';

import '../../race/domain/race_models.dart';

/// Where I stand among a group of people.
@immutable
class PortfolioRank {
  const PortfolioRank({required this.rank, required this.of, this.label});

  factory PortfolioRank.fromJson(Map<String, Object?> json) => PortfolioRank(
    rank: (json['rank'] as num?)?.toInt(),
    of: (json['of'] as num?)?.toInt() ?? 0,
    label: json['label'] as String?,
  );

  /// Null when I'm not in this ranking.
  final int? rank;
  final int of;

  /// Role code for the "my role" ranking, e.g. "GBRM".
  final String? label;
}

/// One month-end on my chart; [value] is null when there's no data.
@immutable
class PortfolioMonth {
  const PortfolioMonth(this.month, this.value);

  final DateTime month;
  final double? value;
}

/// My numbers for one race metric. Every value is Rupiah.
@immutable
class MetricPortfolio {
  const MetricPortfolio({
    required this.metric,
    required this.cumulative,
    required this.asOf,
    required this.seasonYear,
    required this.current,
    required this.previous,
    required this.season,
    required this.rankRole,
    required this.rankAll,
    required this.months,
  });

  factory MetricPortfolio.fromJson(Map<String, Object?> json) {
    final role = json['rank_role'] as Map?;
    return MetricPortfolio(
      metric: RaceMetric.values.byName(json['metric']! as String),
      cumulative: json['cumulative'] as bool? ?? false,
      asOf: DateTime.parse(json['as_of']! as String),
      seasonYear: (json['season_year']! as num).toInt(),
      current: (json['current'] as num?)?.toDouble(),
      previous: (json['previous'] as num?)?.toDouble(),
      season: (json['season'] as num?)?.toDouble(),
      rankRole: role == null
          ? null
          : PortfolioRank.fromJson(role.cast<String, Object?>()),
      rankAll: PortfolioRank.fromJson(
        (json['rank_all']! as Map).cast<String, Object?>(),
      ),
      months: [
        for (final m in json['months'] as List? ?? const [])
          PortfolioMonth(
            DateTime.parse('${(m as Map)['month']}-01'),
            (m['value'] as num?)?.toDouble(),
          ),
      ],
    );
  }

  final RaceMetric metric;

  /// Acquisition adds up over the season; Position is a month-end balance.
  final bool cumulative;
  final DateTime asOf;
  final int seasonYear;

  /// Latest month-end.
  final double? current;

  /// The month before [current].
  final double? previous;
  final double? season;
  final PortfolioRank? rankRole;
  final PortfolioRank rankAll;

  /// The last 12 month-ends, oldest first.
  final List<PortfolioMonth> months;

  bool get hasData => months.any((m) => m.value != null);

  /// What the chart shows. Position: the last 12 month-ends. Acquisition:
  /// this season's running total from January, like the race's season
  /// chart (10 jt in Jan and 10 jt in Feb shows 20 jt in Feb).
  List<PortfolioMonth> get chartMonths {
    if (!cumulative) return months;
    var total = 0.0;
    return [
      for (final m in months.where((m) => m.month.year == seasonYear))
        PortfolioMonth(m.month, total += m.value ?? 0),
    ];
  }

  /// The month's own value (for Acquisition: what was acquired that month).
  double? valueIn(DateTime month) => months
      .where((m) => m.month.year == month.year && m.month.month == month.month)
      .firstOrNull
      ?.value;
}

/// How a column of an RM Workstation sheet is shown.
enum WorkstationColumnKind {
  text,
  number,
  rupiah;

  static WorkstationColumnKind of(Object? value) => switch (value) {
    'number' => number,
    'rupiah' => rupiah,
    _ => text,
  };
}

@immutable
class WorkstationColumn {
  const WorkstationColumn(this.label, this.kind);

  final String label;
  final WorkstationColumnKind kind;

  bool get isText => kind == WorkstationColumnKind.text;
}

enum WorkstationRowKind { line, subtotal, total }

/// One row of a sheet's pivot: a value per column, `null` where empty.
@immutable
class WorkstationRow {
  const WorkstationRow(this.kind, this.cells);

  final WorkstationRowKind kind;
  final List<Object?> cells;
}

/// One tab: an uploaded sheet as a pivot of my lines. Text columns with one
/// value for all my lines come as [facts] instead of columns.
@immutable
class WorkstationSheet {
  const WorkstationSheet({
    required this.name,
    required this.columns,
    required this.rows,
    this.facts = const [],
  });

  factory WorkstationSheet.fromJson(Map<String, Object?> json) =>
      WorkstationSheet(
        name: json['name'] as String? ?? '',
        facts: [
          for (final f in json['facts'] as List? ?? const [])
            if (f is Map) ('${f['label'] ?? ''}', '${f['value'] ?? ''}'),
        ],
        columns: [
          for (final c in json['columns'] as List? ?? const [])
            if (c is Map)
              WorkstationColumn(
                '${c['label'] ?? ''}',
                WorkstationColumnKind.of(c['kind']),
              ),
        ],
        rows: [
          for (final r in json['rows'] as List? ?? const [])
            if (r is Map)
              WorkstationRow(switch (r['kind']) {
                'subtotal' => WorkstationRowKind.subtotal,
                'total' => WorkstationRowKind.total,
                _ => WorkstationRowKind.line,
              }, List<Object?>.of(r['cells'] as List? ?? const [])),
        ],
      );

  final String name;
  final List<(String label, String value)> facts;
  final List<WorkstationColumn> columns;
  final List<WorkstationRow> rows;

  /// No text columns left: the sheet is one set of numbers, shown as tiles.
  bool get isFigures => !columns.any((c) => c.isText);

  /// The numbers for [isFigures]: the total, or the only row.
  WorkstationRow? get figures =>
      rows.where((r) => r.kind == WorkstationRowKind.total).firstOrNull ??
      rows.firstOrNull;
}

/// My RM Workstation from the admin's upload: a tab per sheet that has lines
/// for me.
@immutable
class Workstation {
  const Workstation({required this.asOf, required this.sheets});

  factory Workstation.fromJson(Map<String, Object?> json) => Workstation(
    asOf: DateTime.tryParse(json['as_of'] as String? ?? ''),
    sheets: [
      for (final s in json['sheets'] as List? ?? const [])
        if (s is Map) WorkstationSheet.fromJson(s.cast<String, Object?>()),
    ],
  );

  final DateTime? asOf;
  final List<WorkstationSheet> sheets;
}

/// My race numbers for every metric that has data.
@immutable
class Portfolio {
  const Portfolio({
    required this.marketingName,
    required this.role,
    required this.metrics,
    this.workstation,
  });

  factory Portfolio.fromJson(Map<String, Object?> json) => Portfolio(
    marketingName: json['marketing_name'] as String?,
    role: json['role'] as String?,
    metrics: [
      for (final m in json['metrics'] as List? ?? const [])
        MetricPortfolio.fromJson((m as Map).cast<String, Object?>()),
    ]..sort((a, b) => a.metric.index.compareTo(b.metric.index)),
    workstation: json['rm_workstation'] is Map
        ? Workstation.fromJson(
            (json['rm_workstation'] as Map).cast<String, Object?>(),
          )
        : null,
  );

  final String? marketingName;
  final String? role;
  final List<MetricPortfolio> metrics;

  /// The tabs under the chart; `null` when the admin's workbook has no
  /// lines for me.
  final Workstation? workstation;

  bool get hasData => metrics.any((m) => m.hasData);
}
