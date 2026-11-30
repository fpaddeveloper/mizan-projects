import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/layout/responsive.dart';

void main() {
  testWidgets('each card goes under the shortest column, leaving no gaps', (
    tester,
  ) async {
    Widget box(String key, double height) =>
        SizedBox(key: ValueKey(key), height: height);
    await tester.pumpWidget(
      Directionality(
        textDirection: TextDirection.ltr,
        child: Align(
          alignment: Alignment.topLeft,
          child: SizedBox(
            width: 700,
            child: ResponsiveGrid(
              spacing: 10,
              children: [
                box('picture', 200),
                box('a', 60),
                box('b', 60),
                box('c', 60),
                box('d', 60),
              ],
            ),
          ),
        ),
      ),
    );
    Offset at(String key) => tester.getTopLeft(find.byKey(ValueKey(key)));
    // Two columns of 345: the tall card on the left, three short ones
    // stacked beside it, the fifth back under the tall one
    expect(at('picture'), Offset.zero);
    expect(at('a'), const Offset(355, 0));
    expect(at('b'), const Offset(355, 70));
    expect(at('c'), const Offset(355, 140));
    expect(at('d'), const Offset(0, 210));
    expect(tester.getSize(find.byType(ResponsiveGrid)).height, 270);
    expect(tester.getSize(find.byKey(const ValueKey('a'))).width, 345);
  });
}
