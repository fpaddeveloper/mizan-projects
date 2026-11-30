import 'package:flutter/material.dart';

import '../../../core/rive/mizan_rive.dart';
import '../../../core/rive/rive_artboard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/l10n/l10n.dart';

/// Shown instead of the report while a dashboard is taken down for its daily
/// check: the Rive clock animation with a short apology.
class DashboardUnavailable extends StatelessWidget {
  const DashboardUnavailable({super.key, this.onRetry});

  /// Asks the server again, in case it was finished meanwhile.
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final onRetry = this.onRetry;
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(
              width: 260,
              child: ExcludeSemantics(
                child: RiveArtboard(
                  asset: RiveAssets.dashboardUnavailable,
                  aspectRatio: 240 / 180,
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.sm),
            Text(
              context.l10n.dashUnavailable,
              style: AppText.subtitle,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: AppSpacing.xs),
            Text(
              context.l10n.dashUnavailableBody,
              style: AppText.caption,
              textAlign: TextAlign.center,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: AppSpacing.md),
              TextButton(
                onPressed: onRetry,
                child: Text(context.l10n.commonTryAgain),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Small amber label on a dashboard card while it is taken down.
class NotReadyChip extends StatelessWidget {
  const NotReadyChip({super.key, this.compact = false});

  /// Shorter text for the small cards on Home.
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.gold.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(AppRadius.sm),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(
            Icons.schedule_rounded,
            size: 12,
            color: AppColors.warning,
          ),
          const SizedBox(width: 3),
          Text(
            compact
                ? context.l10n.dashPreparing
                : context.l10n.dashBeingPrepared,
            style: AppText.label.copyWith(color: AppColors.warning),
          ),
        ],
      ),
    );
  }
}
