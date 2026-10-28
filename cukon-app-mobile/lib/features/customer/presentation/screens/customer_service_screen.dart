import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import 'customer_faq_screen.dart';

class CustomerServiceScreen extends ConsumerWidget {
  const CustomerServiceScreen({super.key});

  Future<void> _openLink(BuildContext context, Uri uri) async {
    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && context.mounted) {
        CukonNotification.showError(
          context,
          message: 'Tautan tidak dapat dibuka. Silakan coba lagi.',
        );
      }
    } catch (error, stackTrace) {
      debugPrint('Unable to open customer service link: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!context.mounted) return;
      CukonNotification.showError(
        context,
        message: 'Tautan tidak dapat dibuka. Silakan coba lagi.',
      );
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final user = authState is AuthSuccess ? authState.user : null;
    final name = user?['name'] as String? ?? 'Pelanggan';

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text('Customer Service'),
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
                  width: 60,
                  height: 60,
                  decoration: const BoxDecoration(
                    color: AppColors.gold50,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    LucideIcons.headphones,
                    color: AppColors.gold700,
                    size: 28,
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  'Hai $name, ada yang bisa kami bantu?',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Silakan pilih salah satu layanan yang pas untuk solusi '
                  'kebutuhanmu.',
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
          Card(
            color: AppColors.white,
            elevation: 0,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: const BorderSide(color: AppColors.gray200),
            ),
            child: Column(
              children: [
                _ServiceTile(
                  icon: LucideIcons.circleHelp,
                  title: 'FAQ',
                  subtitle: 'Pertanyaan yang sering ditanyakan',
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const CustomerFaqScreen(),
                    ),
                  ),
                ),
                const Divider(height: 1, indent: 58, color: AppColors.gray100),
                _ServiceTile(
                  icon: LucideIcons.mail,
                  title: 'Email',
                  subtitle: 'coglinetech@gmail.com',
                  onTap: () => _openLink(
                    context,
                    Uri(scheme: 'mailto', path: 'coglinetech@gmail.com'),
                  ),
                ),
                const Divider(height: 1, indent: 58, color: AppColors.gray100),
                _ServiceTile(
                  icon: LucideIcons.messageCircle,
                  title: 'Chat',
                  subtitle: 'Chat dengan Customer Service kami via WhatsApp',
                  onTap: () => _openLink(
                    context,
                    Uri.parse(
                      'https://wa.me/6281990608817?text=Halo%20Admin%20Cukon%2C%20saya%20butuh%20bantuan%20terkait%20aplikasi',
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
}

class _ServiceTile extends StatelessWidget {
  const _ServiceTile({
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
