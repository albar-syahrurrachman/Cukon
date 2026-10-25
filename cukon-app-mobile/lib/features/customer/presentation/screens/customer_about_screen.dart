import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../auth/presentation/screens/terms_conditions_screen.dart';

class CustomerAboutScreen extends StatelessWidget {
  const CustomerAboutScreen({super.key});

  Future<void> _showPrivacyPolicy(BuildContext context) {
    return showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: AppColors.white,
        title: const Text('Kebijakan Privasi'),
        content: const Text(
          'Cukon menggunakan informasi akun dan data yang diperlukan untuk '
          'menyediakan layanan, memproses pesanan, dan membantu menjaga '
          'keamanan akun. Kami melindungi informasi Anda dan tidak '
          'menggunakannya di luar kebutuhan layanan tanpa dasar yang sesuai.',
          style: TextStyle(height: 1.5, color: AppColors.gray700),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text(
              'Mengerti',
              style: TextStyle(color: AppColors.gold700),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text('Tentang Aplikasi'),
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
              _AboutMenuTile(
                icon: LucideIcons.fileText,
                title: 'Syarat & Ketentuan',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const TermsAndConditionsScreen(),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              _AboutMenuTile(
                icon: LucideIcons.shieldCheck,
                title: 'Kebijakan Privasi',
                onTap: () => _showPrivacyPolicy(context),
              ),
              const Divider(height: 1, indent: 56, color: AppColors.gray100),
              const _AboutMenuTile(
                icon: LucideIcons.info,
                title: 'Tentang Cukon',
                trailing: Text(
                  'V 1.0.0',
                  style: TextStyle(
                    color: AppColors.gray500,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AboutMenuTile extends StatelessWidget {
  const _AboutMenuTile({
    required this.icon,
    required this.title,
    this.onTap,
    this.trailing,
  });

  final IconData icon;
  final String title;
  final VoidCallback? onTap;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return ListTile(
      onTap: onTap,
      leading: Icon(icon, color: AppColors.gold700),
      title: Text(
        title,
        style: const TextStyle(
          color: AppColors.gray900,
          fontSize: 14,
          fontWeight: FontWeight.w600,
        ),
      ),
      trailing:
          trailing ??
          const Icon(
            LucideIcons.chevronRight,
            size: 18,
            color: AppColors.gray400,
          ),
    );
  }
}
