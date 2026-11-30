import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/shell/tab_history.dart';

const home = 0, dashboard = 1, race = 2, chat = 3, profile = 4;

bool all(int _) => true;

void main() {
  test('back walks the tabs opened before, then Home', () {
    final h = TabHistory(home: home)
      ..moved(home, race)
      ..moved(race, dashboard)
      ..moved(dashboard, profile);

    expect(h.back(shown: all), dashboard);
    expect(h.back(shown: all), race);
    expect(h.back(shown: all), home);
    expect(h.back(shown: all), home);
  });

  test('a tab opened again is not visited twice on the way back', () {
    final h = TabHistory(home: home)
      ..moved(home, race)
      ..moved(race, dashboard)
      ..moved(dashboard, race)
      ..moved(race, dashboard);

    expect(h.back(shown: all), race);
    expect(h.back(shown: all), home);
  });

  test('opening Home starts over', () {
    final h = TabHistory(home: home)
      ..moved(home, race)
      ..moved(race, home)
      ..moved(home, chat);

    expect(h.back(shown: all), home);
  });

  test('tabs that are no longer shown are skipped', () {
    final h = TabHistory(home: home)
      ..moved(home, race)
      ..moved(race, chat)
      ..moved(chat, profile);

    expect(h.back(shown: (t) => t != chat), race);
  });
}
