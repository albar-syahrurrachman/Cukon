import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../auth_provider.dart';
import '../../domain/auth_state.dart';

class EnforcePasswordChangeScreen extends ConsumerStatefulWidget {
  final String? email;
  const EnforcePasswordChangeScreen({super.key, this.email});

  @override
  ConsumerState<EnforcePasswordChangeScreen> createState() =>
      _EnforcePasswordChangeScreenState();
}

class _EnforcePasswordChangeScreenState
    extends ConsumerState<EnforcePasswordChangeScreen> {
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _obscureCurrent = true;
  bool _obscureNew = true;
  bool _obscureConfirm = true;

  String get _email =>
      widget.email ??
      (ModalRoute.of(context)?.settings.arguments as String? ?? '');

  @override
  void dispose() {
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  void _handleSubmit() {
    if (_formKey.currentState?.validate() ?? false) {
      ref
          .read(authProvider.notifier)
          .enforceChangePassword(
            _email,
            _currentPasswordController.text,
            _newPasswordController.text,
            _confirmPasswordController.text,
          );
    }
  }

  void _handleCancel() {
    ref.read(authProvider.notifier).reset();
    // Hanya pop jika screen ini di-push (bukan sebagai home)
    if (Navigator.canPop(context)) {
      Navigator.pop(context);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (next is AuthError) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.message),
            backgroundColor: AppColors.statusDanger,
          ),
        );
      } else if (next is AuthSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Kata sandi berhasil diperbarui! Selamat bekerja.'),
            backgroundColor: AppColors.statusSuccess,
          ),
        );
        // Routing ditangani declaratively oleh _buildHome di app.dart
        // Tidak perlu Navigator di sini untuk menghindari konflik navigasi
      }
    });

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        title: const Text('Ganti Password Wajib'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: _handleCancel,
        ),
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Form(
              key: _formKey,
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'Ganti Password Wajib',
                    textAlign: TextAlign.center,
                    style: Theme.of(context).textTheme.headlineMedium,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Demi keamanan, Anda harus mengganti password sementara sebelum melanjutkan.',
                    textAlign: TextAlign.center,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                  if (_email.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      'Mengganti password untuk: $_email',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.gold700,
                      ),
                    ),
                  ],
                  const SizedBox(height: 32),
                  Container(
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.gray200, width: 1),
                    ),
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      children: [
                        CukonTextField(
                          controller: _currentPasswordController,
                          hintText: 'Password saat ini (sementara)',
                          obscureText: _obscureCurrent,
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscureCurrent
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              size: 20,
                              color: AppColors.gray500,
                            ),
                            onPressed: () {
                              setState(() {
                                _obscureCurrent = !_obscureCurrent;
                              });
                            },
                          ),
                          validator: (value) {
                            if (value == null || value.isEmpty) {
                              return 'Password saat ini wajib diisi';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        CukonTextField(
                          controller: _newPasswordController,
                          hintText: 'Password baru (min. 8 karakter)',
                          obscureText: _obscureNew,
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscureNew
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              size: 20,
                              color: AppColors.gray500,
                            ),
                            onPressed: () {
                              setState(() {
                                _obscureNew = !_obscureNew;
                              });
                            },
                          ),
                          validator: (value) {
                            if (value == null || value.isEmpty) {
                              return 'Password baru wajib diisi';
                            }
                            if (value.length < 8) {
                              return 'Password minimal 8 karakter';
                            }
                            if (value == _currentPasswordController.text) {
                              return 'Password baru tidak boleh sama dengan password saat ini';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        CukonTextField(
                          controller: _confirmPasswordController,
                          hintText: 'Konfirmasi password baru',
                          obscureText: _obscureConfirm,
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscureConfirm
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              size: 20,
                              color: AppColors.gray500,
                            ),
                            onPressed: () {
                              setState(() {
                                _obscureConfirm = !_obscureConfirm;
                              });
                            },
                          ),
                          validator: (value) {
                            if (value == null || value.isEmpty) {
                              return 'Konfirmasi password wajib diisi';
                            }
                            if (value != _newPasswordController.text) {
                              return 'Password tidak cocok';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 20),
                        CukonButton(
                          label: 'Ganti Password',
                          isLoading: authState is AuthLoading,
                          onPressed: _handleSubmit,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  CukonButton(
                    label: 'Batal',
                    variant: CukonButtonVariant.ghost,
                    onPressed: authState is AuthLoading ? null : _handleCancel,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
