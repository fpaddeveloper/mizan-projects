import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/race/data/dummy_race_repository.dart';
import 'package:mizan_go_mobile/features/race/domain/race_models.dart';

void main() {
  final repository = DummyRaceRepository(clock: () => DateTime(2026, 11, 5, 9));

  test('defaults to my role, today, ranked by acquisition', () async {
    final board = await repository.watchBoard(const RaceQuery()).first;
    expect(board.query.metric, RaceMetric.acquisition);
    expect(board.scopeLabel, 'GBRM only');
    expect(board.participantCount, 12);
    expect(board.standings.every((s) => s.racer.role == 'GBRM'), isTrue);
  });

  test('acquisition today follows the mockup order', () async {
    final board = await repository
        .watchBoard(const RaceQuery(metric: RaceMetric.acquisition))
        .first;
    expect(board.podium.first.racer.shortName, 'Sari W.');
    expect(board.me?.rank, 6);
  });

  test('every value is shown as Rupiah', () async {
    for (final metric in RaceMetric.values) {
      final board = await repository
          .watchBoard(RaceQuery(metric: metric))
          .first;
      for (final standing in board.standings) {
        expect(metric.format(standing.value), startsWith('Rp '));
        expect(standing.volume, standing.value);
      }
    }
  });

  test('ranks are sorted and contiguous', () async {
    for (final scope in RaceScope.values) {
      for (final period in RacePeriod.values) {
        for (final metric in RaceMetric.values) {
          final query = RaceQuery(scope: scope, period: period, metric: metric);
          final board = await repository.watchBoard(query).first;
          final ranks = board.standings.map((s) => s.rank).toList();
          expect(ranks, List.generate(ranks.length, (i) => i + 1));
          for (var i = 1; i < board.standings.length; i++) {
            expect(
              board.standings[i - 1].value >= board.standings[i].value,
              isTrue,
            );
          }
        }
      }
    }
  });

  test('season has a trend line per month for top 3 and me', () async {
    final board = await repository
        .watchBoard(
          const RaceQuery(
            period: RacePeriod.season,
            metric: RaceMetric.position,
          ),
        )
        .first;
    expect(board.trend, hasLength(4));
    expect(board.trend.last.racer.id, board.me?.racer.id);
    expect(board.trend.every((line) => line.monthly.length == 11), isTrue);
    expect(board.trend.first.monthly.last, board.podium.first.value);
  });
}
