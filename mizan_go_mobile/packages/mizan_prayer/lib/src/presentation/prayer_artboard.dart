import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:rive/rive.dart';

import '../data/fetch.dart';
import '../mizan_prayer_config.dart';
import 'prayer_card_data.dart';
import 'prayer_rive_binding.dart';

/// The "Prayer Card" artboard of `assets/rive/prayer_card.riv`, showing
/// [data]. Fills its width at the card's 390 × 208 ratio.
class PrayerArtboard extends StatefulWidget {
  /// The card artboard showing [data].
  const PrayerArtboard({super.key, required this.data});

  /// What the card shows now; it rebinds whenever this changes.
  final PrayerCardData data;

  @override
  State<PrayerArtboard> createState() => _PrayerArtboardState();
}

class _PrayerArtboardState extends State<PrayerArtboard> {
  static const _path = 'packages/mizan_prayer/assets/rive/prayer_card.riv';
  static Future<File>? _file;

  RiveWidgetController? _controller;
  ViewModelInstance? _viewModel;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (!MizanPrayer.riveEnabled) return;
    try {
      final file = await (_file ??= _loadFile());
      if (!mounted) return;
      final controller = RiveWidgetController(
        file,
        artboardSelector: ArtboardSelector.byName('Prayer Card'),
        stateMachineSelector: StateMachineSelector.byName('PrayerSM'),
      );
      final sample = file
          .viewModelByName('PrayerCard')
          ?.createInstanceByName('Sample');
      final viewModel = controller.dataBind(
        sample == null ? DataBind.auto() : DataBind.byInstance(sample),
      );
      bindPrayerCard(viewModel, widget.data);
      setState(() {
        _controller = controller;
        _viewModel = viewModel;
      });
      _applyActive();
    } catch (error) {
      _file = null;
      debugPrint('Rive "Prayer Card" failed: $error');
      if (mounted) setState(() => _error = error);
    }
  }

  static Future<File> _loadFile() async {
    final file = await File.asset(
      _path,
      riveFactory: Factory.rive,
      assetLoader: _loadAsset,
    );
    if (file == null) throw StateError('Could not decode $_path');
    return file;
  }

  /// Fonts in the Rive file are hosted on Rive's CDN (not embedded), so they
  /// are downloaded here, falling back to [MizanPrayer.fallbackFont].
  static bool _loadAsset(FileAsset asset, Uint8List? bytes) {
    if (bytes != null && bytes.isNotEmpty) return false;
    if (asset is FontAsset) {
      _loadFont(asset);
      return true;
    }
    return asset is ImageAsset;
  }

  static Future<void> _loadFont(FontAsset asset) async {
    if (asset.cdnUuid.isNotEmpty) {
      final base = asset.cdnBaseUrl.endsWith('/')
          ? asset.cdnBaseUrl
          : '${asset.cdnBaseUrl}/';
      final bytes = await fetchBytes(Uri.parse('$base${asset.cdnUuid}'));
      if (bytes != null && await asset.decode(bytes)) return;
    }
    final fallback = MizanPrayer.fallbackFont;
    if (fallback == null) return;
    final data = await rootBundle.load(fallback);
    await asset.decode(data.buffer.asUint8List());
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _applyActive();
  }

  @override
  void didUpdateWidget(PrayerArtboard oldWidget) {
    super.didUpdateWidget(oldWidget);
    final viewModel = _viewModel;
    if (viewModel != null && oldWidget.data != widget.data) {
      bindPrayerCard(viewModel, widget.data);
    }
  }

  /// Stops asking for frames while [TickerMode] is off, such as on a tab
  /// that isn't showing; the last frame stays on screen.
  void _applyActive() {
    final controller = _controller;
    final active = TickerMode.valuesOf(context).enabled;
    if (controller != null && controller.active != active) {
      controller.active = active;
    }
  }

  @override
  void dispose() {
    _viewModel?.dispose();
    _controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = _controller;
    final content = switch ((controller, _error)) {
      // The card is a Rive layout: let it reflow to the width instead of
      // scaling.
      (final RiveWidgetController c, _) => RiveWidget(
        controller: c,
        fit: Fit.layout,
      ),
      (_, final Object _) => Center(
        child: Text(
          MizanPrayer.texts.animationUnavailable,
          style: Theme.of(
            context,
          ).textTheme.bodySmall?.copyWith(color: MizanPrayer.style.faintInk),
        ),
      ),
      _ => const SizedBox.shrink(),
    };
    return AspectRatio(aspectRatio: 390 / 208, child: content);
  }
}
