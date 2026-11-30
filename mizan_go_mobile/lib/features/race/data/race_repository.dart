import '../domain/race_models.dart';

/// Source of race data: [ApiRaceRepository] (mizan_go_server) or
/// [DummyRaceRepository] (sample data for previews and tests).
abstract interface class RaceRepository {
  /// Metrics this source has data for, in picker order.
  List<RaceMetric> get metrics;

  /// Emits a new board every time the ranking for [query] changes. The board
  /// may hold only the first page of [RaceBoard.standings].
  Stream<RaceBoard> watchBoard(RaceQuery query);

  /// The next ranking rows after the first [offset] people.
  Future<List<RaceStanding>> fetchStandings(
    RaceQuery query, {
    required int offset,
    int limit = 50,
  });

  /// People in the [query] ranking whose name or sales code contains [term],
  /// best first, each with their rank in the full ranking.
  Future<List<RaceStanding>> search(RaceQuery query, String term);
}
