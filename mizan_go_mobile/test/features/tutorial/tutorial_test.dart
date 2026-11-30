import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/l10n/l10n.dart';
import 'package:mizan_go_mobile/features/tutorial/tutorial.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// A stand-in for the shell: three tabs in an IndexedStack, a tab bar (or a
/// side rail when wide), and the tutorial layer on top, wired like the real
/// one.
class _FakeShell extends StatefulWidget {
  const _FakeShell({required this.sections});

  final Set<TutorialSection> sections;

  @override
  State<_FakeShell> createState() => _FakeShellState();
}

class _FakeShellState extends State<_FakeShell> {
  final keys = TutorialKeys();
  final navKey = GlobalKey();
  var tab = 0;
  List<TutorialStep>? tour;
  var stopped = false;
  var finished = false;

  void select(int i, {bool byTutorial = false}) {
    if (i == tab) return;
    if (!byTutorial && tour != null) {
      stopped = true;
      tour = null;
    }
    setState(() => tab = i);
  }

  Widget card(Key key, double h, Color c) => Container(
    key: key,
    height: h,
    margin: const EdgeInsets.all(16),
    color: c,
  );

  @override
  Widget build(BuildContext context) {
    final wide = MediaQuery.sizeOf(context).width >= 840;
    final pages = IndexedStack(
      index: tab,
      children: [
        ListView(
          children: [
            const SizedBox(height: 60),
            card(keys.homePrayer, 200, Colors.teal),
            const SizedBox(height: 300),
            card(keys.homeRace, 150, Colors.indigo),
            const SizedBox(height: 300),
            card(keys.homeHelp, 140, Colors.blue),
          ],
        ),
        ListView(
          children: [
            Row(
              children: [
                Expanded(child: card(keys.raceControls, 140, Colors.white)),
                IconButton(
                  key: keys.raceSearch,
                  onPressed: () {},
                  icon: const Icon(Icons.search),
                ),
              ],
            ),
            card(keys.raceArt, 360, Colors.amber),
          ],
        ),
        ListView(
          children: [
            card(keys.profileCard, 160, Colors.indigo),
            card(keys.profileWorkstation, 300, Colors.white),
            card(keys.profileSettings, 280, Colors.white),
          ],
        ),
      ],
    );
    final nav = wide
        ? NavigationRail(
            key: navKey,
            selectedIndex: tab,
            onDestinationSelected: select,
            labelType: NavigationRailLabelType.all,
            destinations: const [
              NavigationRailDestination(
                icon: Icon(Icons.home),
                label: Text('Home'),
              ),
              NavigationRailDestination(
                icon: Icon(Icons.flag),
                label: Text('Race'),
              ),
              NavigationRailDestination(
                icon: Icon(Icons.person),
                label: Text('Me'),
              ),
            ],
          )
        : NavigationBar(
            key: navKey,
            selectedIndex: tab,
            onDestinationSelected: select,
            destinations: const [
              NavigationDestination(icon: Icon(Icons.home), label: 'Home'),
              NavigationDestination(icon: Icon(Icons.flag), label: 'Race'),
              NavigationDestination(icon: Icon(Icons.person), label: 'Me'),
            ],
          );
    return Stack(
      children: [
        Scaffold(
          body: wide
              ? Row(
                  children: [
                    nav,
                    Expanded(child: pages),
                  ],
                )
              : pages,
          bottomNavigationBar: wide ? null : nav,
        ),
        Positioned(
          right: 0,
          top: 0,
          child: SafeArea(
            child: TextButton(
              onPressed: () => setState(() {
                tour = tutorialSteps(
                  context.l10n,
                  keys,
                  sections: widget.sections,
                  adzan: true,
                );
              }),
              child: const Text('start'),
            ),
          ),
        ),
        if (tour case final steps?)
          Positioned.fill(
            child: TutorialLayer(
              steps: steps,
              passThrough: navKey,
              showSection: (s) async {
                select(s.index, byTutorial: true);
                await WidgetsBinding.instance.endOfFrame;
              },
              onClose: () => setState(() {
                finished = true;
                tour = null;
              }),
            ),
          ),
      ],
    );
  }
}

Future<_FakeShellState> _pump(
  WidgetTester tester,
  Size size, {
  Set<TutorialSection> sections = const {...TutorialSection.values},
}) async {
  tester.view.physicalSize = size;
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(
    MaterialApp(
      locale: const Locale('id'),
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: _FakeShell(sections: sections),
    ),
  );
  await tester.tap(find.text('start'));
  await tester.pumpAndSettle();
  return tester.state<_FakeShellState>(find.byType(_FakeShell));
}

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  for (final (name, size) in [
    ('phone', const Size(390, 844)),
    ('phone on its side', const Size(844, 390)),
    ('tablet', const Size(834, 1194)),
    ('tablet on its side', const Size(1194, 834)),
  ]) {
    testWidgets('from the start walks through every tab on a $name', (
      tester,
    ) async {
      final shell = await _pump(tester, size);
      final titles = [
        'Jadwal sholat',
        'Race kamu hari ini',
        'Butuh bantuan?',
        'Atur Race-mu',
        'Podium Top 3',
        'Cari siapa saja',
        'Profilmu',
        'RM Workstation',
        'Pengaturan',
      ];
      final tabs = [0, 0, 0, 1, 1, 1, 2, 2, 2];
      final nav = tester.getRect(find.byKey(shell.navKey));
      for (var i = 0; i < titles.length; i++) {
        expect(find.text(titles[i]), findsOneWidget, reason: 'step $i');
        expect(shell.tab, tabs[i], reason: 'tab of step $i');
        // The card stays on screen and off the tab bar
        final button = tester.getRect(find.byType(FilledButton));
        final screen = Offset.zero & size;
        expect(screen.contains(button.topLeft), isTrue, reason: 'step $i');
        expect(
          screen.contains(button.bottomRight - const Offset(1, 1)),
          isTrue,
          reason: 'step $i',
        );
        expect(button.overlaps(nav), isFalse, reason: 'step $i');
        await tester.tap(find.byType(FilledButton));
        await tester.pumpAndSettle();
      }
      expect(shell.finished, isTrue);
      expect(shell.tour, isNull);
      expect(tester.takeException(), isNull);
    });
  }

  testWidgets('one tab only shows its own steps', (tester) async {
    final shell = await _pump(
      tester,
      const Size(390, 844),
      sections: {TutorialSection.race},
    );
    expect(shell.tab, 1);
    expect(find.text('Atur Race-mu'), findsOneWidget);
    // One tab: no tab name above the title
    expect(find.text('RACE'), findsNothing);
    await tester.tap(find.text('Lanjut'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Lanjut'));
    await tester.pumpAndSettle();
    expect(find.text('Cari siapa saja'), findsOneWidget);
    expect(find.text('Mengerti'), findsOneWidget);
  });

  testWidgets('tapping another tab stops the tutorial', (tester) async {
    final shell = await _pump(tester, const Size(390, 844));
    expect(find.text('Jadwal sholat'), findsOneWidget);
    expect(find.text('HOME'), findsOneWidget);

    // The tab bar takes the tap through the dimmed layer
    await tester.tap(find.text('Me'));
    await tester.pumpAndSettle();
    expect(shell.stopped, isTrue);
    expect(shell.tab, 2);
    expect(find.text('Jadwal sholat'), findsNothing);
    expect(find.byType(TutorialLayer), findsNothing);
  });

  testWidgets('it is remembered as seen', (tester) async {
    expect(await TutorialSeen.get(), isFalse);
    await TutorialSeen.set();
    expect(await TutorialSeen.get(), isTrue);
  });
}
