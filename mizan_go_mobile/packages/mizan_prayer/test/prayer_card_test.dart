import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_prayer/mizan_prayer.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fakes.dart';

void main() {
  setUpAll(() {
    MizanPrayer.riveEnabled = false;
    MizanPrayer.configure(texts: () => const PrayerTextsId());
  });

  testWidgets('shows the next prayer of the located city', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final repository = PrayerRepository(
      api: FakeMyQuran(),
      position: ({required bool ask}) async =>
          const PrayerPosition(-6.1754, 106.8272),
      placeNames: (_) async => ['Kota Jakarta'],
    );
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: PrayerCard(
            repository: repository,
            clock: () => DateTime(2026, 11, 20, 11, 30),
          ),
        ),
      ),
    );
    await tester.pump();
    await tester.pump();

    expect(
      find.bySemanticsLabel(
        'Jadwal salat, Kota Jakarta. salat berikutnya Dzuhur 11:44, 14m lagi. '
        'Ketuk untuk ganti kota.',
      ),
      findsOneWidget,
    );
    expect((await repository.savedChoice())?.city, jakarta);
  });

  testWidgets('the info button tells calculated times and offers Kemenag', (
    tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    final repository = PrayerRepository(
      api: FakeMyQuran(),
      position: ({required bool ask}) async =>
          const PrayerPosition(-6.70, 106.99),
      placeNames: (_) async => ['Kabupaten Cianjur'],
    );
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: PrayerCard(
            repository: repository,
            clock: () => DateTime(2026, 11, 20, 11, 30),
          ),
        ),
      ),
    );
    await tester.pump();
    await tester.pump();

    await tester.tap(find.byTooltip('Sumber jadwal'));
    await tester.pumpAndSettle();
    expect(find.text('Dihitung dari lokasi kamu'), findsOneWidget);
    expect(find.textContaining('Kabupaten Cianjur belum cocok'), findsOneWidget);

    await tester.tap(find.text('Pilih kota Kemenag'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kota Jakarta'));
    await tester.pumpAndSettle();

    final saved = await repository.savedChoice();
    expect(saved!.city, jakarta);
    expect(saved.manual, isTrue);

    await tester.tap(find.byTooltip('Sumber jadwal'));
    await tester.pumpAndSettle();
    expect(find.text('Jadwal resmi Kemenag RI'), findsOneWidget);
    expect(find.text('Ikuti lokasi saya'), findsOneWidget);
  });
}
