import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/app_version_helper.dart';
import 'package:cukon_mobile/core/utils/responsive_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../auth_provider.dart';
import '../../domain/auth_state.dart';
import '../../../customer/presentation/screens/customer_service_screen.dart';
import 'privacy_policy_screen.dart';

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

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (!mounted || ModalRoute.of(context)?.isCurrent != true) return;

      if (next is AuthError) {
        CukonNotification.showError(context, message: next.message);
      } else if (next is AuthSuccess || next is AuthRequiresPasswordChange) {
        Navigator.popUntil(context, (route) => route.isFirst);
      }
    });

    final horizontalPadding = ResponsiveHelper.wp(
      context,
      7.5,
    ).clamp(24.0, 32.0);

    return Scaffold(
      body: Stack(
        fit: StackFit.expand,
        children: [
          Image.asset('assets/images/barbershop.png', fit: BoxFit.cover),
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  const Color(0xB314120F),
                  Colors.transparent,
                  const Color(0xB314120F),
                ],
                stops: const [0, 0.45, 1],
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
                        Container(
                          width: ResponsiveHelper.wp(context, 24),
                          height: ResponsiveHelper.wp(context, 24),
                          decoration: const BoxDecoration(
                            boxShadow: [
                              BoxShadow(
                                color: Color(0x4DB8862E),
                                blurRadius: 24,
                                spreadRadius: 2,
                              ),
                              BoxShadow(
                                color: Color(0x66000000),
                                blurRadius: 12,
                                offset: Offset(0, 4),
                              ),
                            ],
                          ),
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
                            shadows: const [
                              Shadow(
                                color: Colors.black87,
                                blurRadius: 10,
                                offset: Offset(0, 2),
                              ),
                            ],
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
                            shadows: const [
                              Shadow(
                                color: Colors.black87,
                                blurRadius: 10,
                                offset: Offset(0, 2),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 3.5)),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 20,
                            vertical: 24,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.charcoal950.withValues(
                              alpha: 0.88,
                            ),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: AppColors.gold500.withValues(alpha: 0.35),
                              width: 1,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.35),
                                blurRadius: 24,
                                offset: const Offset(0, 10),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Text(
                                'Selamat Datang',
                                style: GoogleFonts.manrope(
                                  color: Colors.white,
                                  fontSize: ResponsiveHelper.sp(context, 23),
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              const SizedBox(height: 5),
                              Text(
                                'Masuk untuk melanjutkan ke akun Anda',
                                style: GoogleFonts.manrope(
                                  color: AppColors.gray300,
                                  fontSize: ResponsiveHelper.sp(context, 12.5),
                                  fontWeight: FontWeight.w400,
                                ),
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 2.2),
                              ),
                              CukonTextField(
                                controller: _identifierController,
                                hintText: 'Email atau Nomor HP',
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
                                  alpha: 0.25,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                textColor: Colors.white,
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return 'Email atau Nomor HP wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 14),
                              CukonTextField(
                                controller: _passwordController,
                                hintText: 'Password',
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
                                  alpha: 0.25,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                textColor: Colors.white,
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
                              const SizedBox(height: 6),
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
                              const SizedBox(height: 16),
                              CukonButton(
                                label: 'Masuk',
                                icon: Icons.arrow_forward,
                                iconPosition: CukonIconPosition.trailing,
                                isLoading: authState is AuthLoading,
                                onPressed: _handleLogin,
                              ),
                              SizedBox(height: 20),
                              Row(
                                children: [
                                  Expanded(
                                    child: Divider(
                                      color: AppColors.gold500.withValues(
                                        alpha: 0.35,
                                      ),
                                    ),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 10,
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Belum punya akun? ',
                                          style: GoogleFonts.manrope(
                                            color: AppColors.gray300,
                                            fontSize: ResponsiveHelper.sp(
                                              context,
                                              12,
                                            ),
                                          ),
                                        ),
                                        GestureDetector(
                                          onTap: () async {
                                            final result =
                                                await Navigator.pushNamed<
                                                  dynamic
                                                >(context, '/register');
                                            if (!context.mounted ||
                                                result == null) {
                                              return;
                                            }
                                            if (result is String &&
                                                result.isNotEmpty) {
                                              _identifierController.text =
                                                  result;
                                            }
                                            CukonNotification.showSuccess(
                                              context,
                                              message:
                                                  'Pendaftaran berhasil! Silakan masuk dengan akun Anda.',
                                            );
                                          },
                                          child: Text(
                                            'Daftar',
                                            style: GoogleFonts.manrope(
                                              color: AppColors.gold300,
                                              fontWeight: FontWeight.bold,
                                              fontSize: ResponsiveHelper.sp(
                                                context,
                                                12,
                                              ),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Expanded(
                                    child: Divider(
                                      color: AppColors.gold500.withValues(
                                        alpha: 0.35,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 14),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  GestureDetector(
                                    onTap: () =>
                                        Navigator.of(context).push<void>(
                                          MaterialPageRoute<void>(
                                            builder: (_) =>
                                                const PrivacyPolicyScreen(),
                                          ),
                                        ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          Icons.verified_user_outlined,
                                          color: AppColors.gold300,
                                          size: ResponsiveHelper.sp(
                                            context,
                                            14,
                                          ),
                                        ),
                                        const SizedBox(width: 5),
                                        Text(
                                          'Privasi',
                                          style: GoogleFonts.manrope(
                                            color: AppColors.gold300,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 10,
                                    ),
                                    child: Text(
                                      '|',
                                      style: GoogleFonts.manrope(
                                        color: AppColors.gold500.withValues(
                                          alpha: 0.4,
                                        ),
                                        fontSize: 11,
                                      ),
                                    ),
                                  ),
                                  FutureBuilder<String>(
                                    future: AppVersionHelper.getVersion(),
                                    builder: (context, snapshot) => Text(
                                      snapshot.hasError
                                          ? 'Versi gagal dimuat'
                                          : 'Versi ${snapshot.data ?? '...'}',
                                      style: GoogleFonts.manrope(
                                        color: AppColors.gray400,
                                        fontSize: 11,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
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
                            color: AppColors.white.withValues(alpha: 0.85),
                            fontSize: ResponsiveHelper.sp(context, 10),
                            fontWeight: FontWeight.w600,
                            letterSpacing: ResponsiveHelper.sp(context, 1.4),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          '© ${DateTime.now().year} Cukon. All Rights Reserved.',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: Colors.white.withValues(alpha: 0.75),
                            fontSize: ResponsiveHelper.sp(context, 10),
                            fontWeight: FontWeight.w400,
                            letterSpacing: 0.8,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            top: MediaQuery.paddingOf(context).top + 8,
            right: 16,
            child: GestureDetector(
              onTap: () {
                Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const CustomerServiceScreen(),
                  ),
                );
              },
              child: Container(
                width: 62,
                height: 62,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.4),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                    BoxShadow(
                      color: AppColors.gold500.withValues(alpha: 0.3),
                      blurRadius: 16,
                      spreadRadius: 1,
                    ),
                  ],
                ),
                child: Image.asset(
                  'assets/images/customer_service_icon.png',
                  fit: BoxFit.contain,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
