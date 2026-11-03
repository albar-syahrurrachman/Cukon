import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/customer_support_helper.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';

class BarberSupportScreen extends ConsumerWidget {
  const BarberSupportScreen({super.key});

  Future<void> _openEmail(BuildContext context) async {
    final uri = Uri(scheme: 'mailto', path: 'coglinetech@gmail.com');
    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && context.mounted) {
        CukonNotification.showError(
          context,
          message: 'Aplikasi email tidak dapat dibuka. Silakan coba lagi.',
        );
      }
    } catch (error, stackTrace) {
      debugPrint('Unable to open barber support email: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!context.mounted) return;
      CukonNotification.showError(
        context,
        message: 'Aplikasi email tidak dapat dibuka. Silakan coba lagi.',
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final user = authState is AuthSuccess ? authState.user : null;
    final name = user?['name']?.toString().trim();
    final displayName = name == null || name.isEmpty ? 'Pegawai Barber' : name;

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text(
          'Bantuan & Hubungi Kantor',
          style: TextStyle(color: AppColors.white, fontWeight: FontWeight.w700),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.gray200),
            ),
            child: Column(
              children: [
                Container(
                  width: 56,
                  height: 56,
                  decoration: const BoxDecoration(
                    color: AppColors.gold50,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    LucideIcons.headphones,
                    size: 28,
                    color: AppColors.gold700,
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  'Hai $displayName, butuh bantuan operasional?',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Silakan pilih saluran komunikasi resmi untuk kendala '
                  'penugasan pesanan, setoran kas, atau akun Anda.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.gray600,
                    fontSize: 13,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Container(
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppColors.gray200),
            ),
            child: Column(
              children: [
                _SupportTile(
                  icon: LucideIcons.messageCircle,
                  title: 'Chat WhatsApp Kantor',
                  subtitle: 'Hubungi admin operasional Cukon via WhatsApp',
                  onTap: () => CustomerSupportHelper.openWhatsAppSupport(
                    context: context,
                    customTopic: 'operasional barber',
                  ),
                ),
                const Divider(height: 1, indent: 58, color: AppColors.gray100),
                _SupportTile(
                  icon: LucideIcons.mail,
                  title: 'Email Layanan',
                  subtitle: 'coglinetech@gmail.com',
                  onTap: () => _openEmail(context),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SupportTile extends StatelessWidget {
  const _SupportTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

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
      subtitle: Text(
        subtitle,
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
