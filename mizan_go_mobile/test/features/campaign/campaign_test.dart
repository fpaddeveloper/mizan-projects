import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/features/campaign/application/campaign_controller.dart';
import 'package:mizan_go_mobile/features/campaign/data/campaign_api.dart';
import 'package:mizan_go_mobile/features/campaign/domain/campaign_models.dart';
import 'package:mizan_go_mobile/features/campaign/presentation/campaign_banner.dart';
import 'package:mizan_go_mobile/features/campaign/presentation/campaign_popup.dart';
import 'package:shared_preferences/shared_preferences.dart';

final _now = DateTime.utc(2026, 12, 10, 3);

Campaign _campaign(
  int id, {
  int priority = 0,
  int version = 1,
  bool popup = true,
  String start = '2026-12-01T00:00:00+07:00',
  String end = '2026-12-31T23:59:59+07:00',
}) => Campaign.fromJson({
  'id': id,
  'version': version,
  'priority': priority,
  'start_at': start,
  'end_at': end,
  'bg_color': '#062550',
  'alt_text': 'Campaign $id',
  'popup_url': popup ? 'https://cdn.test/$id/popup.webp' : null,
  'banner_url': 'https://cdn.test/$id/banner.webp',
  'cta_label': 'Open $id',
  'target': 'race',
}, baseUrl: 'http://api.test');

class _FakeApi implements CampaignApi {
  _FakeApi(this.campaigns);

  List<Campaign> campaigns;
  bool fail = false;

  @override
  AuthSession get session => throw UnimplementedError();

  @override
  Future<List<Campaign>> active() async {
    if (fail) throw Exception('404');
    return [...campaigns];
  }
}

CampaignController _controller(List<Campaign> campaigns, {int userId = 1}) =>
    CampaignController(
      api: _FakeApi(campaigns),
      userId: userId,
      clock: () => _now,
    );

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  test('campaign reads the API JSON', () {
    final c = Campaign.fromJson({
      'id': 4,
      'start_at': '2026-12-01T00:00:00+07:00',
      'end_at': '2026-12-31T23:59:59+07:00',
      'bg_color': '#DDF6F2',
      'banner_url': '/storage/campaigns/4/banner.webp',
      'popup_url': '',
      'cta_label': 'Lihat Dashboard',
      'target': 'dashboard',
      'target_id': 12,
    }, baseUrl: 'http://api.test');

    expect(c.bannerUrl, 'http://api.test/storage/campaigns/4/banner.webp');
    expect(c.popupUrl, isNull);
    expect(c.background, const Color(0xFFDDF6F2));
    expect((c.target.tab, c.target.dashboardId), ('dashboard', 12));
    expect((c.version, c.priority), (1, 0));
  });

  test('bad colors fall back', () {
    expect(parseHexColor('#12345'), isNull);
    expect(parseHexColor('nothex'), isNull);
    expect(parseHexColor(null), isNull);
  });

  test('banners are all the running ones, highest priority first', () async {
    final controller = _controller([
      _campaign(1, priority: 1),
      _campaign(2, priority: 9),
      _campaign(
        3,
        start: '2027-01-01T00:00:00+07:00',
        end: '2027-02-01T00:00:00+07:00',
      ),
      _campaign(4, priority: 5),
      _campaign(5, priority: 3),
      _campaign(6, end: '2026-12-05T00:00:00+07:00'),
    ]);
    expect(controller.banners, isNull);

    await controller.load();
    expect(controller.banners!.map((c) => c.id), [2, 4, 5, 1]);
  });

  test('a failed load leaves Home without banners', () async {
    final controller = _controller([_campaign(1)]);
    (controller.api as _FakeApi).fail = true;
    await controller.load();
    expect(controller.banners, isEmpty);
    expect(await controller.nextPopup(), isNull);
  });

  test('each popup shows once per user and version', () async {
    final controller = _controller([
      _campaign(1, priority: 9, popup: false),
      _campaign(2, priority: 5),
      _campaign(3, priority: 1),
    ]);
    await controller.load();

    final first = await controller.nextPopup();
    expect(first!.id, 2);
    await controller.markSeen(first);
    expect((await controller.nextPopup())!.id, 3);

    // Someone else on the same phone still gets it
    final other = _controller([_campaign(2, priority: 5)], userId: 2);
    await other.load();
    expect((await other.nextPopup())!.id, 2);

    // A replaced poster pops up again
    final api = controller.api as _FakeApi;
    api.campaigns = [_campaign(2, priority: 5, version: 2)];
    await controller.load();
    expect((await controller.nextPopup())!.version, 2);
  });

  Widget app(Widget child) => MaterialApp(
    home: Scaffold(body: ListView(children: [child])),
  );

  testWidgets('no campaign takes no space on Home', (tester) async {
    final controller = _controller([]);
    await controller.load();
    await tester.pumpWidget(
      app(CampaignBanners(controller: controller, onOpen: (_) {})),
    );
    expect(find.byType(PageView), findsNothing);
    expect(find.byType(AspectRatio), findsNothing);
  });

  testWidgets('banners turn by themselves and open their target', (
    tester,
  ) async {
    final controller = _controller([
      _campaign(1, priority: 2),
      _campaign(2, priority: 1),
    ]);
    await controller.load();
    Campaign? opened;
    await tester.pumpWidget(
      app(CampaignBanners(controller: controller, onOpen: (c) => opened = c)),
    );
    await tester.pump();

    expect(find.bySemanticsLabel('Campaign 1'), findsOneWidget);
    await tester.pump(const Duration(seconds: 6));
    await tester.pumpAndSettle();
    expect(find.bySemanticsLabel('Campaign 2'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('Campaign 2'));
    expect(opened?.id, 2);
  });

  testWidgets('many banners swipe round in both directions', (tester) async {
    final controller = _controller([
      for (var i = 1; i <= 4; i++) _campaign(i, priority: 10 - i),
    ]);
    await controller.load();
    await tester.pumpWidget(
      app(CampaignBanners(controller: controller, onOpen: (_) {})),
    );
    await tester.pump();

    Future<void> swipe(double dx) async {
      await tester.drag(find.byType(PageView), Offset(dx, 0));
      await tester.pumpAndSettle();
    }

    for (final id in [2, 3, 4, 1]) {
      await swipe(-500);
      expect(find.bySemanticsLabel('Campaign $id'), findsOneWidget);
    }
    // Back past the first comes round to the last
    await swipe(500);
    expect(find.bySemanticsLabel('Campaign 4'), findsOneWidget);
    expect(find.byType(AnimatedContainer), findsNWidgets(4));
  });

  testWidgets('popup tells whether the user wants to open it', (tester) async {
    final campaign = _campaign(7);
    late BuildContext context;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (c) {
            context = c;
            return const SizedBox();
          },
        ),
      ),
    );

    var result = showCampaignPopup(context, campaign);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Open 7'));
    await tester.pumpAndSettle();
    expect(await result, isTrue);

    result = showCampaignPopup(context, campaign);
    await tester.pumpAndSettle();
    await tester.tap(find.byIcon(Icons.close_rounded));
    await tester.pumpAndSettle();
    expect(await result, isFalse);
  });
}
