import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../../shared/utils/notification_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';

enum ContactChangeType { email, phone }

class ContactChangeOtpScreen extends ConsumerStatefulWidget {
  final ContactChangeType type;
  final String newValue;
  final String password;
  final String email;
  final String? sessionToken;

  const ContactChangeOtpScreen({
    super.key,
    required this.type,
    required this.newValue,
    required this.password,
    required this.email,
    this.sessionToken,
  });

  @override
  ConsumerState<ContactChangeOtpScreen> createState() =>
      _ContactChangeOtpScreenState();
}

class _ContactChangeOtpScreenState
    extends ConsumerState<ContactChangeOtpScreen> {
  final _otpController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  Timer? _timer;
  int _remainingSeconds = 300;
  bool _isConfirming = false;
  bool _isResending = false;

  ProfileService get _profileService =>
      ProfileService(ref.read(dioClientProvider));

  @override
  void initState() {
    super.initState();
    _startTimer();
  }

  @override
  void dispose() {
    _timer?.cancel();
    _otpController.dispose();
    super.dispose();
  }

  void _startTimer() {
    _timer?.cancel();
    setState(() => _remainingSeconds = 300);
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_remainingSeconds <= 1) {
        timer.cancel();
        setState(() => _remainingSeconds = 0);
      } else {
        setState(() => _remainingSeconds--);
      }
    });
  }

  Future<void> _confirm() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _isConfirming = true);

    late final Map<String, dynamic> response;
    try {
      response = widget.type == ContactChangeType.email
          ? await _profileService.confirmEmailChange(
              email: widget.newValue,
              otp: _otpController.text.trim(),
            )
          : await _profileService.confirmPhoneChange(
              email: widget.email,
              newPhone: widget.newValue,
              otp: _otpController.text.trim(),
            );
    } catch (error, stackTrace) {
      debugPrint('Contact change confirmation failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      setState(() => _isConfirming = false);
      _showMessage('Verifikasi gagal. Silakan coba lagi.', isError: true);
      return;
    }

    if (!mounted) return;
    setState(() => _isConfirming = false);
    if (response['success'] != true) {
      final message = _responseMessage(response);
      if (widget.type == ContactChangeType.phone) {
        NotificationHelper.showErrorBanner(context, message);
      } else {
        _showMessage(message, isError: true);
      }
      return;
    }

    final authState = ref.read(authProvider);
    final currentUser = authState is AuthSuccess
        ? Map<String, dynamic>.from(authState.user)
        : <String, dynamic>{};
    final data = response['data'];
    final responseData = data is Map
        ? Map<String, dynamic>.from(data)
        : <String, dynamic>{};
    final responseUser = responseData['user'];
    final responseToken =
        responseData['token'] ??
        responseData['access_token'] ??
        responseData['accessToken'] ??
        response['token'] ??
        response['access_token'] ??
        response['accessToken'];
    responseData
      ..remove('token')
      ..remove('access_token')
      ..remove('accessToken')
      ..remove('user');
    final updatedUser = {
      ...currentUser,
      if (responseUser is Map) ...Map<String, dynamic>.from(responseUser),
      ...responseData,
      if (widget.type == ContactChangeType.email) 'email': widget.newValue,
      if (widget.type == ContactChangeType.phone) 'phone': widget.newValue,
    };

    var sessionRefreshed = true;
    if (widget.type == ContactChangeType.email) {
      sessionRefreshed = await ref
          .read(authProvider.notifier)
          .refreshSessionAfterEmailChange(
            email: widget.newValue,
            password: widget.password,
            user: updatedUser,
            token: (responseToken ?? widget.sessionToken)?.toString(),
          );
      if (!sessionRefreshed && mounted) {
        _showMessage(
          'Email berhasil diperbarui, tetapi sesi belum dapat diperbarui. '
          'Silakan coba lagi.',
          isError: true,
        );
      }
    } else {
      await ref.read(authProvider.notifier).updateUser(updatedUser);
      await ref.read(authProvider.notifier).refreshProfile();
    }
    if (!mounted) return;
    if (sessionRefreshed) {
      _showMessage(
        response['message']?.toString() ?? 'Kontak berhasil diperbarui.',
      );
    }
    Navigator.pop(context, updatedUser);
  }

  Future<void> _resend() async {
    setState(() => _isResending = true);
    late final Map<String, dynamic> response;
    try {
      response = widget.type == ContactChangeType.email
          ? await _profileService.requestEmailChange(
              email: widget.newValue,
              password: widget.password,
            )
          : await _profileService.requestPhoneChange(
              email: widget.email,
              currentPassword: widget.password,
              newPhone: widget.newValue,
            );
    } catch (error, stackTrace) {
      debugPrint('Contact change OTP resend failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      setState(() => _isResending = false);
      _showMessage(
        'Kode OTP gagal dikirim ulang. Silakan coba lagi.',
        isError: true,
      );
      return;
    }

    if (!mounted) return;
    setState(() => _isResending = false);
    if (response['success'] == true) {
      _startTimer();
      _showMessage(
        response['message']?.toString() ?? 'Kode OTP telah dikirim ulang.',
      );
    } else {
      final message = _responseMessage(response);
      if (widget.type == ContactChangeType.phone) {
        NotificationHelper.showErrorBanner(context, message);
      } else {
        _showMessage(message, isError: true);
      }
    }
  }

  String _responseMessage(Map<String, dynamic> response) =>
      response['message']?.toString() ?? 'Permintaan gagal. Silakan coba lagi.';

  String get _formattedTime {
    final minutes = (_remainingSeconds ~/ 60).toString().padLeft(2, '0');
    final seconds = (_remainingSeconds % 60).toString().padLeft(2, '0');
    return '$minutes:$seconds';
  }

  void _showMessage(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? AppColors.statusDanger : null,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final contactLabel = widget.type == ContactChangeType.email
        ? 'email'
        : 'nomor HP';

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(title: const Text('Verifikasi Perubahan Kontak')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            Text(
              'Masukkan kode OTP yang dikirim ke $contactLabel baru:',
              style: const TextStyle(color: AppColors.gray600, fontSize: 14),
            ),
            const SizedBox(height: 6),
            Text(
              widget.newValue,
              style: const TextStyle(
                color: AppColors.gray900,
                fontSize: 15,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 24),
            Form(
              key: _formKey,
              child: CukonTextField(
                controller: _otpController,
                labelText: 'Kode OTP (6 digit)',
                hintText: 'Masukkan kode OTP',
                keyboardType: TextInputType.number,
                validator: (value) {
                  if (value == null ||
                      !RegExp(r'^\d{6}$').hasMatch(value.trim())) {
                    return 'Kode OTP harus terdiri dari 6 digit';
                  }
                  return null;
                },
              ),
            ),
            const SizedBox(height: 10),
            Center(
              child: Text(
                _remainingSeconds > 0
                    ? 'Kode berlaku selama $_formattedTime'
                    : 'Kode OTP kedaluwarsa. Kirim ulang kode.',
                style: const TextStyle(color: AppColors.gray500, fontSize: 13),
              ),
            ),
            const SizedBox(height: 22),
            CukonButton(
              label: 'Konfirmasi',
              isLoading: _isConfirming,
              onPressed: _confirm,
            ),
            const SizedBox(height: 8),
            CukonButton(
              label: 'Kirim ulang kode OTP',
              variant: CukonButtonVariant.secondary,
              isLoading: _isResending,
              onPressed: _remainingSeconds == 0 && !_isResending
                  ? _resend
                  : null,
            ),
          ],
        ),
      ),
    );
  }
}
