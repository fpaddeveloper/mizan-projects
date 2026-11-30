import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../domain/campaign_models.dart';
import '../../../core/l10n/l10n.dart';

/// Downloads [campaign]'s poster so the popup opens complete. `false` when
/// it fails or takes longer than [timeout]; the popup is then skipped until
/// the app opens again, rather than shown half loaded.
Future<bool> loadCampaignPoster(
  BuildContext context,
  Campaign campaign, {
  Duration timeout = const Duration(seconds: 3),
}) async {
  final url = campaign.popupUrl;
  if (url == null) return false;
  var failed = false;
  try {
    await precacheImage(
      NetworkImage(url),
      context,
      onError: (_, _) => failed = true,
    ).timeout(timeout);
  } on TimeoutException {
    return false;
  }
  return !failed;
}

/// Shows [campaign]'s 4:5 poster over the app with its button and a close
/// button below. Resolves to `true` when the user tapped the poster or the
/// button, `false` when it was closed.
Future<bool> showCampaignPopup(BuildContext context, Campaign campaign) async {
  final opened = await showGeneralDialog<bool>(
    context: context,
    barrierDismissible: true,
    barrierLabel: context.l10n.chatClose,
    barrierColor: AppColors.navyBackground.withValues(alpha: 0.72),
    transitionDuration: const Duration(milliseconds: 250),
    pageBuilder: (context, _, _) => _CampaignPopup(campaign: campaign),
    transitionBuilder: (context, animation, _, child) {
      final curved = CurvedAnimation(
        parent: animation,
        curve: Curves.easeOutCubic,
      );
      return FadeTransition(
        opacity: curved,
        child: ScaleTransition(
          scale: Tween(begin: 0.92, end: 1.0).animate(curved),
          child: child,
        ),
      );
    },
  );
  return opened ?? false;
}

class _CampaignPopup extends StatelessWidget {
  const _CampaignPopup({required this.campaign});

  final Campaign campaign;

  // Button row and close button under the poster
  static const _footer = 78.0;
  static const _close = 44.0 + 18.0;

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.sizeOf(context);
    final padding = MediaQuery.paddingOf(context);
    final roomHigh =
        size.height - padding.vertical - AppSpacing.xxl * 2 - _footer - _close;
    final width = math.min(
      math.min(size.width - 64, 360.0),
      math.max(roomHigh, 0) * 4 / 5,
    );

    return SafeArea(
      child: Center(
        child: SizedBox(
          width: width,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Material(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(AppRadius.xl),
                clipBehavior: Clip.antiAlias,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Semantics(
                      button: true,
                      label: campaign.altText,
                      excludeSemantics: true,
                      child: InkWell(
                        onTap: () => Navigator.of(context).pop(true),
                        child: AspectRatio(
                          aspectRatio: 4 / 5,
                          child: Ink(
                            color: campaign.background,
                            child: Image.network(
                              campaign.popupUrl!,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) =>
                                  const SizedBox.shrink(),
                            ),
                          ),
                        ),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(
                        AppSpacing.lg,
                        AppSpacing.md + 2,
                        AppSpacing.lg,
                        AppSpacing.lg,
                      ),
                      child: FilledButton(
                        onPressed: () => Navigator.of(context).pop(true),
                        style: FilledButton.styleFrom(
                          minimumSize: const Size.fromHeight(48),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(AppRadius.md),
                          ),
                          textStyle: AppText.subtitle.copyWith(fontSize: 15),
                        ),
                        child: Text(campaign.ctaLabel),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              Semantics(
                button: true,
                label: context.l10n.chatClose,
                excludeSemantics: true,
                child: Material(
                  type: MaterialType.transparency,
                  shape: const CircleBorder(
                    side: BorderSide(color: AppColors.onDarkMuted, width: 1.5),
                  ),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: () => Navigator.of(context).pop(false),
                    child: const SizedBox.square(
                      dimension: 44,
                      child: Icon(
                        Icons.close_rounded,
                        color: AppColors.onDark,
                        size: 22,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
