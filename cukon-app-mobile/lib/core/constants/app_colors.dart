import 'package:flutter/material.dart';

class AppColors {
  AppColors._();

  static const Color gold50 = Color(0xFFFBF3E3);
  static const Color gold100 = Color(0xFFF5E4C0);
  static const Color gold200 = Color(0xFFEBCF97);
  static const Color gold300 = Color(0xFFE0BB6E);
  static const Color gold500 = Color(0xFFB8862E);
  static const Color gold600 = Color(0xFFA27427);
  static const Color gold700 = Color(0xFF8C6420);
  static const Color gold900 = Color(0xFF5C4215);

  static const LinearGradient royalGoldGradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [Color(0xFFA67824), gold500, gold100, gray50],
    stops: [0.0, 0.45, 0.75, 1.0],
  );

  static const Color white = Color(0xFFFFFFFF);
  static const Color gray50 = Color(0xFFF7F7F8);
  static const Color gray100 = Color(0xFFEFEFF1);
  static const Color gray200 = Color(0xFFE5E5E7);
  static const Color gray300 = Color(0xFFCFD0D4);
  static const Color gray400 = Color(0xFF9A9CA3);
  static const Color gray500 = Color(0xFF6B6E76);
  static const Color gray600 = Color(0xFF4A4D57);
  static const Color gray700 = Color(0xFF3A3D47);
  static const Color gray800 = Color(0xFF2A2C32);
  static const Color gray900 = Color(0xFF1A1A1D);

  static const Color charcoal950 = Color(0xFF14120F);
  static const Color charcoal900 = Color(0xFF1F1C16);
  static const Color charcoal800 = Color(0xFF2B2620);

  static const Color statusSearching = Color(0xFFE08A2E);
  static const Color statusProgress = Color(0xFF3B7DDB);
  static const Color statusSuccess = Color(0xFF2E9E5B);
  static const Color statusDanger = Color(0xFFD64545);
}
