import '../../../core/auth/auth_session.dart';
import '../domain/race_models.dart';
import 'race_repository.dart';

/// Race data from mizan_go_server (`GET /api/race`), filled from the CSVs
/// uploaded on the admin Race Data page.
class ApiRaceRepository implements RaceRepository {
  ApiRaceRepository(this.session);

  final AuthSession session;

  @override
  List<RaceMetric> get metrics => const [
    RaceMetric.acquisition,
    RaceMetric.position,
  ];

  @override
  Stream<RaceBoard> watchBoard(RaceQuery query) async* {
    yield parseRaceBoard(query, await _get(query, offset: 0, limit: 50));
  }

  @override
  Future<List<RaceStanding>> fetchStandings(
    RaceQuery query, {
    required int offset,
    int limit = 50,
  }) async {
    final json = await _get(query, offset: offset, limit: limit);
    return parseRaceBoard(query, json).standings;
  }

  @override
  Future<List<RaceStanding>> search(RaceQuery query, String term) async {
    final json = await session.getJson(
      '/api/race/search',
      query: {..._ranking(query), 'q': term},
    ) as Map<String, Object?>;
    return [
      for (final item in (json['results'] as List? ?? const []))
        RaceStanding.fromJson((item as Map).cast<String, Object?>()),
    ];
  }

  Future<Map<String, Object?>> _get(
    RaceQuery query, {
    required int offset,
    required int limit,
  }) async => await session.getJson(
    '/api/race',
    query: {..._ranking(query), 'offset': '$offset', 'limit': '$limit'},
  ) as Map<String, Object?>;

  Map<String, String> _ranking(RaceQuery query) => {
    'scope': switch (query.scope) {
      RaceScope.myRole => 'my_role',
      RaceScope.topPerson => 'top_person',
    },
    'period': query.period.name,
    'metric': query.metric.name,
  };
}

/// Turns the `/api/race` JSON into a [RaceBoard].
RaceBoard parseRaceBoard(RaceQuery query, Map<String, Object?> json) {
  List<Map<String, Object?>> list(Object? value) => [
    for (final item in (value as List? ?? const []))
      (item as Map).cast<String, Object?>(),
  ];

  final standings = list(json['standings']).map(RaceStanding.fromJson).toList();
  final meJson = json['me'] as Map?;
  final me = meJson == null
      ? null
      : RaceStanding.fromJson(meJson.cast<String, Object?>());
  final asOf = json['as_of'] as String?;

  return RaceBoard(
    query: query,
    scopeLabel: json['scope_label'] as String? ?? '',
    updatedAt: asOf == null ? DateTime.now() : DateTime.parse(asOf),
    monthly: true,
    standings: standings,
    me: me,
    participants: (json['participants'] as num?)?.toInt(),
    trend: [
      for (final line in list(json['trend']))
        RaceTrendLine(
          racer: Racer.fromJson(line),
          monthly: [
            for (final v in (line['monthly'] as List? ?? const []))
              (v as num).toDouble(),
          ],
        ),
    ],
  );
}
