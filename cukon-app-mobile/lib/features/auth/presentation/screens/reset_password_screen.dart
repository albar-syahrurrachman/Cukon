import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/responsive_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../auth_provider.dart';
import '../../domain/auth_state.dart';

class ResetPasswordScreen extends ConsumerStatefulWidget {
  final String email;

  const ResetPasswordScreen({super.key, required this.email});

  @override
  ConsumerState<ResetPasswordScreen> createState() =>
      _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends ConsumerState<ResetPasswordScreen> {
  final _otpController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;

  @override
  void dispose() {
    _otpController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _handleResetPassword() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .resetPassword(
            widget.email,
            _otpController.text.trim(),
            _passwordController.text,
            _confirmPasswordController.text,
          );
    }
  }

  String _maskedEmail(String email) {
    if (email.isEmpty) return '';

    final parts = email.split('@');
    if (parts.length != 2) return email;

    final localPart = parts[0];
    final domainPart = parts[1];

    if (localPart.length <= 3) {
      return '$localPart@$domainPart';
    }

    return '${localPart.substring(0, 3)}***@$domainPart';
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final horizontalPadding = ResponsiveHelper.wp(
      context,
      6.4,
    ).clamp(0.0, 24.0);

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (next is AuthError) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.message),
            backgroundColor: AppColors.statusDanger,
          ),
        );
      } else if (next is AuthIdle) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Password berhasil direset. Silakan login dengan password baru.',
            ),
          ),
        );
        Navigator.popUntil(context, (route) => route.isFirst);
      }
    });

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
            child: Column(
              children: [
                Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 3),
                    vertical: ResponsiveHelper.hp(context, 0.5),
                  ),
                  child: Row(
                    children: [
                      IconButton(
                        icon: Icon(
                          Icons.arrow_back,
                          color: AppColors.white,
                          size: ResponsiveHelper.sp(context, 22),
                        ),
                        onPressed: () => Navigator.pop(context),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Center(
                    child: SingleChildScrollView(
                      padding: EdgeInsets.symmetric(
                        horizontal: horizontalPadding,
                        vertical: ResponsiveHelper.hp(context, 2),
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
                              _buildBrand(context),
                              SizedBox(height: ResponsiveHelper.hp(context, 3)),
                              Container(
                                padding: EdgeInsets.all(horizontalPadding),
                                decoration: BoxDecoration(
                                  color: AppColors.charcoal950.withValues(
                                    alpha: 0.82,
                                  ),
                                  borderRadius: BorderRadius.circular(
                                    ResponsiveHelper.wp(context, 5.3),
                                  ),
                                  border: Border.all(
                                    color: AppColors.gold500.withValues(
                                      alpha: 0.35,
                                    ),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.stretch,
                                  children: [
                                    Text(
                                      'Verifikasi & Reset Password',
                                      style: GoogleFonts.manrope(
                                        color: AppColors.white,
                                        fontSize: ResponsiveHelper.sp(
                                          context,
                                          22,
                                        ),
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 1),
                                    ),
                                    Text(
                                      'Masukkan kode OTP yang dikirim ke ${_maskedEmail(widget.email)}',
                                      style: GoogleFonts.manrope(
                                        color: AppColors.gray300,
                                        fontSize: ResponsiveHelper.sp(
                                          context,
                                          13,
                                        ),
                                      ),
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2.5),
                                    ),
                                    CukonTextField(
                                      controller: _otpController,
                                      hintText: 'Kode OTP (6 digit)',
                                      keyboardType: TextInputType.number,
                                      prefixIcon: Icon(
                                        Icons.password_outlined,
                                        color: AppColors.gray300,
                                        size: ResponsiveHelper.sp(context, 20),
                                      ),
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
                                        if (value == null ||
                                            value.trim().isEmpty) {
                                          return 'Kode OTP wajib diisi';
                                        }
                                        if (value.trim().length != 6) {
                                          return 'Kode OTP harus 6 digit';
                                        }
                                        return null;
                                      },
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2),
                                    ),
                                    _buildPasswordField(
                                      context,
                                      controller: _passwordController,
                                      hintText:
                                          'Password baru (min. 8 karakter)',
                                      obscureText: _obscurePassword,
                                      onToggle: () {
                                        setState(() {
                                          _obscurePassword = !_obscurePassword;
                                        });
                                      },
                                      validator: (value) {
                                        if (value == null || value.isEmpty) {
                                          return 'Password wajib diisi';
                                        }
                                        if (value.length < 8) {
                                          return 'Password minimal 8 karakter';
                                        }
                                        return null;
                                      },
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2),
                                    ),
                                    _buildPasswordField(
                                      context,
                                      controller: _confirmPasswordController,
                                      hintText: 'Konfirmasi password baru',
                                      obscureText: _obscureConfirmPassword,
                                      onToggle: () {
                                        setState(() {
                                          _obscureConfirmPassword =
                                              !_obscureConfirmPassword;
                                        });
                                      },
                                      validator: (value) {
                                        if (value == null || value.isEmpty) {
                                          return 'Konfirmasi password wajib diisi';
                                        }
                                        if (value != _passwordController.text) {
                                          return 'Password tidak cocok';
                                        }
                                        return null;
                                      },
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2.8),
                                    ),
                                    CukonButton(
                                      label: 'Reset Password',
                                      icon: Icons.lock_reset,
                                      iconPosition: CukonIconPosition.trailing,
                                      isLoading: authState is AuthLoading,
                                      onPressed: _handleResetPassword,
                                    ),
                                  ],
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
          ),
        ],
      ),
    );
  }

  Widget _buildBrand(BuildContext context) {
    return Column(
      children: [
        SizedBox(
          width: ResponsiveHelper.wp(context, 24),
          height: ResponsiveHelper.wp(context, 24),
          child: Image.asset('assets/images/cukon.png', fit: BoxFit.contain),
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
          style: GoogleFonts.manrope(
            color: AppColors.white,
            fontSize: ResponsiveHelper.sp(context, 30),
            fontWeight: FontWeight.w800,
            height: 1,
            letterSpacing: ResponsiveHelper.sp(context, 1.1),
          ),
        ),
      ],
    );
  }

  Widget _buildPasswordField(
    BuildContext context, {
    required TextEditingController controller,
    required String hintText,
    required bool obscureText,
    required VoidCallback onToggle,
    required String? Function(String?) validator,
  }) {
    return CukonTextField(
      controller: controller,
      hintText: hintText,
      obscureText: obscureText,
      prefixIcon: Icon(
        Icons.lock_outline,
        color: AppColors.gray300,
        size: ResponsiveHelper.sp(context, 20),
      ),
      suffixIcon: IconButton(
        icon: Icon(
          obscureText
              ? Icons.visibility_off_outlined
              : Icons.visibility_outlined,
          color: AppColors.gray300,
          size: ResponsiveHelper.sp(context, 20),
        ),
        onPressed: onToggle,
      ),
      fillColor: AppColors.white.withValues(alpha: 0.07),
      borderColor: AppColors.gray300.withValues(alpha: 0.3),
      focusedBorderColor: AppColors.gold500,
      hintColor: AppColors.gray300,
      textColor: AppColors.white,
      validator: validator,
    );
  }
}
