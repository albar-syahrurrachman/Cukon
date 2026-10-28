import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../shared/widgets/cukon_top_notification.dart';

class CustomerSupportHelper {
  CustomerSupportHelper._();

  static const String _whatsAppNumber = '6281990608817';

  static Future<void> openWhatsAppSupport({
    required BuildContext context,
    String? customerName,
    String? customTopic,
  }) async {
    final topic = customTopic ?? 'layanan di aplikasi Cukon';
    final trimmedName = customerName?.trim();
    final message = trimmedName != null && trimmedName.isNotEmpty
        ? 'Halo Tim Customer Service CUKON, saya $trimmedName. Saya butuh '
              'bantuan terkait $topic. Terima kasih!'
        : 'Halo Tim Customer Service CUKON, saya butuh bantuan terkait '
              '${customTopic ?? 'aplikasi Cukon'}. Terima kasih!';
    final uri = Uri.parse(
      'https://wa.me/$_whatsAppNumber?text=${Uri.encodeComponent(message)}',
    );

    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (launched || !context.mounted) return;
    } catch (error, stackTrace) {
      debugPrint('Unable to open WhatsApp support: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!context.mounted) return;
    }

    CukonNotification.showError(
      context,
      message:
          'Tidak dapat membuka WhatsApp. Pastikan WhatsApp terpasang di perangkat Anda.',
    );
  }
}
