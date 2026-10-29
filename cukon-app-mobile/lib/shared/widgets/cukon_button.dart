import 'package:flutter/material.dart';

import '../../core/constants/app_colors.dart';

enum CukonButtonVariant { primary, secondary, ghost, danger }

/// Posisi icon relatif terhadap label. Default [leading] mempertahankan
/// behavior original (icon di kiri teks), sehingga pemakaian CukonButton
/// yang sudah ada di halaman lain TIDAK berubah tampilannya.
enum CukonIconPosition { leading, trailing }

class CukonButton extends StatefulWidget {
  final String label;
  final VoidCallback? onPressed;
  final CukonButtonVariant variant;
  final bool isLoading;
  final IconData? icon;
  final CukonIconPosition iconPosition;
  final Color? customBackgroundColor;
  final Color? customForegroundColor;
  final double? labelFontSize;
  final EdgeInsetsGeometry? padding;

  const CukonButton({
    super.key,
    required this.label,
    this.onPressed,
    this.variant = CukonButtonVariant.primary,
    this.isLoading = false,
    this.icon,
    this.iconPosition = CukonIconPosition.leading,
    this.customBackgroundColor,
    this.customForegroundColor,
    this.labelFontSize,
    this.padding,
  });

  @override
  State<CukonButton> createState() => _CukonButtonState();
}

class _CukonButtonState extends State<CukonButton> {
  bool _isPressed = false;

  Color get _backgroundColor {
    if (widget.customBackgroundColor case final color?) return color;
    switch (widget.variant) {
      case CukonButtonVariant.primary:
        return AppColors.gold500;
      case CukonButtonVariant.secondary:
        return AppColors.white;
      case CukonButtonVariant.ghost:
        return Colors.transparent;
      case CukonButtonVariant.danger:
        return AppColors.statusDanger;
    }
  }

  Color get _foregroundColor {
    if (widget.customForegroundColor case final color?) return color;
    switch (widget.variant) {
      case CukonButtonVariant.primary:
        return AppColors.white;
      case CukonButtonVariant.secondary:
        return AppColors.gold700;
      case CukonButtonVariant.ghost:
        return AppColors.gray900;
      case CukonButtonVariant.danger:
        return AppColors.white;
    }
  }

  BorderSide? get _borderSide {
    switch (widget.variant) {
      case CukonButtonVariant.secondary:
        return const BorderSide(color: AppColors.gold500, width: 1);
      default:
        return null;
    }
  }

  List<Widget> _buildLabelChildren(Color iconColor) {
    final textWidget = Text(
      widget.label,
      style: widget.labelFontSize == null
          ? null
          : TextStyle(fontSize: widget.labelFontSize),
    );
    if (widget.icon == null) return [textWidget];

    final iconWidget = Icon(widget.icon, size: 20, color: iconColor);
    const gap = SizedBox(width: 8);

    return widget.iconPosition == CukonIconPosition.leading
        ? [iconWidget, gap, textWidget]
        : [textWidget, gap, iconWidget];
  }

  @override
  Widget build(BuildContext context) {
    final isGhost = widget.variant == CukonButtonVariant.ghost;

    Widget buttonChild = isGhost
        ? TextButton(
            onPressed: widget.isLoading ? null : widget.onPressed,
            child: widget.isLoading
                ? const SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.gray500,
                    ),
                  )
                : Row(
                    mainAxisSize: MainAxisSize.min,
                    children: _buildLabelChildren(_foregroundColor),
                  ),
          )
        : SizedBox(
            height: 44,
            width: double.infinity,
            child: ElevatedButton(
              onPressed: widget.isLoading ? null : widget.onPressed,
              style: ElevatedButton.styleFrom(
                backgroundColor: _backgroundColor,
                foregroundColor: _foregroundColor,
                padding: widget.padding,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                  side: _borderSide ?? BorderSide.none,
                ),
                elevation: 0,
              ),
              child: widget.isLoading
                  ? const SizedBox(
                      height: 20,
                      width: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: AppColors.white,
                      ),
                    )
                  : Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: _buildLabelChildren(_foregroundColor),
                    ),
            ),
          );

    return Listener(
      onPointerDown: (_) => setState(() => _isPressed = true),
      onPointerUp: (_) => setState(() => _isPressed = false),
      onPointerCancel: (_) => setState(() => _isPressed = false),
      child: AnimatedScale(
        scale: _isPressed ? 0.97 : 1.0,
        duration: const Duration(milliseconds: 150),
        curve: Curves.easeOut,
        child: buttonChild,
      ),
    );
  }
}
