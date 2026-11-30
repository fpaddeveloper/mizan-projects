import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/net/external_link.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/widgets/rich_text_view.dart';
import '../domain/campaign_models.dart';

/// A campaign's own page: its banner, then the text the admin wrote.
class CampaignPage extends StatelessWidget {
  const CampaignPage({super.key, required this.campaign});

  final Campaign campaign;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.surface,
      body: SafeArea(
        bottom: false,
        child: LayoutBuilder(
          builder: (context, constraints) {
            final gutter = sideGutter(
              constraints.maxWidth,
              ContentWidth.narrow,
            );
            return CustomScrollView(
              slivers: [
                const SliverToBoxAdapter(
                  child: Padding(
                    padding: EdgeInsets.all(AppSpacing.xs),
                    child: Align(
                      alignment: Alignment.centerLeft,
                      child: BackButton(color: AppColors.ink),
                    ),
                  ),
                ),
                SliverPadding(
                  padding: EdgeInsets.fromLTRB(
                    gutter,
                    0,
                    gutter,
                    AppSpacing.xxl * 2,
                  ),
                  sliver: SliverList.list(
                    children: [
                      Semantics(
                        image: true,
                        label: campaign.altText,
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(AppRadius.lg),
                          child: AspectRatio(
                            aspectRatio: 1080 / 450,
                            child: ColoredBox(
                              color: campaign.background,
                              child: Image.network(
                                campaign.bannerUrl,
                                fit: BoxFit.cover,
                                excludeFromSemantics: true,
                                errorBuilder: (_, _, _) =>
                                    const SizedBox.shrink(),
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: AppSpacing.xl),
                      RichTextView(
                        html: campaign.body ?? '',
                        onLink: (url) => openExternalLink(context, url),
                      ),
                    ],
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
