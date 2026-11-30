import 'package:flutter/services.dart';
import 'package:rive/rive.dart';

import '../net/fetch_bytes.dart';

/// One artboard exported from the Rive editor (file "MIZAN") into
/// `assets/rive/`. Keep the names in sync with the editor.
class RiveAsset {
  const RiveAsset(
    this.path,
    this.artboard, {
    this.viewModel,
    this.instance,
    this.stateMachine,
  });

  final String path;
  final String artboard;

  /// View model the app writes into, and the instance to start from. The
  /// instance must have its own nested instances (one per podium slot or chart
  /// line), otherwise the slots share the same data. `null` = a plain
  /// animation without data.
  final String? viewModel;
  final String? instance;

  /// State machine to run; `null` uses the artboard's default one.
  final String? stateMachine;
}

abstract final class RiveAssets {
  static const racePodium = RiveAsset(
    'assets/rive/podium_race.riv',
    'Race Podium',
    viewModel: 'Leaderboard',
    instance: 'Sample',
  );
  static const seasonTrend = RiveAsset(
    'assets/rive/season_trend.riv',
    'Season Trend',
    viewModel: 'RaceChart',
    instance: 'Contoh 2026',
  );
  static const introTop3 = RiveAsset(
    'assets/rive/intro_race_podium.riv',
    'Intro Top 3',
    viewModel: 'Leaderboard',
    instance: 'Sample',
  );
  static const introDashboard = RiveAsset(
    'assets/rive/intro_dashboard.riv',
    'Intro Dashboard',
    viewModel: 'DashboardIntro',
    instance: 'Sample',
  );
  // The editor exports only the active artboard, so each one has its own file.
  static const dashboardLoading = RiveAsset(
    'assets/rive/dashboard_loading.riv',
    'Dashboard Loading',
  );
  static const dashboardEmpty = RiveAsset(
    'assets/rive/dashboard_empty.riv',
    'Dashboard Empty',
  );
  // A dashboard taken down for its daily check: greyed card and a ticking clock
  static const dashboardUnavailable = RiveAsset(
    'assets/rive/dashboard_unavailable.riv',
    'Dashboard Unavailable',
  );
  // One file holds both artboards of the Dashboard tab's category path
  static const categoryTile = RiveAsset(
    'assets/rive/dashboard_categories.riv',
    'Category Tile',
    viewModel: 'CategoryTile',
  );
  static const categoryMascot = RiveAsset(
    'assets/rive/dashboard_categories.riv',
    'Mascot Muslimah',
  );
}

/// Loads each `.riv` once and shares it with every Rive widget.
///
/// Fonts in the Rive file are hosted on Rive's CDN (not embedded), so they are
/// downloaded here. If the download fails, the bundled Inter is used instead.
abstract final class MizanRive {
  static final factory = Factory.rive;
  static final _files = <String, Future<File>>{};

  static Future<File> file(RiveAsset asset) =>
      _files[asset.path] ??= _load(asset.path);

  static Future<File> _load(String path) async {
    try {
      final file = await File.asset(
        path,
        riveFactory: factory,
        assetLoader: _loadAsset,
      );
      if (file == null) throw StateError('Could not decode $path');
      return file;
    } catch (_) {
      _files.remove(path);
      rethrow;
    }
  }

  static bool _loadAsset(FileAsset asset, Uint8List? bytes) {
    if (bytes != null && bytes.isNotEmpty) return false;
    switch (asset) {
      case FontAsset():
        _loadFont(asset);
        return true;
      case ImageAsset():
        // Only the transparent photo placeholder is referenced; real photos
        // are set through data binding.
        return true;
      default:
        return false;
    }
  }

  static Future<void> _loadFont(FontAsset asset) async {
    final cdnBytes = await _fromCdn(asset);
    if (cdnBytes != null && await asset.decode(cdnBytes)) return;
    final fallback = await rootBundle.load(
      'assets/fonts/inter/Inter-Medium.ttf',
    );
    await asset.decode(fallback.buffer.asUint8List());
  }

  static Future<Uint8List?> _fromCdn(FileAsset asset) {
    if (asset.cdnUuid.isEmpty) return Future.value(null);
    final base = asset.cdnBaseUrl.endsWith('/')
        ? asset.cdnBaseUrl
        : '${asset.cdnBaseUrl}/';
    return fetchBytes(Uri.parse('$base${asset.cdnUuid}'));
  }

  /// Downloads [url] and turns it into an image a Rive view model can use.
  static Future<RenderImage?> networkImage(String? url) async {
    if (url == null || url.isEmpty) return null;
    final bytes = await fetchBytes(Uri.parse(url));
    if (bytes == null) return null;
    return factory.decodeImage(bytes);
  }
}
