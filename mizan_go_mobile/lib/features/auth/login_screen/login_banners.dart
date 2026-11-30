import 'dart:async';

import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import 'login_look.dart';

/// The banners above the form: the admin's 1080 × 450 images, or the
/// built-in ones when there are none. Several turn every few seconds, with
/// dots below.
class LoginBanners extends StatefulWidget {
  const LoginBanners({super.key, required this.banners});

  final List<LoginBanner> banners;

  static const aspectRatio = 1080 / 450;

  /// Space under the banner for the dots.
  static const dotsHeight = 22.0;

  @override
  State<LoginBanners> createState() => _LoginBannersState();
}

class _LoginBannersState extends State<LoginBanners> {
  static const _radius = 20.0;

  /// Space between two banners while sliding.
  static const _gap = 12.0;

  /// Room under the banner for its shadow.
  static const _shadowRoom = 36.0;

  Widget _card(Widget child) => Padding(
    padding: const EdgeInsets.fromLTRB(_gap / 2, 0, _gap / 2, _shadowRoom),
    child: DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(_radius),
        boxShadow: [
          BoxShadow(
            color: AppColors.navy.withValues(alpha: 0.25),
            offset: const Offset(0, 14),
            blurRadius: 28,
            spreadRadius: -8,
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(_radius),
        child: child,
      ),
    ),
  );

  final _pages = PageController();
  Timer? _timer;
  int _index = 0;

  @override
  void initState() {
    super.initState();
    _restart();
  }

  @override
  void didUpdateWidget(LoginBanners old) {
    super.didUpdateWidget(old);
    if (old.banners.length != widget.banners.length) {
      _index = 0;
      if (_pages.hasClients) _pages.jumpToPage(0);
      _restart();
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _pages.dispose();
    super.dispose();
  }

  void _restart() {
    _timer?.cancel();
    if (widget.banners.length < 2) return;
    _timer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!_pages.hasClients) return;
      final next = (_index + 1) % widget.banners.length;
      _pages.animateToPage(
        next,
        duration: const Duration(milliseconds: 450),
        curve: Curves.easeOutCubic,
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    final banners = widget.banners;
    return Column(
      children: [
        AspectRatio(
          aspectRatio: LoginBanners.aspectRatio,
          // The pages are a gap wider than the banner, half of it on each
          // side, so banners sit apart while sliding but the one at rest
          // fills the space exactly. They also reach a little below it, so
          // each banner's shadow slides with it instead of being cut off.
          child: LayoutBuilder(
            builder: (context, box) => OverflowBox(
              alignment: Alignment.topCenter,
              minWidth: box.maxWidth + _gap,
              maxWidth: box.maxWidth + _gap,
              minHeight: box.maxHeight + _shadowRoom,
              maxHeight: box.maxHeight + _shadowRoom,
              child: banners.isEmpty
                  ? _card(const ColoredBox(color: AppColors.navy))
                  : PageView.builder(
                      controller: _pages,
                      itemCount: banners.length,
                      onPageChanged: (index) {
                        setState(() => _index = index);
                        _restart();
                      },
                      itemBuilder: (context, index) =>
                          _card(_BannerImage(banner: banners[index])),
                    ),
            ),
          ),
        ),
        SizedBox(
          height: LoginBanners.dotsHeight,
          child: banners.length < 2
              ? null
              : Align(
                  alignment: Alignment.bottomCenter,
                  child: _Dots(count: banners.length, index: _index),
                ),
        ),
      ],
    );
  }
}

class _BannerImage extends StatelessWidget {
  const _BannerImage({required this.banner});

  final LoginBanner banner;

  @override
  Widget build(BuildContext context) {
    const placeholder = ColoredBox(color: AppColors.navy);
    final image = banner.isAsset
        ? Image.asset(banner.image, fit: BoxFit.cover)
        : Image.network(
            banner.image,
            fit: BoxFit.cover,
            frameBuilder: (context, child, frame, sync) =>
                frame == null && !sync ? placeholder : child,
            errorBuilder: (context, error, stack) => placeholder,
          );
    return Semantics(label: banner.altText, image: true, child: image);
  }
}

class _Dots extends StatelessWidget {
  const _Dots({required this.count, required this.index});

  final int count;
  final int index;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (var i = 0; i < count; i++)
          AnimatedContainer(
            duration: const Duration(milliseconds: 250),
            margin: const EdgeInsets.symmetric(horizontal: 3),
            width: i == index ? 20 : 6,
            height: 6,
            decoration: BoxDecoration(
              color: AppColors.navy.withValues(alpha: i == index ? 1 : 0.2),
              borderRadius: BorderRadius.circular(3),
            ),
          ),
      ],
    );
  }
}
