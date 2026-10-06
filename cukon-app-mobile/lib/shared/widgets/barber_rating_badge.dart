import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/constants/app_colors.dart';

class BarberRatingBadge extends StatelessWidget {
  final double ratingAvg;
  final int ratingCount;
  final bool showCount;
  final double iconSize;
  final double fontSize;

  const BarberRatingBadge({
    super.key,
    required this.ratingAvg,
    required this.ratingCount,
    this.showCount = true,
    this.iconSize = 14,
    this.fontSize = 12,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: AppColors.gold50,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gold300, width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(LucideIcons.star, size: iconSize, color: AppColors.gold500),
          const SizedBox(width: 4),
          Text(
            ratingAvg.toStringAsFixed(1),
            style: TextStyle(
              fontSize: fontSize,
              fontWeight: FontWeight.w700,
              color: AppColors.gold700,
            ),
          ),
          if (showCount) ...[
            const SizedBox(width: 3),
            Text(
              '($ratingCount ulasan)',
              style: TextStyle(
                fontSize: fontSize - 1,
                fontWeight: FontWeight.w500,
                color: AppColors.gray500,
              ),
            ),
          ],
        ],
      ),
    );
  }
}
