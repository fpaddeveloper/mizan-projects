import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

/// Bold section title on the left with an optional muted note on the right,
/// e.g. "Today's Podium" · "Thu, 5 Nov · updated 13:00".
class SectionHeader extends StatelessWidget {
  const SectionHeader({super.key, required this.title, this.trailing});

  final String title;
  final String? trailing;

  @override
  Widget build(BuildContext context) {
    final trailing = this.trailing;
    return Row(
      crossAxisAlignment: CrossAxisAlignment.baseline,
      textBaseline: TextBaseline.alphabetic,
      children: [
        Text(title, style: AppText.title),
        const SizedBox(width: 12),
        if (trailing != null)
          Expanded(
            child: Text(
              trailing,
              style: AppText.caption,
              textAlign: TextAlign.end,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
      ],
    );
  }
}
