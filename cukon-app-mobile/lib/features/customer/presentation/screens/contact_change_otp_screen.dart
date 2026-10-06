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

  const ContactChangeOtpScreen({
    super.key,
    required this.type,
    required this.newValue,
    required this.password,
    required this.email,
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

    final response = widget.type == ContactChangeType.email
        ? await _profileService.confirmEmailChange(
            email: widget.newValue,
            otp: _otpController.text.trim(),
          )
        : await _profileService.confirmPhoneChange(
            email: widget.email,
            newPhone: widget.newValue,
            otp: _otpController.text.trim(),
          );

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
    final updatedUser = {
      ...currentUser,
      if (data is Map) ...Map<String, dynamic>.from(data),
      if (widget.type == ContactChangeType.email) 'email': widget.newValue,
      if (widget.type == ContactChangeType.phone) 'phone': widget.newValue,
    };

    await ref.read(authProvider.notifier).updateUser(updatedUser);
    if (widget.type == ContactChangeType.phone) {
      await ref.read(authProvider.notifier).refreshProfile();
    }
    if (!mounted) return;
    _showMessage(
      response['message']?.toString() ?? 'Kontak berhasil diperbarui.',
    );
    Navigator.pop(context, updatedUser);
  }

  Future<void> _resend() async {
    setState(() => _isResending = true);
    final response = widget.type == ContactChangeType.email
        ? await _profileService.requestEmailChange(
            email: widget.newValue,
            password: widget.password,
          )
        : await _profileService.requestPhoneChange(
            email: widget.email,
            currentPassword: widget.password,
            newPhone: widget.newValue,
          );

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
