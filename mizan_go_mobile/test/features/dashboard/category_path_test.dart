import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/category_path.dart';

CategoryTile _tile(String name, int count) => CategoryTile(
  category: name,
  icon: 'star',
  color: 'blue',
  dashboards: [
    for (var i = 0; i < count; i++)
      Dashboard(id: i, title: '$name $i', url: 'https://x', category: name),
  ],
);

void main() {
  setUpAll(() => RiveArtboard.enabled = false);

  final tiles = [
    for (final (i, name) in const [
      'Funding',
      'Saving Individual Customers',
      'CASA Lock',
      'Priority Banking',
      'Lending',
      'Wealth Management',
      'Transactions',
      'Merchants',
      'Payroll',
      'Other Products',
    ].indexed)
      _tile(name, i + 1),
  ];

  for (final width in const [320.0, 362.0, 440.0]) {
    testWidgets('no text overlaps at width $width', (tester) async {
      tester.view.physicalSize = Size(width, 2400);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.reset);

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: SingleChildScrollView(
              child: CategoryPath(tiles: tiles, lastOpened: 3, onOpen: (_) {}),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      final rects = [
        for (final element in find.byType(Text).evaluate())
          (
            (element.widget as Text).data,
            tester.getRect(find.byWidget(element.widget)),
          ),
      ];
      expect(rects.length, greaterThan(tiles.length * 2));
      for (var a = 0; a < rects.length; a++) {
        for (var b = a + 1; b < rects.length; b++) {
          final overlap = rects[a].$2.intersect(rects[b].$2);
          expect(
            overlap.width > 0 && overlap.height > 0,
            isFalse,
            reason: '"${rects[a].$1}" overlaps "${rects[b].$1}"',
          );
        }
      }
    });
  }

  group('CategoryPathLayout', () {
    for (final width in const [320.0, 393.0, 440.0]) {
      for (var count = 2; count <= 20; count++) {
        test('$count categories at width $width', () {
          final layout = CategoryPathLayout.compute(
            count: count,
            maxWidth: width,
          );
          expect(layout.stops, hasLength(count));
          for (final spot in layout.mascots) {
            // Stays on screen and never covers a category
            expect(spot.rect.left, greaterThanOrEqualTo(0));
            expect(spot.rect.right, lessThanOrEqualTo(layout.width + 0.01));
            expect(spot.rect.bottom, lessThanOrEqualTo(layout.height));
            for (var i = 0; i < count; i++) {
              final overlap = spot.rect.intersect(layout.stopRect(i));
              expect(
                overlap.width > 0 && overlap.height > 0,
                isFalse,
                reason: 'mascot covers stop $i',
              );
            }
          }
          // Every full bend (three stops on one side) gets a mascot
          final fullBends = (count - 1) ~/ 4;
          expect(layout.mascots.length, greaterThanOrEqualTo(fullBends));
        });
      }
    }

    test('few categories stretch to fill the screen', () {
      final short = CategoryPathLayout.compute(
        count: 3,
        maxWidth: 393,
        minHeight: 640,
      );
      expect(short.height, greaterThanOrEqualTo(640));
      expect(short.rowHeight, greaterThan(CategoryPathLayout.baseRowHeight));
      expect(short.mascots, isNotEmpty);

      final long = CategoryPathLayout.compute(
        count: 12,
        maxWidth: 393,
        minHeight: 640,
      );
      expect(long.rowHeight, CategoryPathLayout.baseRowHeight);
    });

    test('two categories still get a mascot', () {
      final layout = CategoryPathLayout.compute(count: 2, maxWidth: 393);
      expect(layout.mascots, hasLength(1));
      expect(layout.mascots.first.bubble, isNotNull);
    });
  });
}
