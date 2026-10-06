import 'package:flutter/material.dart';

import '../../core/constants/app_colors.dart';

class ServiceCard extends StatefulWidget {
  final String title;
  final String subtitle;
  final String priceText;
  final bool isSelected;
  final VoidCallback onTap;
  final Widget? trailing;

  const ServiceCard({
    super.key,
    required this.title,
    required this.subtitle,
    required this.priceText,
    required this.isSelected,
    required this.onTap,
    this.trailing,
  });

  @override
  State<ServiceCard> createState() => _ServiceCardState();
}

class _ServiceCardState extends State<ServiceCard> {
  bool _isHovered = false;
  bool _isPressed = false;

  @override
  Widget build(BuildContext context) {
    return MouseRegion(
      onEnter: (_) => setState(() => _isHovered = true),
      onExit: (_) => setState(() => _isHovered = false),
      child: GestureDetector(
        onTapDown: (_) => setState(() => _isPressed = true),
        onTapUp: (_) => setState(() => _isPressed = false),
        onTapCancel: () => setState(() => _isPressed = false),
        onTap: widget.onTap,
        child: AnimatedScale(
          scale: _isPressed ? 0.97 : (_isHovered ? 1.02 : 1.0),
          duration: const Duration(milliseconds: 150),
          curve: Curves.easeOut,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            curve: Curves.easeInOut,
            decoration: BoxDecoration(
              color: widget.isSelected
                  ? AppColors.gold50
                  : (_isHovered ? AppColors.gray50 : AppColors.white),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: widget.isSelected
                    ? AppColors.gold500
                    : (_isHovered ? AppColors.gold300 : AppColors.gray200),
                width: widget.isSelected ? 1.5 : 1,
              ),
              boxShadow: (_isHovered || _isPressed || widget.isSelected)
                  ? [
                      BoxShadow(
                        color: widget.isSelected
                            ? AppColors.gold500.withValues(alpha: 0.15)
                            : Colors.black.withValues(alpha: 0.05),
                        blurRadius: _isPressed ? 4 : 10,
                        offset: Offset(0, _isPressed ? 1 : 4),
                      ),
                    ]
                  : null,
            ),
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        widget.title,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: AppColors.gray900,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        widget.subtitle,
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: AppColors.gray500,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  widget.priceText,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(width: 12),
                if (widget.trailing != null) widget.trailing!,
                Icon(
                  widget.isSelected
                      ? Icons.check_circle
                      : Icons.circle_outlined,
                  size: 22,
                  color: widget.isSelected
                      ? AppColors.gold500
                      : AppColors.gray400,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
