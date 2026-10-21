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

class OtpScreen extends ConsumerStatefulWidget {
  final String phone;

  const OtpScreen({super.key, required this.phone});

  @override
  ConsumerState<OtpScreen> createState() => _OtpScreenState();
}

class _OtpScreenState extends ConsumerState<OtpScreen> {
  final _otpController = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  @override
  void dispose() {
    _otpController.dispose();
    super.dispose();
  }

  void _handleVerify() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .verifyOtp(widget.phone, _otpController.text.trim());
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
      } else if (next is AuthSuccess) {
        Navigator.of(context).pushNamedAndRemoveUntil('/', (route) => false);
      }
    });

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
          onPressed: () {
            ref.read(authProvider.notifier).reset();
            Navigator.pushReplacementNamed(context, '/login');
          },
        ),
      ),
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
                          'Verifikasi OTP',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.white,
                            fontSize: ResponsiveHelper.sp(context, 28),
                            fontWeight: FontWeight.w800,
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
                          'Masukkan kode yang dikirim ke\n${widget.phone}',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.gray300,
                            fontSize: ResponsiveHelper.sp(context, 14),
                            height: 1.45,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 3.5)),
                        Container(
                          padding: EdgeInsets.all(horizontalPadding),
                          decoration: BoxDecoration(
                            color: AppColors.charcoal950.withValues(
                              alpha: 0.85,
                            ),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: AppColors.gold500.withValues(alpha: 0.35),
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.3),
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
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              CukonTextField(
                                controller: _otpController,
                                hintText: 'Kode OTP (Misal: 123456)',
                                keyboardType: TextInputType.number,
                                prefixIcon: Icon(
                                  Icons.pin_outlined,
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
                                  if (value == null || value.trim().isEmpty) {
                                    return 'OTP wajib diisi';
                                  }
                                  return null;
                                },
                              ),
                              SizedBox(
                                height: ResponsiveHelper.hp(context, 2.5),
                              ),
                              CukonButton(
                                label: 'Verifikasi',
                                isLoading: authState is AuthLoading,
                                onPressed: _handleVerify,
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
    );
  }
}
