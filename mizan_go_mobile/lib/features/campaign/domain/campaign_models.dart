import 'package:flutter/painting.dart';

import '../../../core/push/push_service.dart';
import '../../../core/theme/app_colors.dart';

/// A campaign poster from the admin: it pops up once when the app opens and
/// stays as a banner on Home until it ends.
///
/// The server only sends the campaigns meant for the signed-in user, picked
/// the same way as notifications (everyone, or by division, area, branch,
/// job title, role or by name).
class Campaign {
  const Campaign({
    required this.id,
    required this.version,
    required this.priority,
    required this.startAt,
    required this.endAt,
    required this.background,
    required this.altText,
    required this.popupUrl,
    required this.bannerUrl,
    required this.ctaLabel,
    required this.target,
    this.body,
    this.linkUrl,
  });

  /// From the `/api/campaigns` JSON. Image paths starting with `/` are on
  /// [baseUrl].
  factory Campaign.fromJson(
    Map<String, Object?> json, {
    required String baseUrl,
  }) {
    String? url(Object? value) {
      final s = (value as String?)?.trim();
      if (s == null || s.isEmpty) return null;
      return s.startsWith('/') ? '$baseUrl$s' : s;
    }

    return Campaign(
      id: json['id']! as int,
      version: json['version'] as int? ?? 1,
      priority: json['priority'] as int? ?? 0,
      startAt: DateTime.parse(json['start_at']! as String).toLocal(),
      endAt: DateTime.parse(json['end_at']! as String).toLocal(),
      background: parseHexColor(json['bg_color']) ?? AppColors.navyBackground,
      altText: json['alt_text'] as String? ?? '',
      popupUrl: url(json['popup_url']),
      bannerUrl: url(json['banner_url'])!,
      ctaLabel: json['cta_label'] as String? ?? 'Open',
      target: PushTarget.fromData({
        'target': json['target'],
        'target_id': json['target_id'],
      }),
      body: json['target'] == 'page' ? json['body'] as String? : null,
      linkUrl: json['target'] == 'link' ? _webUrl(json['link_url']) : null,
    );
  }

  final int id;

  /// Goes up when the admin replaces the poster and wants it to pop up again
  /// for people who already saw it.
  final int version;

  /// Higher first, for the popup and the banner order.
  final int priority;
  final DateTime startAt;
  final DateTime endAt;

  /// Main color of the poster, shown while the image loads.
  final Color background;

  /// One sentence for screen readers.
  final String altText;

  /// 1080 × 1350 poster; `null` when the campaign is a banner only.
  final String? popupUrl;

  /// 1080 × 450 banner.
  final String bannerUrl;
  final String ctaLabel;

  /// Where the popup button and the banner lead, as in a notification.
  /// Not used when [body] or [linkUrl] is set.
  final PushTarget target;

  /// A page of text (HTML from the admin's editor) the campaign opens.
  final String? body;

  /// A website the campaign opens outside the app, after the person
  /// confirms.
  final Uri? linkUrl;

  bool isLiveAt(DateTime now) => !now.isBefore(startAt) && now.isBefore(endAt);
}

/// `#rrggbb` → [Color]; `null` for anything else.
Color? parseHexColor(Object? value) {
  final hex = (value as String?)?.replaceFirst('#', '');
  if (hex == null || hex.length != 6) return null;
  final rgb = int.tryParse(hex, radix: 16);
  return rgb == null ? null : Color(0xFF000000 | rgb);
}

/// Only http(s) addresses; anything else is ignored.
Uri? _webUrl(Object? value) {
  final uri = Uri.tryParse((value as String?)?.trim() ?? '');
  if (uri == null || !uri.hasAuthority) return null;
  return uri.scheme == 'http' || uri.scheme == 'https' ? uri : null;
}
