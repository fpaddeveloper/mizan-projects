import 'dart:async';

import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../application/campaign_controller.dart';
import '../domain/campaign_models.dart';

/// Campaign banners on Home, 12:5 like the 1080 × 450 artwork. Several can be
/// swiped round and round, and turn by themselves every few seconds unless a
/// finger is on them. Takes no space when there is no campaign for this user.
class CampaignBanners extends StatelessWidget {
  const CampaignBanners({
    super.key,
    required this.controller,
    required this.onOpen,
  });

  final CampaignController controller;
  final ValueChanged<Campaign> onOpen;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: controller,
      builder: (context, _) {
        final banners = controller.banners;
        if (banners != null && banners.isEmpty) return const SizedBox.shrink();
        return Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.page,
            0,
            AppSpacing.page,
            AppSpacing.xl,
          ),
          child: Align(
            alignment: Alignment.topLeft,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 560),
              child: banners == null
                  ? const _Placeholder(color: AppColors.line)
                  : _Carousel(banners: banners, onOpen: onOpen),
            ),
          ),
        );
      },
    );
  }
}

class _Carousel extends StatefulWidget {
  const _Carousel({required this.banners, required this.onOpen});

  final List<Campaign> banners;
  final ValueChanged<Campaign> onOpen;

  @override
  State<_Carousel> createState() => _CarouselState();
}

class _CarouselState extends State<_Carousel> {
  static const _interval = Duration(seconds: 6);

  /// Space between two banners while swiping.
  static const _gap = 12.0;

  // The pages repeat this many times so swiping past the last banner comes
  // back to the first (and the other way); it starts in the middle.
  static const _laps = 200;

  late PageController _pages = PageController(initialPage: _firstPage);
  Timer? _timer;

  /// Which banner shows, 0 to length - 1.
  int _page = 0;

  int get _count => widget.banners.length;
  bool get _loops => _count > 1;
  int get _firstPage => _loops ? _count * (_laps ~/ 2) : 0;

  @override
  void initState() {
    super.initState();
    _startTimer();
  }

  @override
  void didUpdateWidget(_Carousel old) {
    super.didUpdateWidget(old);
    if (_count != old.banners.length) {
      _page = 0;
      final previous = _pages;
      _pages = PageController(initialPage: _firstPage);
      WidgetsBinding.instance.addPostFrameCallback((_) => previous.dispose());
      _startTimer();
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _pages.dispose();
    super.dispose();
  }

  void _startTimer() {
    _timer?.cancel();
    if (!_loops) return;
    _timer = Timer.periodic(_interval, (_) {
      if (!_pages.hasClients) return;
      _pages.nextPage(
        duration: const Duration(milliseconds: 450),
        curve: Curves.easeOutCubic,
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    final banners = widget.banners;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Listener(
          onPointerDown: (_) => _timer?.cancel(),
          onPointerUp: (_) => _startTimer(),
          onPointerCancel: (_) => _startTimer(),
          child: AspectRatio(
            aspectRatio: 12 / 5,
            // The pages are a gap wider than the banner, half of it on each
            // side, so banners sit apart while swiping but the one at rest
            // still fills the space exactly. The page width is a whole pixel:
            // a fractional one (iPad) far into the pages breaks the layout
            // with a rounding error and the whole screen stops taking taps
            child: LayoutBuilder(
              builder: (context, box) => OverflowBox(
                minWidth: (box.maxWidth + _gap).roundToDouble(),
                maxWidth: (box.maxWidth + _gap).roundToDouble(),
                child: PageView.builder(
                  key: ValueKey(_count),
                  controller: _pages,
                  itemCount: _loops ? _count * _laps : _count,
                  onPageChanged: (i) => setState(() => _page = i % _count),
                  itemBuilder: (context, i) {
                    final campaign = banners[i % _count];
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: _gap / 2),
                      child: _BannerImage(
                        campaign: campaign,
                        onTap: () => widget.onOpen(campaign),
                      ),
                    );
                  },
                ),
              ),
            ),
          ),
        ),
        if (banners.length > 1)
          Padding(
            padding: const EdgeInsets.only(top: AppSpacing.sm),
            child: _Dots(count: banners.length, current: _page),
          ),
      ],
    );
  }
}

class _BannerImage extends StatelessWidget {
  const _BannerImage({required this.campaign, required this.onTap});

  final Campaign campaign;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: campaign.altText,
      excludeSemantics: true,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        child: Stack(
          fit: StackFit.expand,
          children: [
            ColoredBox(color: campaign.background),
            Image.network(
              campaign.bannerUrl,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => const SizedBox.shrink(),
              frameBuilder: (_, child, frame, sync) => sync
                  ? child
                  : AnimatedOpacity(
                      opacity: frame == null ? 0 : 1,
                      duration: const Duration(milliseconds: 250),
                      child: child,
                    ),
            ),
            Material(
              type: MaterialType.transparency,
              child: InkWell(onTap: onTap),
            ),
          ],
        ),
      ),
    );
  }
}

class _Placeholder extends StatelessWidget {
  const _Placeholder({required this.color});

  final Color color;

  @override
  Widget build(BuildContext context) {
    return AspectRatio(
      aspectRatio: 12 / 5,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: color,
          borderRadius: BorderRadius.circular(AppRadius.lg),
        ),
      ),
    );
  }
}

class _Dots extends StatelessWidget {
  const _Dots({required this.count, required this.current});

  final int count;
  final int current;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        for (var i = 0; i < count; i++)
          AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            margin: const EdgeInsets.symmetric(horizontal: 3),
            width: i == current ? 18 : 6,
            height: 6,
            decoration: BoxDecoration(
              color: i == current ? AppColors.primary : AppColors.line,
              borderRadius: BorderRadius.circular(AppRadius.pill),
            ),
          ),
      ],
    );
  }
}
