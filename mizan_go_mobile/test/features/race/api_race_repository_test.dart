import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/race/data/api_race_repository.dart';
import 'package:mizan_go_mobile/features/race/domain/race_models.dart';

void main() {
  const query = RaceQuery(
    period: RacePeriod.season,
    metric: RaceMetric.acquisition,
  );

  test('parses the /api/race reply', () {
    final board = parseRaceBoard(query, {
      'scope_label': 'GBRM only',
      'as_of': '2026-10-31',
      'participants': 12,
      'standings': [
        {
          'rank': 1,
          'marketing_name': '2316',
          'name': 'Ira Repti Restiani',
          'role': 'GBRM',
          'value': 350000000,
          'photo_url': null,
        },
        {
          'rank': 2,
          'marketing_name': '10001',
          'name': '10001',
          'role': null,
          'value': 120.5,
          'photo_url': null,
        },
      ],
      'me': {
        'rank': 1,
        'marketing_name': '2316',
        'name': 'Ira Repti Restiani',
        'role': 'GBRM',
        'value': 350000000,
        'photo_url': null,
      },
      'trend': [
        {
          'marketing_name': '2316',
          'name': 'Ira Repti Restiani',
          'role': 'GBRM',
          'monthly': [100, 350],
        },
      ],
    });

    expect(board.scopeLabel, 'GBRM only');
    expect(board.monthly, isTrue);
    expect(board.updatedAt, DateTime(2026, 10, 31));
    expect(board.participantCount, 12);
    expect(board.standings.first.racer.shortName, 'Ira R.');
    expect(board.standings.first.racer.podiumName, 'Ira Repti');
    expect(board.standings.first.racer.initials, 'IR');
    expect(board.standings.first.volume, 350000000);
    expect(board.standings[1].racer.role, '—');
    expect(board.isMe(board.standings.first), isTrue);
    expect(board.trend.single.monthly, [100.0, 350.0]);
  });

  test('handles no data and no own row', () {
    final board = parseRaceBoard(query, {
      'scope_label': 'All roles',
      'as_of': null,
      'participants': 0,
      'standings': [],
      'me': null,
      'trend': [],
    });

    expect(board.standings, isEmpty);
    expect(board.me, isNull);
    expect(board.participantCount, 0);
  });

  test('withMore appends the next page and stops when complete', () {
    Map<String, Object?> row(int rank) => {
      'rank': rank,
      'marketing_name': 'S$rank',
      'name': 'Sales $rank',
      'role': 'GBRM',
      'value': 1000 - rank,
    };
    final first = parseRaceBoard(query, {
      'scope_label': 'All roles',
      'as_of': '2026-10-31',
      'participants': 4,
      'standings': [row(1), row(2)],
      'me': row(4),
      'trend': [],
    });
    expect(first.hasMore, isTrue);

    final more = first.withMore([
      RaceStanding.fromJson(row(2)),
      RaceStanding.fromJson(row(3)),
      RaceStanding.fromJson(row(4)),
    ]);
    expect(more.standings.map((s) => s.rank), [1, 2, 3, 4]);
    expect(more.hasMore, isFalse);
    expect(more.me?.rank, 4);
  });
}
