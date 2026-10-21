import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/responsive_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../auth_provider.dart';
import '../../domain/auth_state.dart';

class ResetPasswordPhoneScreen extends ConsumerStatefulWidget {
  final String phone;

  const ResetPasswordPhoneScreen({super.key, required this.phone});

  @override
  ConsumerState<ResetPasswordPhoneScreen> createState() =>
      _ResetPasswordPhoneScreenState();
}

class _ResetPasswordPhoneScreenState
    extends ConsumerState<ResetPasswordPhoneScreen> {
  final _otpController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  Timer? _resendTimer;
  int _resendCountdown = 60;
  bool _canResend = false;
  bool _isResending = false;

  @override
  void initState() {
    super.initState();
    _startResendTimer();
  }

  @override
  void dispose() {
    _resendTimer?.cancel();
    _otpController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _startResendTimer() {
    _resendTimer?.cancel();
    setState(() {
      _resendCountdown = 60;
      _canResend = false;
    });
    _resendTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) return;

      if (_resendCountdown > 1) {
        setState(() {
          _resendCountdown--;
        });
      } else {
        timer.cancel();
        setState(() {
          _canResend = true;
        });
      }
    });
  }

  Future<void> _handleResendOtp() async {
    if (!_canResend || _isResending) return;

    setState(() {
      _isResending = true;
    });
    try {
      await ref
          .read(authProvider.notifier)
          .requestPasswordResetOtp(widget.phone);
      if (mounted) {
        CukonNotification.showSuccess(
          context,
          message: 'Kode OTP baru telah dikirim ke WhatsApp Anda.',
        );
        _startResendTimer();
      }
    } finally {
      if (mounted) {
        setState(() {
          _isResending = false;
        });
      }
    }
  }

  void _handleResetPassword() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .resetPasswordViaPhone(
            widget.phone,
            _otpController.text.trim(),
            _passwordController.text,
          );
    }
  }

  /// Normalisasi nomor HP mengikuti pola yang sama seperti di repository
  /// (08xxx/8xxx -> 628xxx), supaya tampilan mask SELALU konsisten format
  /// 628xxx**** apapun cara user mengetik nomornya sebelumnya.
  String _normalizePhone(String phone) {
    var cleaned = phone.trim().replaceAll(RegExp(r'[\s\-\+\(\)]'), '');
    if (cleaned.startsWith('08')) {
      cleaned = '62${cleaned.substring(1)}';
    } else if (cleaned.startsWith('8')) {
      cleaned = '62$cleaned';
    }
    return cleaned;
  }

  String _maskedPhone(String phone) {
    final normalized = _normalizePhone(phone);
    if (normalized.length <= 6) return normalized;
    final prefix = normalized.substring(0, 6);
    final suffix = normalized.substring(normalized.length - 2);
    return '$prefix****$suffix';
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final horizontalPadding = ResponsiveHelper.wp(
      context,
      6.4,
    ).clamp(0.0, 24.0);

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (!mounted || ModalRoute.of(context)?.isCurrent != true) return;

      if (next is AuthError) {
        CukonNotification.showError(context, message: next.message);
      } else if (next is PasswordResetSuccess) {
        CukonNotification.showSuccess(
          context,
          message: 'Password berhasil diperbarui. Silakan masuk kembali.',
        );
        Navigator.pushNamedAndRemoveUntil(context, '/login', (route) => false);
      }
    });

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
            child: Column(
              children: [
                // ── Tombol back ──────────────────────────────────
                Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 3),
                    vertical: ResponsiveHelper.hp(context, 0.5),
                  ),
                  child: Row(
                    children: [
                      IconButton(
                        icon: Icon(
                          Icons.arrow_back_ios_new_rounded,
                          color: AppColors.gold500,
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
                                    alpha: 0.85,
                                  ),
                                  borderRadius: BorderRadius.circular(20),
                                  border: Border.all(
                                    color: AppColors.gold500.withValues(
                                      alpha: 0.35,
                                    ),
                                    width: 1,
                                  ),
                                  boxShadow: [
                                    BoxShadow(
                                      color: Colors.black.withValues(
                                        alpha: 0.3,
                                      ),
                                      blurRadius: 24,
                                      offset: const Offset(0, 10),
                                    ),
                                    BoxShadow(
                                      color: AppColors.gold500.withValues(
                                        alpha: 0.08,
                                      ),
                                      blurRadius: 18,
                                      spreadRadius: 1,
                                    ),
                                  ],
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
                                      'Masukkan kode OTP yang dikirim ke ${_maskedPhone(widget.phone)}',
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
                                      hintText: 'Kode OTP',
                                      hintFontSize: 13.5,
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
                                      hintText: 'Password Baru',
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
                                      hintText: 'Konfirmasi Password',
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
                                      label: 'Simpan Password Baru',
                                      icon: Icons.lock_reset,
                                      iconPosition: CukonIconPosition.trailing,
                                      isLoading: authState is AuthLoading,
                                      onPressed: _handleResetPassword,
                                    ),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2),
                                    ),
                                    Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          'Tidak menerima kode? ',
                                          style: GoogleFonts.manrope(
                                            color: AppColors.gray300,
                                            fontSize: ResponsiveHelper.sp(
                                              context,
                                              12,
                                            ),
                                          ),
                                        ),
                                        GestureDetector(
                                          onTap: _canResend && !_isResending
                                              ? _handleResendOtp
                                              : null,
                                          child: _isResending
                                              ? const SizedBox(
                                                  width: 14,
                                                  height: 14,
                                                  child:
                                                      CircularProgressIndicator(
                                                        strokeWidth: 2,
                                                        valueColor:
                                                            AlwaysStoppedAnimation<
                                                              Color
                                                            >(AppColors.gold300),
                                                      ),
                                                )
                                              : Text(
                                                  _canResend
                                                      ? 'Kirim Ulang'
                                                      : 'Kirim Ulang (${_resendCountdown}s)',
                                                  style: GoogleFonts.manrope(
                                                    color: _canResend
                                                        ? AppColors.gold300
                                                        : AppColors.gray500,
                                                    fontWeight: FontWeight.w700,
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          12,
                                                        ),
                                                  ),
                                                ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 2)),
                              _buildFooter(context),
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

  Widget _buildFooter(BuildContext context) {
    return Column(
      children: [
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
          '© ${DateTime.now().year} CUKON. All Rights Reserved.',
          textAlign: TextAlign.center,
          style: GoogleFonts.manrope(
            color: Colors.white.withValues(alpha: 0.75),
            fontSize: ResponsiveHelper.sp(context, 10),
            fontWeight: FontWeight.w400,
            letterSpacing: 0.8,
          ),
        ),
      ],
    );
  }

  Widget _buildBrand(BuildContext context) {
    return Column(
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
            shadows: const [
              Shadow(
                color: Colors.black87,
                blurRadius: 10,
                offset: Offset(0, 2),
              ),
            ],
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
      hintFontSize: 13.5,
      textColor: AppColors.white,
      validator: validator,
    );
  }
}
