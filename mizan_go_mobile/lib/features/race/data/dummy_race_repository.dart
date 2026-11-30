import 'dart:math';

import '../domain/race_models.dart';
import 'race_repository.dart';

/// Sample data that follows the mockup in `ref/`. Replace with a Firestore
/// repository once the backend is ready.
class DummyRaceRepository implements RaceRepository {
  DummyRaceRepository({DateTime Function()? clock})
    : _now = clock ?? DateTime.now;

  final DateTime Function() _now;

  static const _myRole = 'GBRM';
  static const _meId = 'rudi-arman';

  static const _people = [
    Racer(id: _meId, name: 'Rudi Arman', shortName: 'Rudi A.', role: 'GBRM'),
    Racer(
      id: 'sari-wulandari',
      name: 'Sari Wulandari',
      shortName: 'Sari W.',
      role: 'GBRM',
    ),
    Racer(
      id: 'dodi-pratama',
      name: 'Dodi Pratama',
      shortName: 'Dodi P.',
      role: 'GBRM',
    ),
    Racer(
      id: 'budi-santoso',
      name: 'Budi Santoso',
      shortName: 'Budi S.',
      role: 'GBRM',
    ),
    Racer(
      id: 'rina-marlina',
      name: 'Rina Marlina',
      shortName: 'Rina M.',
      role: 'GBRM',
    ),
    Racer(
      id: 'eko-ramadhan',
      name: 'Eko Ramadhan',
      shortName: 'Eko R.',
      role: 'GBRM',
    ),
    Racer(
      id: 'fajar-nugroho',
      name: 'Fajar Nugroho',
      shortName: 'Fajar N.',
      role: 'GBRM',
    ),
    Racer(
      id: 'lina-kusuma',
      name: 'Lina Kusuma',
      shortName: 'Lina K.',
      role: 'GBRM',
    ),
    Racer(
      id: 'tono-hartono',
      name: 'Tono Hartono',
      shortName: 'Tono H.',
      role: 'GBRM',
    ),
    Racer(
      id: 'wulan-sari',
      name: 'Wulan Sari',
      shortName: 'Wulan S.',
      role: 'GBRM',
    ),
    Racer(
      id: 'agus-salim',
      name: 'Agus Salim',
      shortName: 'Agus S.',
      role: 'GBRM',
    ),
    Racer(
      id: 'nina-putri',
      name: 'Nina Putri',
      shortName: 'Nina P.',
      role: 'GBRM',
    ),
    Racer(
      id: 'hendra-kusuma',
      name: 'Hendra Kusuma',
      shortName: 'Hendra K.',
      role: 'HFO',
    ),
    Racer(
      id: 'andi-lesmana',
      name: 'Andi Lesmana',
      shortName: 'Andi L.',
      role: 'PBRM',
    ),
    Racer(
      id: 'maya-sari',
      name: 'Maya Sari',
      shortName: 'Maya S.',
      role: 'PBRM',
    ),
    Racer(
      id: 'dewi-anggraini',
      name: 'Dewi Anggraini',
      shortName: 'Dewi A.',
      role: 'HFO',
    ),
    Racer(
      id: 'lukas-tan',
      name: 'Lukas Tan',
      shortName: 'Lukas T.',
      role: 'PBRM',
    ),
    Racer(
      id: 'agus-wibowo',
      name: 'Agus Wibowo',
      shortName: 'Agus W.',
      role: 'PBRM',
    ),
    Racer(
      id: 'citra-lestari',
      name: 'Citra Lestari',
      shortName: 'Citra L.',
      role: 'HFO',
    ),
    Racer(
      id: 'yusuf-hakim',
      name: 'Yusuf Hakim',
      shortName: 'Yusuf H.',
      role: 'PBRM',
    ),
    Racer(
      id: 'putri-ayu',
      name: 'Putri Ayu',
      shortName: 'Putri A.',
      role: 'HFO',
    ),
    Racer(
      id: 'bayu-saputra',
      name: 'Bayu Saputra',
      shortName: 'Bayu S.',
      role: 'PBRM',
    ),
  ];

  /// Accounts opened today in mockup screens 1 and 2, used to give the
  /// acquisition volume the same order as the mockup.
  static const _todayAcquisition = {
    'hendra-kusuma': 7,
    'andi-lesmana': 6,
    'sari-wulandari': 5,
    'maya-sari': 5,
    'dewi-anggraini': 4,
    'lukas-tan': 4,
    'dodi-pratama': 3,
    'budi-santoso': 3,
    'rina-marlina': 2,
    'eko-ramadhan': 2,
    _meId: 1,
    'fajar-nugroho': 1,
  };

  /// Position in billions of Rupiah this season, as in mockup screens 3 and 4.
  static const _seasonPositionB = {
    'andi-lesmana': 130,
    'maya-sari': 118,
    'hendra-kusuma': 109,
    'lukas-tan': 104,
    'dewi-anggraini': 98,
    'agus-wibowo': 95,
    'dodi-pratama': 48,
    'budi-santoso': 44,
    'sari-wulandari': 41,
    'rina-marlina': 35,
    'eko-ramadhan': 33,
    'fajar-nugroho': 32,
    _meId: 31,
  };

