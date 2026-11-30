import 'package:flutter/material.dart';

import '../layout/responsive.dart';
import '../l10n/l10n.dart';
import '../theme/app_colors.dart';
import '../theme/app_dimens.dart';
import '../theme/app_theme.dart';

class AppNavItem {
  const AppNavItem({required this.image, required this.label, this.badge = 0});

  /// Picture name in `assets/images/nav/`: `<image>_active.png` shows on the
  /// active tab, the grey `<image>.png` on the others.
  final String image;
  final String label;

  /// Red count on the icon; hidden when 0.
  final int badge;
}

/// White bottom bar with picture-over-label items; the active item is in
/// colour with a blue label.
class AppBottomNav extends StatelessWidget {
  const AppBottomNav({
    super.key,
    required this.items,
    required this.currentIndex,
    required this.onTap,
  });

  final List<AppNavItem> items;
  final int currentIndex;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(top: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 64,
          child: Row(
            children: [
              for (var i = 0; i < items.length; i++)
                Expanded(
                  child: _NavButton(
                    item: items[i],
                    active: i == currentIndex,
                    onTap: () => onTap(i),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NavButton extends StatelessWidget {
  const _NavButton({
    required this.item,
    required this.active,
    required this.onTap,
  });

  final AppNavItem item;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = active ? AppColors.primary : AppColors.inkMuted;
    return Semantics(
      button: true,
      selected: active,
      label: item.badge > 0
          ? context.l10n.navBadgeNew(item.label, item.badge)
          : null,
      child: InkResponse(
        onTap: onTap,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Badge(
              isLabelVisible: item.badge > 0,
              label: Text(item.badge > 99 ? '99+' : '${item.badge}'),
              backgroundColor: AppColors.danger,
              child: _NavImage(item: item, active: active),
            ),
            const SizedBox(height: 4),
            Text(
              item.label,
              style: AppText.label.copyWith(
                color: color,
                fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Left rail with the same items as [AppBottomNav], for wide screens.
class AppSideNav extends StatelessWidget {
  const AppSideNav({
    super.key,
    required this.items,
    required this.currentIndex,
    required this.onTap,
  });

  final List<AppNavItem> items;
  final int currentIndex;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    // A phone on its side has room for the items only when they tighten up
    final short = isShortScreen(context);
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(right: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        right: false,
        child: SizedBox(
          width: short ? 84 : 96,
          height: double.infinity,
          child: SingleChildScrollView(
            padding: EdgeInsets.only(
              top: short ? AppSpacing.sm : AppSpacing.xl,
              bottom: AppSpacing.sm,
            ),
            child: Column(
              children: [
                for (var i = 0; i < items.length; i++)
                  Padding(
                    padding: EdgeInsets.only(
                      bottom: short ? AppSpacing.xs : AppSpacing.sm,
                    ),
                    child: _RailButton(
                      item: items[i],
                      active: i == currentIndex,
                      short: short,
                      onTap: () => onTap(i),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _RailButton extends StatelessWidget {
  const _RailButton({
    required this.item,
    required this.active,
    required this.short,
    required this.onTap,
  });

  final AppNavItem item;
  final bool active;
  final bool short;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = active ? AppColors.primary : AppColors.inkMuted;
    return Semantics(
      button: true,
      selected: active,
      label: item.badge > 0
          ? context.l10n.navBadgeNew(item.label, item.badge)
          : null,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppRadius.lg),
        child: SizedBox(
          width: 76,
          height: short ? 54 : 68,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                curve: Curves.easeOutCubic,
                width: 56,
                height: 32,
                decoration: BoxDecoration(
                  color: active ? AppColors.primarySoft : Colors.transparent,
                  borderRadius: BorderRadius.circular(AppRadius.pill),
                ),
                child: Center(
                  child: Badge(
                    isLabelVisible: item.badge > 0,
                    label: Text(item.badge > 99 ? '99+' : '${item.badge}'),
                    backgroundColor: AppColors.danger,
                    child: _NavImage(item: item, active: active),
                  ),
                ),
              ),
              const SizedBox(height: 4),
              Text(
                item.label,
                style: AppText.label.copyWith(
                  color: color,
                  fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The tab's picture, swapped between its grey and colour version.
class _NavImage extends StatelessWidget {
  const _NavImage({required this.item, required this.active});

  final AppNavItem item;
  final bool active;

  @override
  Widget build(BuildContext context) {
    final name = active ? '${item.image}_active' : item.image;
    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 200),
      transitionBuilder: (child, animation) => ScaleTransition(
        scale: Tween(begin: 0.8, end: 1.0).animate(
          CurvedAnimation(parent: animation, curve: Curves.easeOutBack),
        ),
        child: FadeTransition(opacity: animation, child: child),
      ),
      child: Image.asset(
        'assets/images/nav/$name.png',
        key: ValueKey(name),
        width: 28,
        height: 28,
        excludeFromSemantics: true,
      ),
    );
  }
}
