import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../auth/presentation/auth_provider.dart';
import 'customer_address_list_screen.dart';
import 'change_password_screen.dart';
import 'connected_devices_screen.dart';
import 'edit_profile_screen.dart';

class CustomerAccountSettingsScreen extends ConsumerStatefulWidget {
  const CustomerAccountSettingsScreen({super.key});

  @override
  ConsumerState<CustomerAccountSettingsScreen> createState() =>
      _CustomerAccountSettingsScreenState();
}

class _CustomerAccountSettingsScreenState
    extends ConsumerState<CustomerAccountSettingsScreen> {
  Future<void> _showDeleteAccountDialog() async {
    final isDeleted = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (_) => _DeleteAccountDialog(
        onDelete: (password) =>
            ProfileService(ref.read(dioClientProvider)).deleteAccount(password),
      ),
    );

    if (isDeleted == true) {
      await ref.read(dioClientProvider).clearToken();
      if (!mounted) return;
      ref.read(authProvider.notifier).reset();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text('Pengaturan Akun'),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Card(
          color: AppColors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: const BorderSide(color: AppColors.gray200),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              _AccountMenuTile(
                icon: LucideIcons.user,
                title: 'Informasi Pribadi',
                subtitle: 'Nama, Tanggal Lahir, Email & Nomor HP',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const EditProfileScreen(),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              _AccountMenuTile(
                icon: LucideIcons.lock,
                title: 'Ubah Kata Sandi',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const ChangePasswordScreen(),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              _AccountMenuTile(
                icon: LucideIcons.mapPin,
                title: 'Daftar Alamat',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const CustomerAddressListScreen(),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              _AccountMenuTile(
                icon: LucideIcons.smartphone,
                title: 'Perangkat Terhubung',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const ConnectedDevicesScreen(),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              _AccountMenuTile(
                icon: LucideIcons.trash2,
                title: 'Hapus Akun',
                color: AppColors.statusDanger,
                onTap: _showDeleteAccountDialog,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AccountMenuTile extends StatelessWidget {
  const _AccountMenuTile({
    required this.icon,
    required this.title,
    required this.onTap,
    this.subtitle,
    this.color = AppColors.gold700,
  });

  final IconData icon;
  final String title;
  final String? subtitle;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ListTile(
      onTap: onTap,
      leading: Icon(icon, color: color),
      title: Text(
        title,
        style: TextStyle(
          color: color == AppColors.statusDanger
              ? AppColors.statusDanger
              : AppColors.gray900,
          fontSize: 14,
          fontWeight: FontWeight.w600,
        ),
      ),
      subtitle: subtitle == null
          ? null
          : Text(
              subtitle!,
              style: const TextStyle(color: AppColors.gray500, fontSize: 12),
            ),
      trailing: const Icon(
        LucideIcons.chevronRight,
        size: 18,
        color: AppColors.gray400,
      ),
    );
  }
}

class _DeleteAccountDialog extends StatefulWidget {
  const _DeleteAccountDialog({required this.onDelete});

  final Future<Map<String, dynamic>> Function(String password) onDelete;

  @override
  State<_DeleteAccountDialog> createState() => _DeleteAccountDialogState();
}

class _DeleteAccountDialogState extends State<_DeleteAccountDialog> {
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;
  bool _isSubmitting = false;
  String? _errorMessage;

  @override
  void dispose() {
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_isSubmitting) return;

    final password = _passwordController.text;
    if (password.isEmpty) {
      setState(() => _errorMessage = 'Masukkan kata sandi Anda.');
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final result = await widget.onDelete(password);
      if (!mounted) return;

      if (result['success'] == true) {
        FocusScope.of(context).unfocus();
        Navigator.of(context).pop(true);
        return;
      }

      setState(() {
        _errorMessage =
            result['message']?.toString() ??
            'Gagal menghapus akun. Silakan coba lagi.';
        _isSubmitting = false;
      });
    } catch (error, stackTrace) {
      debugPrint('Delete account request failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Gagal menghapus akun. Silakan coba lagi.';
        _isSubmitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Dialog(
      backgroundColor: AppColors.charcoal950,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
      child: Padding(
        padding: const EdgeInsets.all(22),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(
                  LucideIcons.alertTriangle,
                  color: AppColors.statusDanger,
                  size: 22,
                ),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Hapus Akun',
                    style: TextStyle(
                      color: AppColors.white,
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            const Text(
              'Akun Anda akan terhapus permanen dari CUKON dan Trolia. '
              'Tindakan ini tidak dapat dibatalkan.',
              style: TextStyle(
                color: AppColors.gray300,
                fontSize: 13,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 18),
            TextField(
              controller: _passwordController,
              obscureText: _obscurePassword,
              autofocus: true,
              style: const TextStyle(color: AppColors.white),
              decoration: InputDecoration(
                labelText: 'Kata sandi',
                labelStyle: const TextStyle(color: AppColors.gray400),
                filled: true,
                fillColor: AppColors.charcoal900,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide.none,
                ),
                suffixIcon: IconButton(
                  onPressed: () =>
                      setState(() => _obscurePassword = !_obscurePassword),
                  icon: Icon(
                    _obscurePassword
                        ? Icons.visibility_outlined
                        : Icons.visibility_off_outlined,
                    color: AppColors.gray400,
                  ),
                ),
              ),
              onSubmitted: (_) => _submit(),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 10),
              Text(
                _errorMessage!,
                style: const TextStyle(
                  color: AppColors.statusDanger,
                  fontSize: 13,
                ),
              ),
            ],
            const SizedBox(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton(
                  onPressed: _isSubmitting
                      ? null
                      : () => Navigator.of(context).pop(false),
                  child: const Text(
                    'Batal',
                    style: TextStyle(color: AppColors.gray300),
                  ),
                ),
                const SizedBox(width: 8),
                FilledButton(
                  onPressed: _isSubmitting ? null : _submit,
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.statusDanger,
                    foregroundColor: AppColors.white,
                  ),
                  child: _isSubmitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: AppColors.white,
                          ),
                        )
                      : const Text('Hapus Akun'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
