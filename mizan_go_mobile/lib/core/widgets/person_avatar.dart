import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Round profile photo. Shows [initials] while the photo loads or when there
/// is none.
class PersonAvatar extends StatelessWidget {
  const PersonAvatar({
    super.key,
    required this.initials,
    this.photoUrl,
    this.size = 40,
    this.background = AppColors.primary,
    this.foreground = AppColors.onDark,
  });

  final String initials;
  final String? photoUrl;
  final double size;
  final Color background;
  final Color foreground;

  @override
  Widget build(BuildContext context) {
    final fallback = Center(
      child: Text(
        initials,
        style: AppText.subtitle.copyWith(
          color: foreground,
          fontSize: size * 0.36,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
    final url = photoUrl;
    return Semantics(
      label: initials,
      image: true,
      child: SizedBox.square(
        dimension: size,
        child: ClipOval(
          child: ColoredBox(
            color: background,
            child: url == null || url.isEmpty
                ? fallback
                : Image.network(
                    url,
                    fit: BoxFit.cover,
                    errorBuilder: (_, _, _) => fallback,
                    loadingBuilder: (_, child, progress) =>
                        progress == null ? child : fallback,
                  ),
          ),
        ),
      ),
    );
  }
}
