import 'package:flutter/material.dart';
import 'package:flutter/widget_previews.dart';

import '../core/theme/app_dimens.dart';
import '../features/campaign/application/campaign_controller.dart';
import '../features/campaign/data/campaign_api.dart';
import '../features/campaign/domain/campaign_models.dart';
import '../features/campaign/presentation/campaign_banner.dart';
import '../features/campaign/presentation/campaign_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Campaign page',
  group: 'Campaign',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget campaignPagePreview() => Fresh(
  () => CampaignPage(campaign: Campaign.fromJson(campaigns.first, baseUrl: '')),
);

@Preview(
  name: 'Banners on Home',
  group: 'Campaign',
  size: Size(393, 300),
  wrapper: phoneFrame,
)
Widget campaignBannersPreview() => Fresh(
  () => Scaffold(
    body: SafeArea(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: AppSpacing.page),
        child: CampaignBanners(controller: fakeCampaigns(), onOpen: (_) {}),
      ),
    ),
  ),
);

/// The campaigns running now, as `GET /api/campaigns` sends them. The images
/// point nowhere, so the banners show their background color; put a real
/// image URL in `banner_url` to see one. [target] is `page` (shows [body]),
/// `link`, or a tab: `race`, `dashboard`.
List<Map<String, Object?>> get campaigns => [
  {
    'id': 1,
    'priority': 9,
    'start_at': _daysFromNow(-7),
    'end_at': _daysFromNow(30),
    'bg_color': '#062550',
    'alt_text': 'Funding Race Q4',
    'banner_url': 'preview:banner-1',
    'cta_label': 'Lihat detail',
    'target': 'page',
    'body':
        '<h2>Funding Race Q4</h2>'
        '<p>Kumpulkan <b>Position</b> tertinggi sampai 31 Desember 2026.</p>'
        '<ul><li>Juara 1: umrah</li><li>Juara 2–3: emas 10 gram</li></ul>'
        '<p>Peringkat diperbarui setiap pagi di menu Race.</p>',
  },
  {
    'id': 2,
    'priority': 5,
    'start_at': _daysFromNow(-7),
    'end_at': _daysFromNow(30),
    'bg_color': '#DDF6F2',
    'alt_text': 'Dashboard CASA Lock',
    'banner_url': 'preview:banner-2',
    'cta_label': 'Buka dashboard',
    'target': 'dashboard',
    'target_id': 1,
  },
];

/// Running from a week ago to a month from now, whenever the preview opens.
String _daysFromNow(int days) =>
    DateTime.now().add(Duration(days: days)).toUtc().toIso8601String();

CampaignController fakeCampaigns() => CampaignController(
  api: CampaignApi(
    PreviewSession(
      server: {
        '/api/campaigns': {'data': campaigns},
      },
    ),
  ),
  userId: 7,
)..load();
