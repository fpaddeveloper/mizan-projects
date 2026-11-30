import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/auth/auth_session.dart';
import 'package:mizan_go_mobile/core/rive/rive_artboard.dart';
import 'package:mizan_go_mobile/features/dashboard/data/dashboard_repository.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/dashboard_page.dart';
import 'package:mizan_go_mobile/features/dashboard/presentation/dashboard_viewer_page.dart';
import 'package:mizan_go_mobile/l10n/generated/app_localizations.dart';
import 'package:webview_flutter_platform_interface/webview_flutter_platform_interface.dart';

/// Answers what the server would say right now; tests change it.
class _Repository extends DashboardRepository {
  _Repository(this.dashboards) : super(AuthSession());

  List<Dashboard> dashboards;
  int fetches = 0;

  @override
  Future<List<Dashboard>> fetchAll() async {
    fetches++;
    return dashboards;
  }

  @override
  Future<List<int>> recentIds() async => const [];

  @override
  Future<List<CategoryLook>> fetchCategoryLooks() async => const [];

  @override
  Future<void> markViewed(int id) async {}

  @override
  Future<String> urlFor(int id, Map<String, String> selections) async =>
      'https://x';
}

class _WebViews extends WebViewPlatform {
  @override
  PlatformWebViewController createPlatformWebViewController(
    PlatformWebViewControllerCreationParams params,
  ) => _Controller(params);

  @override
  PlatformNavigationDelegate createPlatformNavigationDelegate(
    PlatformNavigationDelegateCreationParams params,
  ) => _Delegate(params);

  @override
  PlatformWebViewWidget createPlatformWebViewWidget(
    PlatformWebViewWidgetCreationParams params,
  ) => _Widget(params);
}

class _Controller extends PlatformWebViewController {
  _Controller(super.params) : super.implementation();

  @override
  Future<void> setJavaScriptMode(JavaScriptMode javaScriptMode) async {}

  @override
  Future<void> setBackgroundColor(Color color) async {}

  @override
  Future<void> setPlatformNavigationDelegate(
    PlatformNavigationDelegate handler,
  ) async {}

  @override
  Future<void> loadRequest(LoadRequestParams params) async {}
}

class _Delegate extends PlatformNavigationDelegate {
  _Delegate(super.params) : super.implementation();

  @override
  Future<void> setOnProgress(ProgressCallback onProgress) async {}

  @override
  Future<void> setOnPageFinished(PageEventCallback onPageFinished) async {}

  @override
  Future<void> setOnWebResourceError(
    WebResourceErrorCallback onWebResourceError,
  ) async {}
}

class _Widget extends PlatformWebViewWidget {
  _Widget(super.params) : super.implementation();

  @override
  Widget build(BuildContext context) => const SizedBox.expand();
}

Dashboard _funding({bool down = false}) => Dashboard(
  id: 1,
  title: 'Funding Harian',
  url: down ? '' : 'https://x',
  category: 'Funding',
  available: !down,
);

Future<void> _pump(WidgetTester tester, Widget page) async {
  await tester.pumpWidget(
    MaterialApp(
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      home: page,
    ),
  );
  await tester.pump();
}

void main() {
  setUpAll(() {
    RiveArtboard.enabled = false;
    WebViewPlatform.instance = _WebViews();
  });

  testWidgets('the dashboard tab loads again on a change, only while shown', (
    tester,
  ) async {
    final repo = _Repository([_funding()]);
    Widget page({required bool active}) => Scaffold(
      body: DashboardPage(repository: repo, active: active),
    );
    await _pump(tester, page(active: true));
    await tester.pumpAndSettle();
    expect(repo.fetches, 1);

    repo.changed();
    await tester.pumpAndSettle();
    expect(repo.fetches, 2);

    // Another tab is shown: it waits until the tab opens again
    await _pump(tester, page(active: false));
    repo.changed();
    await tester.pumpAndSettle();
    expect(repo.fetches, 2);
    await _pump(tester, page(active: true));
    await tester.pumpAndSettle();
    expect(repo.fetches, 3);
  });

  testWidgets('an open dashboard taken down gets a note, never closes, and '
      'offers a reload once it is back', (tester) async {
    final repo = _Repository([_funding()]);
    await _pump(
      tester,
      DashboardViewerPage(dashboard: _funding(), repository: repo),
    );
    expect(
      find.text("Sorry, this dashboard isn't available yet"),
      findsNothing,
    );

    repo
      ..dashboards = [_funding(down: true)]
      ..changed();
    await tester.pump();
    expect(
      find.text(
        'This dashboard is being updated. The numbers may change soon.',
      ),
      findsOneWidget,
    );
    expect(
      find.text("Sorry, this dashboard isn't available yet"),
      findsNothing,
    );

    repo
      ..dashboards = [_funding()]
      ..changed();
    await tester.pump();
    expect(find.text('This dashboard was updated.'), findsOneWidget);

    await tester.tap(find.text('Reload'));
    await tester.pump();
    expect(find.text('This dashboard was updated.'), findsNothing);
  });

  testWidgets('"not available yet" opens by itself once it is back', (
    tester,
  ) async {
    final repo = _Repository([_funding(down: true)]);
    await _pump(
      tester,
      DashboardViewerPage(dashboard: _funding(down: true), repository: repo),
    );
    expect(
      find.text("Sorry, this dashboard isn't available yet"),
      findsOneWidget,
    );

    repo
      ..dashboards = [_funding()]
      ..changed();
    await tester.pump();
    expect(
      find.text("Sorry, this dashboard isn't available yet"),
      findsNothing,
    );
  });
}
