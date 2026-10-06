import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import 'package:cukon_mobile/core/utils/responsive_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../auth_provider.dart';
import '../../domain/auth_state.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _handleLogin() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .login(_identifierController.text.trim(), _passwordController.text);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);

    // Tampilkan AlertDialog untuk error login (wrong password, dll)
    ref.listen<AuthState>(authProvider, (previous, next) {
      if (next is AuthError) {
        showDialog(
          context: context,
          barrierDismissible: false,
          builder: (context) => AlertDialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            title: Row(
              children: [
                Icon(
                  Icons.error_outline,
                  color: AppColors.statusDanger,
                  size: 28,
                ),
                const SizedBox(width: 12),
                Text(
                  'Login Gagal',
                  style: GoogleFonts.manrope(fontWeight: FontWeight.w700),
                ),
              ],
            ),
            content: Text(
              next.message,
              style: GoogleFonts.manrope(fontSize: 15),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: Text(
                  'OK',
                  style: GoogleFonts.manrope(
                    color: AppColors.gold700,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        );
      } else if (next is AuthSuccess || next is AuthRequiresPasswordChange) {
        if (context.mounted) {
          Navigator.popUntil(context, (route) => route.isFirst);
        }
      }
    });

    // Padding di-cap 24px pada layar >= 375px (mengikuti pola yang sudah
    // diterapkan di forgot_password_screen.dart & register_screen.dart),
    // supaya di tablet/layar besar padding tidak ikut membesar berlebihan
    // sementara card sudah dibatasi oleh maxContentWidth().
    final horizontalPadding = ResponsiveHelper.wp(
      context,
      6.4,
    ).clamp(0.0, 24.0);

    return Scaffold(
      body: Stack(
        fit: StackFit.expand,
        children: [
          Image.asset('assets/images/splash_background.jpg', fit: BoxFit.cover),
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  AppColors.charcoal950.withValues(alpha: 0.78),
                  AppColors.charcoal950.withValues(alpha: 0.62),
                  AppColors.charcoal950.withValues(alpha: 0.88),
                ],
              ),
            ),
          ),
          SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: EdgeInsets.symmetric(
                  horizontal: horizontalPadding,
                  vertical: ResponsiveHelper.hp(context, 3),
                ),
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        SizedBox(
                          width: ResponsiveHelper.wp(context, 24),
                          height: ResponsiveHelper.wp(context, 24),
                          child: Image.asset(
                            'assets/images/cukon.png',
                            fit: BoxFit.contain,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        Text.rich(
                          TextSpan(
                            children: [
                              const TextSpan(text: 'CUK'),
                              const TextSpan(
                                text: 'ON',
                                style: TextStyle(color: AppColors.gold500),
                              ),
                            ],
                          ),
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.white,
                            fontSize: ResponsiveHelper.sp(context, 30),
                            fontWeight: FontWeight.w800,
                            height: 1,
                            letterSpacing: ResponsiveHelper.sp(context, 1.1),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1)),
                        Text(
                          'Cukur Profesional di Ujung Jari Anda',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.gray300,
                            fontSize: ResponsiveHelper.sp(context, 12),
                            fontWeight: FontWeight.w400,
                            height: 1.35,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 3.5)),
                        Container(
                          padding: EdgeInsets.all(horizontalPadding),
                          decoration: BoxDecoration(
                            color: AppColors.charcoal950.withValues(
                              alpha: 0.82,
                            ),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: AppColors.gold500.withValues(alpha: 0.35),
                              width: 1,
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Text(
                                'Selamat Datang',
                                style: GoogleFonts.manrope(
                                  color: AppColors.white,
                                  fontSize: ResponsiveHelper.sp(context, 23),
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 1.2),
                              ),
                              Container(
                                width: ResponsiveHelper.wp(context, 14),
                                height: ResponsiveHelper.hp(context, 0.45),
                                color: AppColors.gold500,
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 1.5),
                              ),
                              Text(
                                'Masuk untuk melanjutkan ke akun Anda',
                                style: GoogleFonts.manrope(
                                  color: AppColors.gray300,
                                  fontSize: ResponsiveHelper.sp(context, 13),
                                  fontWeight: FontWeight.w400,
                                ),
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 2.5),
                              ),
                              CukonTextField(
                                controller: _identifierController,
                                hintText: 'Masukkan email atau nomor HP',
                                prefixIcon: Icon(
                                  Icons.email_outlined,
                                  size: ResponsiveHelper.sp(context, 20),
                                  color: AppColors.gray300,
                                ),
                                keyboardType: TextInputType.emailAddress,
                                fillColor: AppColors.white.withValues(
                                  alpha: 0.07,
                                ),
                                borderColor: AppColors.gray300.withValues(
                                  alpha: 0.3,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                hintColor: AppColors.gray300,
                                textColor: AppColors.white,
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return 'Email atau Nomor HP wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 2)),
                              CukonTextField(
                                controller: _passwordController,
                                hintText: 'Masukkan kata sandi Anda',
                                prefixIcon: Icon(
                                  Icons.lock_outline,
                                  size: ResponsiveHelper.sp(context, 20),
                                  color: AppColors.gray300,
                                ),
                                obscureText: _obscurePassword,
                                fillColor: AppColors.white.withValues(
                                  alpha: 0.07,
                                ),
                                borderColor: AppColors.gray300.withValues(
                                  alpha: 0.3,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                hintColor: AppColors.gray300,
                                textColor: AppColors.white,
                                suffixIcon: IconButton(
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_off_outlined
                                        : Icons.visibility_outlined,
                                    size: ResponsiveHelper.sp(context, 20),
                                    color: AppColors.gray300,
                                  ),
                                  onPressed: () {
                                    setState(() {
                                      _obscurePassword = !_obscurePassword;
                                    });
                                  },
                                ),
                                validator: (value) {
                                  if (value == null || value.isEmpty) {
                                    return 'Password wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 2.5),
                              ),
                              CukonButton(
                                label: 'Masuk',
                                icon: Icons.arrow_forward,
                                iconPosition: CukonIconPosition.trailing,
                                isLoading: authState is AuthLoading,
                                onPressed: _handleLogin,
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 1.2),
                              ),
                              Align(
                                alignment: Alignment.centerRight,
                                child: TextButton(
                                  onPressed: () => Navigator.pushNamed(
                                    context,
                                    '/forgot-password',
                                  ),
                                  style: TextButton.styleFrom(
                                    padding: EdgeInsets.zero,
                                    minimumSize: Size.zero,
                                    tapTargetSize:
                                        MaterialTapTargetSize.shrinkWrap,
                                  ),
                                  child: Text(
                                    'Lupa password?',
                                    style: GoogleFonts.manrope(
                                      color: AppColors.gold300,
                                      fontWeight: FontWeight.w600,
                                      fontSize: ResponsiveHelper.sp(
                                        context,
                                        12,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Belum punya akun? ',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                color: AppColors.gray300,
                              ),
                            ),
                            GestureDetector(
                              onTap: () {
                                Navigator.pushNamed(context, '/register');
                              },
                              child: Text(
                                'Daftar',
                                style: GoogleFonts.plusJakartaSans(
                                  color: AppColors.gold300,
                                  fontWeight: FontWeight.w600,
                                  fontSize: ResponsiveHelper.sp(context, 13),
                                ),
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2)),
                        Row(
                          children: [
                            Expanded(
                              child: Divider(
                                color: AppColors.gold500.withValues(alpha: 0.7),
                                height: 1,
                                thickness: 1,
                              ),
                            ),
                            Padding(
                              padding: EdgeInsets.symmetric(
                                horizontal: ResponsiveHelper.wp(context, 3),
                              ),
                              child: Icon(
                                Icons.content_cut,
                                color: AppColors.gold500,
                                size: ResponsiveHelper.sp(context, 16),
                              ),
                            ),
                            Expanded(
                              child: Divider(
                                color: AppColors.gold500.withValues(alpha: 0.7),
                                height: 1,
                                thickness: 1,
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                        Text(
                          'CUKUR • RAPI • STYLISH',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.gray300,
                            fontSize: ResponsiveHelper.sp(context, 10),
                            fontWeight: FontWeight.w600,
                            letterSpacing: ResponsiveHelper.sp(context, 1.4),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2)),
                        Text(
                          '© ${DateTime.now().year} CUKON. Hak Cipta Dilindungi.',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.white.withValues(alpha: 0.85),
                            fontSize: ResponsiveHelper.sp(context, 10),
                            fontWeight: FontWeight.w400,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
