import 'package:flutter/material.dart';

import '../../core/config/app_config.dart';
import '../../core/l10n/l10n.dart';
import '../../core/layout/responsive.dart';
import '../../core/net/external_link.dart';
import '../../core/net/fetch_json.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/rich_text_view.dart';

/// The privacy policy the admins publish, in both languages.
class PrivacyPolicy {
  const PrivacyPolicy({required this.en, required this.id, this.updatedAt});

  factory PrivacyPolicy.fromJson(Map<String, Object?> json) => PrivacyPolicy(
    en: json['en'] as String? ?? '',
    id: json['id'] as String? ?? '',
    updatedAt: DateTime.tryParse(json['updated_at'] as String? ?? '')
        ?.toLocal(),
  );

  final String en;
  final String id;

  /// When it was last published; `null` while it is still the draft.
  final DateTime? updatedAt;

  /// The text in [languageCode], or the other language when that one is empty.
  String inLanguage(String languageCode) {
    final mine = languageCode == 'id' ? id : en;
    return mine.isNotEmpty ? mine : (languageCode == 'id' ? en : id);
  }
}

/// `GET /api/privacy`, which needs no sign-in: the login screen links here.
typedef PrivacyPolicyLoader = Future<PrivacyPolicy> Function();

Future<PrivacyPolicy> fetchPrivacyPolicy() async {
  final json = await fetchJson(
    Uri.parse('${AppConfig.apiBaseUrl}/api/privacy'),
  );
  return PrivacyPolicy.fromJson(json! as Map<String, Object?>);
}

Future<void> openPrivacyPolicy(
  BuildContext context, {
  PrivacyPolicyLoader load = fetchPrivacyPolicy,
}) => Navigator.of(
  context,
).push(MaterialPageRoute<void>(builder: (_) => PrivacyPolicyPage(load: load)));

/// The privacy policy, full screen, in the app's language. Narrow and
/// centred on tablets so lines stay easy to read.
class PrivacyPolicyPage extends StatefulWidget {
  const PrivacyPolicyPage({super.key, this.load = fetchPrivacyPolicy});

  final PrivacyPolicyLoader load;

  @override
  State<PrivacyPolicyPage> createState() => _PrivacyPolicyPageState();
}

class _PrivacyPolicyPageState extends State<PrivacyPolicyPage> {
  late Future<PrivacyPolicy> _policy = widget.load();

  void _retry() {
    setState(() {
      _policy = widget.load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = context.l10n;
    return Scaffold(
      backgroundColor: AppColors.surface,
      appBar: AppBar(
        title: Text(t.privacyTitle),
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.ink,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0.5,
      ),
      body: FutureBuilder<PrivacyPolicy>(
        future: _policy,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(AppSpacing.xxl),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.cloud_off_rounded,
                      size: 40,
                      color: AppColors.inkFaint,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    Text(
                      t.privacyNotLoaded,
                      style: AppText.body,
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    FilledButton(
                      onPressed: _retry,
                      child: Text(t.commonTryAgain),
                    ),
                  ],
                ),
              ),
            );
          }
          final policy = snapshot.data;
          if (policy == null) {
            return const Center(child: CircularProgressIndicator());
          }
          return Builder(
            builder: (context) {
              final updated = policy.updatedAt;
              return LayoutBuilder(
                builder: (context, constraints) {
                  final gutter = sideGutter(
                    constraints.maxWidth,
                    ContentWidth.narrow,
                  );
                  return ListView(
                    padding: EdgeInsets.fromLTRB(
                      gutter,
                      AppSpacing.md,
                      gutter,
                      AppSpacing.xxl + MediaQuery.paddingOf(context).bottom,
                    ),
                    children: [
                      if (updated != null) ...[
                        Text(
                          t.privacyUpdated(formatDayDate(updated)),
                          style: AppText.label,
                        ),
                        const SizedBox(height: AppSpacing.md),
                      ],
                      RichTextView(
                        html: policy.inLanguage(
                          Localizations.localeOf(context).languageCode,
                        ),
                        onLink: (url) => openExternalLink(context, url),
                      ),
                    ],
                  );
                },
              );
            },
          );
        },
      ),
    );
  }
}
