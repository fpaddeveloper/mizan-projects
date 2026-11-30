import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/net/external_link.dart';
import 'package:mizan_go_mobile/core/widgets/rich_text_view.dart';
import 'package:mizan_go_mobile/features/campaign/domain/campaign_models.dart';

Campaign _campaign(String target, {String? body, String? link}) =>
    Campaign.fromJson({
      'id': 1,
      'start_at': '2026-12-01T00:00:00+07:00',
      'end_at': '2026-12-31T23:59:59+07:00',
      'bg_color': '#062550',
      'alt_text': 'Promo',
      'banner_url': '/storage/campaigns/banner.jpg',
      'cta_label': 'Lihat',
      'target': target,
      'body': body,
      'link_url': link,
    }, baseUrl: 'http://api.test');

void main() {
  test('page and link campaigns carry what they open', () {
    final page = _campaign('page', body: '<div>Hi</div>');
    expect(page.body, '<div>Hi</div>');
    expect(page.linkUrl, isNull);

    final link = _campaign('link', link: 'https://www.mizan.id/promo');
    expect(link.linkUrl, Uri.parse('https://www.mizan.id/promo'));
    expect(link.body, isNull);

    // Only real web addresses, and only for the matching target
    expect(_campaign('link', link: 'javascript:alert(1)').linkUrl, isNull);
    expect(_campaign('link', link: 'mizan.id').linkUrl, isNull);
    expect(_campaign('race', body: '<div>x</div>').body, isNull);
  });

  testWidgets('rich text shows its formatting and passes taps on links', (
    tester,
  ) async {
    Uri? tapped;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: RichTextView(
            html:
                '<h1>Hadiah Race</h1>'
                '<div>Juara dapat <strong>umroh</strong>.<br><br></div>'
                '<ul><li>Satu</li><li>Dua</li></ul>'
                '<ol><li>Pertama</li></ol>'
                '<div><a href="https://mizan.id/s">Syarat</a> '
                '<a href="javascript:x()">bad</a></div>',
            onLink: (url) => tapped = url,
          ),
        ),
      ),
    );

    expect(find.text('Hadiah Race'), findsOneWidget);
    expect(find.text('Juara dapat umroh.', findRichText: true), findsOneWidget);
    expect(find.text('•'), findsNWidgets(2));
    expect(find.text('1.'), findsOneWidget);
    expect(find.text('Pertama', findRichText: true), findsOneWidget);

    await tester.tapOnText(find.textRange.ofSubstring('Syarat'));
    expect(tapped, Uri.parse('https://mizan.id/s'));

    tapped = null;
    await tester.tapOnText(find.textRange.ofSubstring('bad'));
    expect(tapped, isNull);
  });

  testWidgets('stat boxes show each line as a label and a value', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: RichTextView(
            html:
                '<dl>Aset: 18 M<br>PBY: <strong>10 M</strong><br><br>'
                'Jam: 10:30<br>Naik 12%</dl>',
            onLink: (_) {},
          ),
        ),
      ),
    );

    expect(find.byType(StatBoxes), findsOneWidget);
    for (final text in ['Aset', '18 M', 'PBY', '10 M', 'Jam', '10:30']) {
      expect(find.text(text), findsOneWidget);
    }
    // No colon: the whole line is the value
    expect(find.text('Naik 12%'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a link only opens after confirming', (tester) async {
    late BuildContext ctx;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (context) {
              ctx = context;
              return const SizedBox.shrink();
            },
          ),
        ),
      ),
    );

    final result = openExternalLink(
      ctx,
      Uri.parse('https://www.mizan.id/promo'),
    );
    await tester.pumpAndSettle();

    expect(find.text('Open this link?'), findsOneWidget);
    expect(find.text('www.mizan.id'), findsOneWidget);

    await tester.tap(find.text('Cancel'));
    await tester.pumpAndSettle();
    expect(await result, isFalse);
  });
}
