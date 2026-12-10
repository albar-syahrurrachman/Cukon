import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/responsive_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../domain/auth_state.dart';
import '../auth_provider.dart';
import 'privacy_policy_screen.dart';
import 'terms_conditions_screen.dart';

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _obscurePassword = true;
  bool _agreeTerms = false;
  late final TapGestureRecognizer _privacyTapRecognizer;
  late final TapGestureRecognizer _termsTapRecognizer;

  @override
  void initState() {
    super.initState();
    _privacyTapRecognizer = TapGestureRecognizer()
      ..onTap = () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => const PrivacyPolicyScreen()),
      );
    _termsTapRecognizer = TapGestureRecognizer()
      ..onTap = () => Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (_) => const TermsAndConditionsScreen(),
        ),
      );
  }

  @override
  void dispose() {
    _privacyTapRecognizer.dispose();
    _termsTapRecognizer.dispose();
    _nameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _handleRegister() {
    if (!_agreeTerms) {
      CukonNotification.showError(
        context,
        message:
            'Anda harus menyetujui Kebijakan Privasi dan Syarat & Ketentuan.',
      );
      return;
    }

    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .register(
            _nameController.text.trim(),
            _phoneController.text.trim(),
            _emailController.text.trim(),
            _passwordController.text,
          );
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (!mounted || ModalRoute.of(context)?.isCurrent != true) return;

      if (next is AuthError) {
        CukonNotification.showError(context, message: next.message);
      } else if (next is AuthRegistrationSuccess) {
        Navigator.of(context).pop(next.identifier);
      }
    });

    final horizontalPadding = ResponsiveHelper.wp(
      context,
      7.5,
    ).clamp(24.0, 32.0);
    final fieldIconSize = ResponsiveHelper.sp(context, 20);

    return Scaffold(
      backgroundColor: AppColors.charcoal950,
      extendBodyBehindAppBar: true,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(
            Icons.arrow_back_ios_new_rounded,
            color: AppColors.gold500,
          ),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: Stack(
        fit: StackFit.expand,
        children: [
          Image.asset('assets/images/barbershop.png', fit: BoxFit.cover),
          const DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  Color(0xB314120F),
                  Colors.transparent,
                  Color(0xB314120F),
                ],
                stops: [0, 0.45, 1],
              ),
            ),
          ),
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            height: ResponsiveHelper.hp(context, 28),
            child: const DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0x99000000), Colors.transparent],
                ),
              ),
            ),
          ),
          SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: EdgeInsets.fromLTRB(
                  horizontalPadding,
                  kToolbarHeight + ResponsiveHelper.hp(context, 2),
                  horizontalPadding,
                  ResponsiveHelper.hp(context, 3),
                ),
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                          'Daftar Akun',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.white,
                            fontSize: ResponsiveHelper.sp(context, 26),
                            fontWeight: FontWeight.w800,
                            shadows: const [
                              Shadow(
                                color: Colors.black54,
                                blurRadius: 8,
                                offset: Offset(0, 2),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1)),
                        Text(
                          'Lengkapi data untuk bergabung bersama CUKON',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: Colors.white.withValues(alpha: 0.95),
                            fontSize: ResponsiveHelper.sp(context, 13.5),
                            fontWeight: FontWeight.w500,
                            shadows: const [
                              Shadow(
                                color: Colors.black,
                                blurRadius: 10,
                                offset: Offset(0, 1.5),
                              ),
                              Shadow(
                                color: Colors.black87,
                                blurRadius: 18,
                                offset: Offset(0, 2),
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 3)),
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
                              CukonTextField(
                                controller: _nameController,
                                hintText: 'Nama Lengkap',
                                prefixIcon: Icon(
                                  Icons.person_outline_rounded,
                                  size: fieldIconSize,
                                  color: AppColors.gray300,
                                ),
                                fillColor: AppColors.white.withValues(
                                  alpha: 0.07,
                                ),
                                borderColor: AppColors.gray300.withValues(
                                  alpha: 0.25,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                textColor: Colors.white,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return 'Nama wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 12),
                              CukonTextField(
                                controller: _phoneController,
                                hintText: 'Nomor HP',
                                prefixIcon: Icon(
                                  Icons.phone_outlined,
                                  size: fieldIconSize,
                                  color: AppColors.gray300,
                                ),
                                keyboardType: TextInputType.phone,
                                fillColor: AppColors.white.withValues(
                                  alpha: 0.07,
                                ),
                                borderColor: AppColors.gray300.withValues(
                                  alpha: 0.25,
                                ),
                                focusedBorderColor: AppColors.gold500,
                                textColor: Colors.white,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return 'Nomor HP wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 12),
                              CukonTextField(
                                controller: _emailController,
                                hintText: 'Email',
                                prefixIcon: Icon(
                                  Icons.email_outlined,
                                  size: fieldIconSize,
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
                                textColor: Colors.white,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                validator: (value) {
                                  if (value == null || value.trim().isEmpty) {
                                    return 'Email wajib diisi';
                                  }
                                  if (!value.contains('@')) {
                                    return 'Format email tidak valid';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 12),
                              CukonTextField(
                                controller: _passwordController,
                                hintText: 'Password (min. 8 karakter)',
                                prefixIcon: Icon(
                                  Icons.lock_outline_rounded,
                                  size: fieldIconSize,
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
                                textColor: Colors.white,
                                hintColor: AppColors.gray400,
                                hintFontSize: 13.5,
                                suffixIcon: IconButton(
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_off_outlined
                                        : Icons.visibility_outlined,
                                    size: fieldIconSize,
                                    color: AppColors.gray300,
                                  ),
                                  onPressed: () {
                                    setState(() {
                                      _obscurePassword = !_obscurePassword;
                                    });
                                  },
                                ),
                                validator: (value) {
                                  if (value == null || value.length < 8) {
                                    return 'Password minimal 8 karakter';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 18),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 8,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.white.withValues(
                                    alpha: 0.06,
                                  ),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: _agreeTerms
                                        ? AppColors.gold500.withValues(
                                            alpha: 0.7,
                                          )
                                        : AppColors.gray300.withValues(
                                            alpha: 0.25,
                                          ),
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.center,
                                  children: [
                                    Checkbox(
                                      value: _agreeTerms,
                                      activeColor: AppColors.gold500,
                                      checkColor: AppColors.charcoal950,
                                      side: const BorderSide(
                                        color: AppColors.gold500,
                                      ),
                                      onChanged: (value) => setState(
                                        () => _agreeTerms = value ?? false,
                                      ),
                                    ),
                                    Expanded(
                                      child: Text.rich(
                                        TextSpan(
                                          style: GoogleFonts.manrope(
                                            color: AppColors.gray300,
                                            fontSize: ResponsiveHelper.sp(
                                              context,
                                              11.5,
                                            ),
                                            height: 1.45,
                                          ),
                                          children: [
                                            const TextSpan(
                                              text: 'Saya setuju dengan ',
                                            ),
                                            TextSpan(
                                              text: 'Kebijakan Privasi',
                                              style: GoogleFonts.manrope(
                                                color: AppColors.gold300,
                                                fontWeight: FontWeight.w700,
                                                decoration:
                                                    TextDecoration.underline,
                                                decorationColor:
                                                    AppColors.gold300,
                                              ),
                                              recognizer: _privacyTapRecognizer,
                                            ),
                                            const TextSpan(text: ' dan '),
                                            TextSpan(
                                              text: 'Syarat & Ketentuan',
                                              style: GoogleFonts.manrope(
                                                color: AppColors.gold300,
                                                fontWeight: FontWeight.w700,
                                                decoration:
                                                    TextDecoration.underline,
                                                decorationColor:
                                                    AppColors.gold300,
                                              ),
                                              recognizer: _termsTapRecognizer,
                                            ),
                                            const TextSpan(
                                              text: ' yang berlaku di Cukon.',
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 18),
                              CukonButton(
                                label: 'Daftar Sekarang',
                                isLoading: authState is AuthLoading,
                                onPressed: _handleRegister,
                              ),
                              Padding(
                                padding: const EdgeInsets.only(
                                  top: 18,
                                  bottom: 6,
                                ),
                                child: Row(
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
                                            'Sudah punya akun? ',
                                            style: GoogleFonts.manrope(
                                              color: AppColors.gray300,
                                              fontSize: ResponsiveHelper.sp(
                                                context,
                                                11.5,
                                              ),
                                            ),
                                          ),
                                          GestureDetector(
                                            onTap: () {
                                              final navigator = Navigator.of(
                                                context,
                                              );
                                              if (navigator.canPop()) {
                                                navigator.pop();
                                              } else {
                                                navigator.pushNamed('/login');
                                              }
                                            },
                                            child: Text(
                                              'Masuk sekarang',
                                              style: GoogleFonts.manrope(
                                                color: AppColors.gold300,
                                                fontSize: ResponsiveHelper.sp(
                                                  context,
                                                  11.5,
                                                ),
                                                fontWeight: FontWeight.w700,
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
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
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
        ],
      ),
    );
  }
}
