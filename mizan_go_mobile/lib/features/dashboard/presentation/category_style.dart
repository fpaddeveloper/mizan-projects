import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';

/// Category colors; the keys and shades match CategoryColor on the server, so
/// the admin page shows the same swatch.
const _colors = {
  'green': Color(0xFF17B26A),
  'teal': Color(0xFF0FA5AB),
  'blue': Color(0xFF2563EB),
  'purple': Color(0xFF6D5BD0),
  'pink': Color(0xFFC2417A),
  'orange': Color(0xFFD97706),
  'yellow': Color(0xFFE9B44C),
  'red': Color(0xFFD92D20),
};

/// Material rounded icons for the server's CategoryIcon keys.
const _icons = {
  'moneybag': Icons.savings_rounded,
  'receipt': Icons.receipt_long_rounded,
  'jar': Icons.inventory_2_rounded,
  'coinhand': Icons.volunteer_activism_rounded,
  'crown': Icons.workspace_premium_rounded,
  'barchart': Icons.bar_chart_rounded,
  'calculator': Icons.calculate_rounded,
  'lock': Icons.lock_rounded,
  'growth': Icons.trending_up_rounded,
  'flow': Icons.swap_horiz_rounded,
  'bank': Icons.account_balance_rounded,
  'wallet': Icons.account_balance_wallet_rounded,
  'coin': Icons.monetization_on_rounded,
  'star': Icons.star_rounded,
};

Color categoryColor(String key) => _colors[key] ?? AppColors.primary;

IconData categoryIcon(String key) => _icons[key] ?? Icons.folder_rounded;

String reportCount(int count) => '$count report${count == 1 ? '' : 's'}';

/// The category's icon on a light tint of its color.
class CategoryIconBox extends StatelessWidget {
  const CategoryIconBox({
    super.key,
    required this.icon,
    required this.color,
    this.size = 44,
  });

  final String icon;
  final String color;
  final double size;

  @override
  Widget build(BuildContext context) {
    final shade = categoryColor(color);
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: shade.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(size * 0.28),
      ),
      child: Icon(categoryIcon(icon), color: shade, size: size * 0.52),
    );
  }
}
