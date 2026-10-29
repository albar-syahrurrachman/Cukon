import 'package:flutter/material.dart';

import '../../core/constants/app_colors.dart';

class CukonTextField extends StatelessWidget {
  final TextEditingController? controller;
  final String? hintText;
  final String? labelText;
  final bool obscureText;
  final String? Function(String?)? validator;
  final TextInputType? keyboardType;
  final Widget? suffixIcon;
  final Widget? prefixIcon;
  final bool enabled;
  final int? maxLines;

  /// Override warna opsional. Semua bernilai null secara default, sehingga
  /// tampilan field di halaman yang SUDAH ADA (register, forgot password, dll)
  /// TIDAK berubah sama sekali. Cuma dipakai kalau screen tertentu (misalnya
  /// login dengan card gelap) menyuplai nilai custom.
  final Color? fillColor;
  final Color? borderColor;
  final Color? focusedBorderColor;
  final Color? hintColor;
  final double? hintFontSize;
  final Color? textColor;
  final double borderRadius;

  const CukonTextField({
    super.key,
    this.controller,
    this.hintText,
    this.labelText,
    this.obscureText = false,
    this.validator,
    this.keyboardType,
    this.suffixIcon,
    this.prefixIcon,
    this.enabled = true,
    this.maxLines = 1,
    this.fillColor,
    this.borderColor,
    this.focusedBorderColor,
    this.hintColor,
    this.hintFontSize,
    this.textColor,
    this.borderRadius = 10,
  });

  @override
  Widget build(BuildContext context) {
    final resolvedFillColor = fillColor ?? AppColors.white;
    final resolvedBorderColor = borderColor ?? AppColors.gray200;
    final resolvedFocusedBorderColor = focusedBorderColor ?? AppColors.gold500;
    final resolvedHintColor = hintColor ?? AppColors.gray400;

    return TextFormField(
      controller: controller,
      obscureText: obscureText,
      validator: validator,
      keyboardType: keyboardType,
      enabled: enabled,
      maxLines: maxLines,
      style: textColor != null ? TextStyle(color: textColor) : null,
      decoration: InputDecoration(
        hintText: hintText,
        labelText: labelText,
        prefixIcon: prefixIcon,
        suffixIcon: suffixIcon,
        filled: true,
        fillColor: resolvedFillColor,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 12,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          borderSide: BorderSide(color: resolvedBorderColor, width: 1),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          borderSide: BorderSide(color: resolvedBorderColor, width: 1),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          borderSide: BorderSide(color: resolvedFocusedBorderColor, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          borderSide: const BorderSide(color: AppColors.statusDanger, width: 1),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          borderSide: const BorderSide(
            color: AppColors.statusDanger,
            width: 1.5,
          ),
        ),
        hintStyle: TextStyle(
          color: resolvedHintColor,
          fontSize: hintFontSize ?? 14,
        ),
        errorStyle: const TextStyle(
          color: AppColors.statusDanger,
          fontSize: 12,
        ),
      ),
    );
  }
}
