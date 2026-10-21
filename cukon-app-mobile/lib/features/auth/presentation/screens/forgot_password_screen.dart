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

enum _ResetMethod { email, phone }

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  ConsumerState<ForgotPasswordScreen> createState() =>
      _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  _ResetMethod? _selectedMethod;

  @override
  void dispose() {
    _emailController.dispose();
    _phoneController.dispose();
    super.dispose();
  }

  void _handleForgotPassword() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .forgotPassword(_emailController.text.trim());
    }
  }

  void _handlePhoneResetRequest() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .requestPasswordResetOtp(_phoneController.text.trim());
    }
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
      } else if (next is PasswordResetSent) {
        Navigator.pushNamed(
          context,
          '/reset-password',
          arguments: _emailController.text.trim(),
        );
      } else if (next is PasswordResetOtpSent) {
        Navigator.pushNamed(
          context,
          '/reset-password-phone-otp',
          arguments: next.phone,
        );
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
                        icon: const Icon(
                          Icons.arrow_back_ios_new_rounded,
                          color: AppColors.gold500,
                        ),
                        onPressed: () => Navigator.pop(context),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: LayoutBuilder(
                    builder: (context, constraints) {
                      return SingleChildScrollView(
                        padding: EdgeInsets.symmetric(
                          horizontal: horizontalPadding,
                          vertical: ResponsiveHelper.hp(context, 2),
                        ),
                        child: ConstrainedBox(
                          constraints: BoxConstraints(
                            minHeight:
                                constraints.maxHeight -
                                ResponsiveHelper.hp(context, 4),
                          ),
                          child: IntrinsicHeight(
                            child: Center(
                              child: ConstrainedBox(
                                constraints: BoxConstraints(
                                  maxWidth: ResponsiveHelper.maxContentWidth(
                                    context,
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.stretch,
                                  children: [
                                    Form(
                                      key: _formKey,
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.stretch,
                                        children: [
                                          _buildBrand(context),
                                          SizedBox(
                                            height: ResponsiveHelper.hp(
                                              context,
                                              3,
                                            ),
                                          ),
                                          Container(
                                            padding: EdgeInsets.all(
                                              horizontalPadding,
                                            ),
                                            decoration: BoxDecoration(
                                              color: AppColors.charcoal950
                                                  .withValues(alpha: 0.88),
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              border: Border.all(
                                                color: AppColors.gold500
                                                    .withValues(alpha: 0.35),
                                                width: 1,
                                              ),
                                              boxShadow: [
                                                BoxShadow(
                                                  color: Colors.black
                                                      .withValues(alpha: 0.3),
                                                  blurRadius: 24,
                                                  offset: const Offset(0, 10),
                                                ),
                                                BoxShadow(
                                                  color: AppColors.gold500
                                                      .withValues(alpha: 0.08),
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
                                                  'Lupa Password',
                                                  style: GoogleFonts.manrope(
                                                    color: AppColors.white,
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          23,
                                                        ),
                                                    fontWeight: FontWeight.w700,
                                                  ),
                                                ),
                                                SizedBox(
                                                  height: ResponsiveHelper.hp(
                                                    context,
                                                    1.2,
                                                  ),
                                                ),
                                                Container(
                                                  width: ResponsiveHelper.wp(
                                                    context,
                                                    14,
                                                  ),
                                                  height: ResponsiveHelper.hp(
                                                    context,
                                                    0.45,
                                                  ),
                                                  color: AppColors.gold500,
                                                ),
                                                SizedBox(
                                                  height: ResponsiveHelper.hp(
                                                    context,
                                                    1.5,
                                                  ),
                                                ),
                                                Text(
                                                  'Pilih metode untuk reset password Anda',
                                                  style: GoogleFonts.manrope(
                                                    color: AppColors.gray300,
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          13,
                                                        ),
                                                  ),
                                                ),
                                                SizedBox(
                                                  height: ResponsiveHelper.hp(
                                                    context,
                                                    2.5,
                                                  ),
                                                ),
                                                _buildMethodCard(
                                                  context,
                                                  _ResetMethod.email,
                                                  Icons.email_outlined,
                                                  'Reset via Email',
                                                  'Kami akan mengirimkan link reset ke email terdaftar Anda',
                                                ),
                                                SizedBox(
                                                  height: ResponsiveHelper.hp(
                                                    context,
                                                    1.5,
                                                  ),
                                                ),
                                                _buildMethodCard(
                                                  context,
                                                  _ResetMethod.phone,
                                                  Icons.chat_outlined,
                                                  'Reset via Nomor HP',
                                                  'Kami akan mengirimkan kode OTP ke WhatsApp Anda',
                                                ),
                                                if (_selectedMethod !=
                                                    null) ...[
                                                  SizedBox(
                                                    height: ResponsiveHelper.hp(
                                                      context,
                                                      2.5,
                                                    ),
                                                  ),
                                                  if (_selectedMethod ==
                                                      _ResetMethod.email)
                                                    _buildEmailForm(
                                                      context,
                                                      authState,
                                                    )
                                                  else
                                                    _buildPhoneForm(
                                                      context,
                                                      authState,
                                                    ),
                                                ],
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const Spacer(),
                                    SizedBox(
                                      height: ResponsiveHelper.hp(context, 2),
                                    ),
                                    _buildFooter(context),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                      );
                    },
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
          const TextSpan(
            children: [
              TextSpan(text: 'CUK'),
              TextSpan(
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

  Widget _buildMethodCard(
    BuildContext context,
    _ResetMethod method,
    IconData icon,
    String title,
    String description,
  ) {
    final isSelected = _selectedMethod == method;
    return GestureDetector(
      onTap: () => setState(() => _selectedMethod = method),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
        decoration: BoxDecoration(
          color: isSelected
              ? AppColors.gold900.withValues(alpha: 0.35)
              : AppColors.white.withValues(alpha: 0.05),
          borderRadius: BorderRadius.circular(
            ResponsiveHelper.wp(context, 3.2),
          ),
          border: Border.all(
            color: isSelected
                ? AppColors.gold500
                : AppColors.gray300.withValues(alpha: 0.25),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.2)),
              decoration: BoxDecoration(
                color: isSelected
                    ? AppColors.gold500.withValues(alpha: 0.18)
                    : AppColors.white.withValues(alpha: 0.06),
                shape: BoxShape.circle,
              ),
              child: Icon(
                icon,
                color: isSelected ? AppColors.gold500 : AppColors.gray300,
                size: ResponsiveHelper.sp(context, 22),
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: GoogleFonts.manrope(
                      color: AppColors.white,
                      fontSize: ResponsiveHelper.sp(context, 15),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.6)),
                  Text(
                    description,
                    style: GoogleFonts.manrope(
                      color: AppColors.gray300,
                      fontSize: ResponsiveHelper.sp(context, 12),
                      height: 1.35,
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 2)),
            Icon(
              Icons.arrow_forward_ios,
              color: isSelected ? AppColors.gold300 : AppColors.gray400,
              size: ResponsiveHelper.sp(context, 15),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmailForm(BuildContext context, AuthState authState) {
    return Column(
      children: [
        _buildInput(
          context,
          _emailController,
          'Email terdaftar',
          TextInputType.emailAddress,
          Icons.email_outlined,
          (value) {
            if (value == null || value.trim().isEmpty) {
              return 'Email wajib diisi';
            }
            if (!value.contains('@')) {
              return 'Format email tidak valid';
            }
            return null;
          },
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
        CukonButton(
          label: 'Kirim Link / Kode Reset',
          icon: Icons.arrow_forward,
          iconPosition: CukonIconPosition.trailing,
          isLoading: authState is AuthLoading,
          onPressed: _handleForgotPassword,
        ),
      ],
    );
  }

  Widget _buildPhoneForm(BuildContext context, AuthState authState) {
    return Column(
      children: [
        _buildInput(
          context,
          _phoneController,
          'Contoh: 0812xxxxxxxx',
          TextInputType.phone,
          Icons.phone_android_outlined,
          (value) {
            if (value == null || value.trim().isEmpty) {
              return 'Nomor HP wajib diisi';
            }
            final phone = value.replaceAll(RegExp(r'[\s\-\+\(\)]'), '');
            final normalized = phone.startsWith('08')
                ? '62${phone.substring(1)}'
                : phone.startsWith('8')
                ? '62$phone'
                : phone;
            if (!RegExp(r'^628\d{8,12}$').hasMatch(normalized)) {
              return 'Format nomor HP tidak valid';
            }
            return null;
          },
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
        CukonButton(
          label: 'Kirim Kode OTP',
          icon: Icons.chat_outlined,
          iconPosition: CukonIconPosition.trailing,
          isLoading: authState is AuthLoading,
          onPressed: _handlePhoneResetRequest,
        ),
      ],
    );
  }

  Widget _buildInput(
    BuildContext context,
    TextEditingController controller,
    String hintText,
    TextInputType keyboardType,
    IconData icon,
    String? Function(String?) validator,
  ) {
    return CukonTextField(
      controller: controller,
      hintText: hintText,
      keyboardType: keyboardType,
      prefixIcon: Icon(
        icon,
        color: AppColors.gray300,
        size: ResponsiveHelper.sp(context, 20),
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
