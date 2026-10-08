import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';

class ChangePasswordScreen extends ConsumerStatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  ConsumerState<ChangePasswordScreen> createState() =>
      _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends ConsumerState<ChangePasswordScreen> {
  final _formKey = GlobalKey<FormState>();
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmationController = TextEditingController();

  bool _obscureCurrentPassword = true;
  bool _obscureNewPassword = true;
  bool _obscureConfirmation = true;
  bool _isSubmitting = false;

  @override
  void dispose() {
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmationController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_isSubmitting || !(_formKey.currentState?.validate() ?? false)) return;

    setState(() => _isSubmitting = true);
    try {
      final authState = ref.read(authProvider);
      final user = authState is AuthSuccess ? authState.user : null;
      final identifier = user?['email'] ?? user?['phone'];
      final response = await ProfileService(ref.read(dioClientProvider))
          .changePassword(
            email: identifier?.toString(),
            oldPassword: _currentPasswordController.text,
            newPassword: _newPasswordController.text,
            newPasswordConfirmation: _confirmationController.text,
          );
      if (!mounted) return;

      if (response['success'] == true) {
        final token = _responseToken(response);
        if (token != null) {
          await ref.read(authProvider.notifier).updateSessionToken(token);
        }
        _currentPasswordController.clear();
        _newPasswordController.clear();
        _confirmationController.clear();
        _formKey.currentState?.reset();
        ScaffoldMessenger.of(context)
          ..hideCurrentSnackBar()
          ..showSnackBar(
            const SnackBar(content: Text('Kata sandi berhasil diperbarui.')),
          );
        Navigator.of(context).pop();
        return;
      }

      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text(_responseMessage(response)),
            backgroundColor: AppColors.statusDanger,
          ),
        );
    } catch (error, stackTrace) {
      debugPrint('Password change request failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text(_exceptionMessage(error)),
            backgroundColor: AppColors.statusDanger,
          ),
        );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  String? _responseToken(Map<String, dynamic> response) {
    dynamic current = response;
    while (current is Map) {
      for (final key in const ['token', 'access_token', 'accessToken']) {
        final value = current[key];
        if (value is String && value.trim().isNotEmpty) return value.trim();
      }
      current = current['data'];
    }
    return null;
  }

  String _responseMessage(Map<String, dynamic> response) {
    final errors = response['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final firstError = errors.values.first;
      if (firstError is List && firstError.isNotEmpty) {
        return firstError.first.toString();
      }
      if (firstError != null) return firstError.toString();
    }

    return response['message']?.toString() ??
        'Gagal memperbarui kata sandi. Silakan coba lagi.';
  }

  String _exceptionMessage(Object error) {
    if (error is DioException) {
      final responseData = error.response?.data;
      if (responseData is Map) {
        return _responseMessage(Map<String, dynamic>.from(responseData));
      }
    }

    return 'Gagal memperbarui kata sandi. Silakan coba lagi.';
  }

  Widget _passwordField({
    required String label,
    required TextEditingController controller,
    required bool obscureText,
    required VoidCallback onToggleVisibility,
    required String? Function(String?) validator,
    TextInputAction textInputAction = TextInputAction.next,
  }) {
    return TextFormField(
      controller: controller,
      obscureText: obscureText,
      autocorrect: false,
      enableSuggestions: false,
      textInputAction: textInputAction,
      validator: validator,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: const Icon(LucideIcons.lockKeyhole),
        suffixIcon: IconButton(
          tooltip: obscureText
              ? 'Tampilkan kata sandi'
              : 'Sembunyikan kata sandi',
          onPressed: onToggleVisibility,
          icon: Icon(
            obscureText ? LucideIcons.eye : LucideIcons.eyeOff,
            size: 20,
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(title: const Text('Ubah Kata Sandi')),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 560),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.gray200),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Perbarui keamanan akun',
                            style: Theme.of(context).textTheme.titleLarge,
                          ),
                          const SizedBox(height: 8),
                          Text(
                            'Masukkan kata sandi lama, lalu pilih kata sandi baru yang kuat.',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                          const SizedBox(height: 24),
                          _passwordField(
                            label: 'Kata Sandi Lama',
                            controller: _currentPasswordController,
                            obscureText: _obscureCurrentPassword,
                            onToggleVisibility: () => setState(
                              () => _obscureCurrentPassword =
                                  !_obscureCurrentPassword,
                            ),
                            validator: (value) => value == null || value.isEmpty
                                ? 'Kata sandi lama wajib diisi.'
                                : null,
                          ),
                          const SizedBox(height: 16),
                          _passwordField(
                            label: 'Kata Sandi Baru',
                            controller: _newPasswordController,
                            obscureText: _obscureNewPassword,
                            onToggleVisibility: () => setState(
                              () => _obscureNewPassword = !_obscureNewPassword,
                            ),
                            validator: (value) {
                              if (value == null || value.isEmpty) {
                                return 'Kata sandi baru wajib diisi.';
                              }
                              if (value.length < 8) {
                                return 'Kata sandi baru minimal 8 karakter.';
                              }
                              if (value == _currentPasswordController.text) {
                                return 'Kata sandi baru harus berbeda dari yang lama.';
                              }
                              return null;
                            },
                          ),
                          const SizedBox(height: 16),
                          _passwordField(
                            label: 'Konfirmasi Kata Sandi Baru',
                            controller: _confirmationController,
                            obscureText: _obscureConfirmation,
                            onToggleVisibility: () => setState(
                              () =>
                                  _obscureConfirmation = !_obscureConfirmation,
                            ),
                            textInputAction: TextInputAction.done,
                            validator: (value) {
                              if (value == null || value.isEmpty) {
                                return 'Konfirmasi kata sandi wajib diisi.';
                              }
                              if (value != _newPasswordController.text) {
                                return 'Konfirmasi kata sandi tidak cocok.';
                              }
                              return null;
                            },
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                    FilledButton(
                      onPressed: _isSubmitting ? null : _submit,
                      child: _isSubmitting
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: AppColors.white,
                              ),
                            )
                          : const Text('Simpan Perubahan'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
