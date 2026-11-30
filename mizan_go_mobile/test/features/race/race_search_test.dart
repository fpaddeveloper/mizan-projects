import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/features/race/data/dummy_race_repository.dart';
import 'package:mizan_go_mobile/features/race/data/race_repository.dart';
import 'package:mizan_go_mobile/features/race/domain/race_models.dart';
import 'package:mizan_go_mobile/features/race/presentation/race_page.dart';

/// 150 people sent 50 at a time, like the server does.
class _PagedRepository implements RaceRepository {
  int fetches = 0;

  static final _standings = [
    for (var i = 1; i <= 150; i++)
      RaceStanding(
        racer: Racer(
          id: '${1000 + i}',
          name: 'Sales Number $i',
          shortName: 'Sales $i',
          role: 'GBRM',
        ),
        rank: i,
        value: (200 - i) * 1e6,
        volume: (200 - i) * 1e6,
      ),
  ];

  @override
  List<RaceMetric> get metrics => const [RaceMetric.acquisition];

  @override
  Stream<RaceBoard> watchBoard(RaceQuery query) async* {
    yield RaceBoard(
      query: query,
      scopeLabel: 'GBRM only',
      updatedAt: DateTime(2026, 10, 31),
      standings: _standings.take(50).toList(),
      me: null,
      participants: _standings.length,
    );
  }

  @override
  Future<List<RaceStanding>> fetchStandings(
    RaceQuery query, {
    required int offset,
    int limit = 50,
  }) async {
    fetches++;
    return _standings.skip(offset).take(limit).toList();
  }

  @override
  Future<List<RaceStanding>> search(RaceQuery query, String term) async =>
      _standings.where((s) => s.racer.name.endsWith(' $term')).toList();
}

void main() {
  setUpAll(() => RiveArtboard.enabled = false);

  testWidgets('finds a sales person far down and scrolls to their row', (
    tester,
  ) async {
    final repository = _PagedRepository();
    await tester.pumpWidget(
      MaterialApp(home: RacePage(repository: repository)),
    );
    await tester.pumpAndSettle();
    expect(find.text('Sales Number 137'), findsNothing);

    await tester.tap(find.byTooltip('Find sales'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), '137');
    await tester.pumpAndSettle(const Duration(milliseconds: 400));
    expect(find.text('#137'), findsOneWidget);

    await tester.tap(find.text('#137'));
    await tester.pumpAndSettle();

    // The missing ranks were loaded and the row is now on screen
    expect(repository.fetches, greaterThan(0));
    final row = find.text('Sales Number 137');
    expect(row, findsOneWidget);
    final screen = tester.getRect(find.byType(RacePage));
    expect(screen.contains(tester.getCenter(row)), isTrue);
  });

  testWidgets('a pill leads down to the ranking under the podium', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 700);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MaterialApp(home: RacePage(repository: _PagedRepository())),
    );
    await tester.pumpAndSettle();
    double opacity() => tester
        .widget<AnimatedOpacity>(
          find.ancestor(
            of: find.text('See the ranking'),
            matching: find.byType(AnimatedOpacity),
          ),
        )
        .opacity;
    expect(opacity(), 1);
    expect(find.text('Sales Number 4'), findsNothing);

    await tester.tap(find.text('See the ranking'));
    await tester.pumpAndSettle();
    expect(find.text('Sales Number 4'), findsOneWidget);
    expect(opacity(), 0);
  });

  test('dummy search matches name or code and keeps the rank', () async {
    final repository = DummyRaceRepository(
      clock: () => DateTime(2026, 11, 5, 9),
    );
    const query = RaceQuery();
    final board = await repository.watchBoard(query).first;

    final byName = await repository.search(query, 'WULAN');
    expect(byName.map((s) => s.racer.name), contains('Sari Wulandari'));
    for (final found in byName) {
      final inBoard = board.standings.firstWhere(
        (s) => s.racer.id == found.racer.id,
      );
      expect(found.rank, inBoard.rank);
    }

    final byCode = await repository.search(query, 'rudi-arman');
    expect(byCode.single.racer.name, 'Rudi Arman');
    expect(await repository.search(query, '  '), isEmpty);
  });
}
