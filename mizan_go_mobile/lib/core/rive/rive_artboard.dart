import 'dart:async';

import 'package:flutter/material.dart';
import 'package:rive/rive.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import 'mizan_rive.dart';
import '../l10n/l10n.dart';

/// Writes app data into a Rive view model instance.
typedef RiveBinder = void Function(ViewModelInstance viewModel);

/// Shows one exported Rive artboard and keeps its view model in sync with
/// app data.
///
/// [bind] runs once after loading and again whenever [data] changes, so pass
/// the object the binder reads from as [data].
///
/// Animations cost a frame every 16 ms while they run. With [playFor] the
/// artboard plays that long, then holds its last frame and stops asking for
/// frames until [data] changes (a tap, new values). It also stops while
/// [TickerMode] is off, such as on a tab that isn't showing.
class RiveArtboard extends StatefulWidget {
  const RiveArtboard({
    super.key,
    required this.asset,
    this.aspectRatio,
    this.bind,
    this.data,
    this.fit = Fit.contain,
    this.playFor,
  });

  /// Widget tests run without the native Rive library; they turn this off
  /// and get an empty box instead.
  @visibleForTesting
  static bool enabled = true;

  final RiveAsset asset;

  /// Width / height of the artboard. `null` fills the available space.
  final double? aspectRatio;

  /// `null` for a plain animation without a view model.
  final RiveBinder? bind;
  final Object? data;
  final Fit fit;

  /// How long to play after loading or a change of [data]; `null` loops for
  /// as long as it is on screen.
  final Duration? playFor;

  @override
  State<RiveArtboard> createState() => _RiveArtboardState();
}

class _RiveArtboardState extends State<RiveArtboard> {
  RiveWidgetController? _controller;
  ViewModelInstance? _viewModel;
  Object? _error;
  Timer? _sleep;
  bool _awake = true;
  bool _tickerEnabled = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (!RiveArtboard.enabled) return;
    try {
      final file = await MizanRive.file(widget.asset);
      if (!mounted) return;
      final controller = RiveWidgetController(
        file,
        artboardSelector: ArtboardSelector.byName(widget.asset.artboard),
        stateMachineSelector: switch (widget.asset.stateMachine) {
          final String name => StateMachineSelector.byName(name),
          null => StateMachineSelector.byDefault(),
        },
      );
      final asset = widget.asset;
      final bind = widget.bind;
      ViewModelInstance? viewModel;
      if (asset.viewModel case final String name?) {
        final named = switch (asset.instance) {
          final String instance? =>
            file.viewModelByName(name)?.createInstanceByName(instance),
          null => null,
        };
        viewModel = controller.dataBind(
          named == null ? DataBind.auto() : DataBind.byInstance(named),
        );
        bind?.call(viewModel);
      }
      setState(() {
        _controller = controller;
        _viewModel = viewModel;
      });
      _wake();
    } catch (error) {
      debugPrint('Rive "${widget.asset.artboard}" failed: $error');
      if (mounted) setState(() => _error = error);
    }
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _tickerEnabled = TickerMode.valuesOf(context).enabled;
    _applyActive();
  }

  @override
  void didUpdateWidget(RiveArtboard oldWidget) {
    super.didUpdateWidget(oldWidget);
    final viewModel = _viewModel;
    if (viewModel != null && oldWidget.data != widget.data) {
      // Awake first, so the state machine runs what the binder triggers
      _wake();
      widget.bind?.call(viewModel);
    }
  }

  /// Plays again, for [RiveArtboard.playFor] if set.
  void _wake() {
    _awake = true;
    _applyActive();
    _sleep?.cancel();
    final playFor = widget.playFor;
    if (playFor == null) return;
    _sleep = Timer(playFor, () {
      _awake = false;
      _applyActive();
    });
  }

  /// An inactive controller keeps its last frame on screen and lets the
  /// ticker stop.
  void _applyActive() {
    final controller = _controller;
    final active = _awake && _tickerEnabled;
    if (controller != null && controller.active != active) {
      controller.active = active;
    }
  }

  @override
  void dispose() {
    _sleep?.cancel();
    _viewModel?.dispose();
    _controller?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final controller = _controller;
    final content = switch ((controller, _error)) {
      (final RiveWidgetController c, _) => RiveWidget(
        controller: c,
        fit: widget.fit,
      ),
      (_, final Object _) => const _RiveMissing(),
      _ => const SizedBox.shrink(),
    };
    final ratio = widget.aspectRatio;
    return ratio == null
        ? SizedBox.expand(child: content)
        : AspectRatio(aspectRatio: ratio, child: content);
  }
}

class _RiveMissing extends StatelessWidget {
  const _RiveMissing();

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Text(
        context.l10n.animationUnavailable,
        style: AppText.caption.copyWith(color: AppColors.inkFaint),
      ),
    );
  }
}