  @override
  List<RaceMetric> get metrics => RaceMetric.values;

  @override
  Future<List<RaceStanding>> fetchStandings(
    RaceQuery query, {
    required int offset,
    int limit = 50,
  }) async => _build(query).standings.skip(offset).take(limit).toList();

  @override
  Future<List<RaceStanding>> search(RaceQuery query, String term) async {
    final needle = term.trim().toLowerCase();
    if (needle.isEmpty) return const [];
    return _build(query).standings
        .where(
          (s) =>
              s.racer.name.toLowerCase().contains(needle) ||
              s.racer.id.toLowerCase().contains(needle),
        )
        .take(20)
        .toList();
  }

  @override
  Stream<RaceBoard> watchBoard(RaceQuery query) async* {
    await Future<void>.delayed(const Duration(milliseconds: 200));
    yield _build(query);
  }

  RaceBoard _build(RaceQuery query) {
    final now = _now();
    final people = query.scope == RaceScope.myRole
        ? _people.where((p) => p.role == _myRole).toList()
        : _people;

    // Ties keep the order of the mockup data.
    final order = {for (final (i, id) in _todayAcquisition.keys.indexed) id: i};
    int tieBreak(Racer racer) =>
        order[racer.id] ?? order.length + _people.indexOf(racer);
    final scored =
        [
          for (final racer in people)
            (
              racer: racer,
              value: _value(racer, query),
              seed: _seed(racer, query),
            ),
        ]..sort((a, b) {
          final byValue = b.value.compareTo(a.value);
          return byValue != 0
              ? byValue
              : tieBreak(a.racer).compareTo(tieBreak(b.racer));
        });

    final standings = [
      for (var i = 0; i < scored.length; i++)
        RaceStanding(
          racer: scored[i].racer,
          rank: i + 1,
          value: scored[i].value,
          volume: scored[i].value,
          rankChange: query.period == RacePeriod.season
              ? Random(scored[i].seed).nextInt(5) - 2
              : null,
        ),
    ];
    final me = standings.firstWhere((s) => s.racer.id == _meId);

    return RaceBoard(
      query: query,
      scopeLabel: query.scope == RaceScope.myRole
          ? '$_myRole only'
          : rolesLabel(people.map((p) => p.role)),
      updatedAt: DateTime(now.year, now.month, now.day, 13),
      standings: standings,
      me: me,
      trend: query.period == RacePeriod.season
          ? _trend(standings, me, now.month)
          : const [],
    );
  }

  /// Same seed on every run (unlike [Object.hash], which is salted per
  /// process), so the sample data doesn't change between launches.
  int _seed(Racer racer, RaceQuery query) =>
      _stableHash('${racer.id}|${query.metric.name}|${query.period.name}');

  static int _stableHash(String text) {
    var hash = 0x811c9dc5;
    for (final unit in text.codeUnits) {
      hash = ((hash ^ unit) * 0x01000193) & 0x7fffffff;
    }
    return hash;
  }

  num _value(Racer racer, RaceQuery query) {
    final random = Random(_seed(racer, query));
    final today = query.period == RacePeriod.today;
    switch (query.metric) {
      case RaceMetric.acquisition:
        // Volume of newly acquired accounts, roughly Rp 20M per account.
        if (today) {
          // Small bonus keeps people with the same count in mockup order.
          final order = _todayAcquisition.keys.toList().indexOf(racer.id);
          final accounts = _todayAcquisition[racer.id] ?? 0;
          final bonus = order < 0 ? 0 : (_todayAcquisition.length - order);
          return accounts * 20e6 + bonus * 150e3 + random.nextDouble() * 1e5;
        }
        return (20 + random.nextInt(120)) * 20e6 + random.nextDouble() * 4e6;
      case RaceMetric.position:
        if (!today) {
          final billions =
              _seasonPositionB[racer.id] ?? 10 + random.nextInt(25);
          return billions * 1e9;
        }
        return (0.2 + random.nextDouble() * 2.8) * 1e9;
      case RaceMetric.averageBalance:
        return (1 + random.nextDouble() * 14) * 1e9;
      case RaceMetric.reward:
        return today
            ? (0.1 + random.nextDouble() * 1.9) * 1e6
            : (5 + random.nextDouble() * 35) * 1e6;
    }
  }

  List<RaceTrendLine> _trend(
    List<RaceStanding> standings,
    RaceStanding me,
    int months,
  ) {
    final picks = [...standings.take(3)];
    if (!picks.contains(me)) picks.add(me);
    return [
      for (final standing in picks)
        RaceTrendLine(
          racer: standing.racer,
          monthly: _curve(
            standing.value.toDouble(),
            months,
            _stableHash(standing.racer.id),
          ),
        ),
    ];
  }

  /// Rising monthly values that end at [end].
  List<double> _curve(double end, int months, int seed) {
    final random = Random(seed);
    final start = end * (0.55 + random.nextDouble() * 0.15);
    return [
      for (var i = 0; i < months; i++)
        months == 1
            ? end
            : start +
                  (end - start) *
                      pow(i / (months - 1), 0.9 + random.nextDouble() * 0.3),
    ];
  }
}
