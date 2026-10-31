import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import 'customer_order_history_screen.dart';

class OrderSuccessScreen extends ConsumerWidget {
  const OrderSuccessScreen({super.key});

  String _formatPrice(dynamic value) {
    final price = value is num
        ? value.toInt()
        : int.tryParse(value?.toString() ?? '') ?? 0;
    final digits = price.toString();
    final formatted = StringBuffer();
    for (var index = 0; index < digits.length; index++) {
      if (index > 0 && (digits.length - index) % 3 == 0) {
        formatted.write('.');
      }
      formatted.write(digits[index]);
    }
    return 'Rp $formatted';
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final arguments =
        ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>? ??
        const {};
    final orderId = arguments['order_id']?.toString() ?? '-';
    final totalPrice = arguments['total_price'];
    final addressDetail = arguments['address_detail']?.toString().trim() ?? '';
    final servicesCount = arguments['services_count'] is num
        ? (arguments['services_count'] as num).toInt()
        : int.tryParse(arguments['services_count']?.toString() ?? '') ?? 0;

    return Scaffold(
      backgroundColor: AppColors.white,
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                children: [
                  Expanded(
                    child: SingleChildScrollView(
                      child: Column(
                        children: [
                          const SizedBox(height: 32),
                          Container(
                            width: 92,
                            height: 92,
                            decoration: BoxDecoration(
                              color: AppColors.gold50,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: AppColors.gold200,
                                width: 2,
                              ),
                            ),
                            child: const Icon(
                              LucideIcons.checkCircle,
                              color: AppColors.gold500,
                              size: 54,
                            ),
                          ),
                          const SizedBox(height: 24),
                          const Text(
                            'Pesanan Berhasil Dibuat!',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: AppColors.charcoal950,
                              fontSize: 22,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 12),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 9,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.gray50,
                              borderRadius: BorderRadius.circular(24),
                            ),
                            child: Text(
                              'Nomor Pesanan #${orderId.toString().padLeft(7, '0')}',
                              style: const TextStyle(
                                color: AppColors.charcoal950,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          const SizedBox(height: 28),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(18),
                            decoration: BoxDecoration(
                              color: AppColors.gold50,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: AppColors.gold200),
                            ),
                            child: const Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Icon(
                                      LucideIcons.clock,
                                      color: AppColors.gold500,
                                      size: 21,
                                    ),
                                    SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        'Menunggu Penugasan Barber',
                                        style: TextStyle(
                                          color: AppColors.charcoal950,
                                          fontSize: 16,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                SizedBox(height: 10),
                                Text(
                                  'Pesanan Anda telah diterima. Admin kami sedang memilih dan menugaskan barber terbaik untuk lokasi Anda. Anda akan mendapat pemberitahuan saat barber siap menuju lokasi.',
                                  style: TextStyle(
                                    color: AppColors.gray700,
                                    fontSize: 13,
                                    height: 1.5,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 20),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(18),
                            decoration: BoxDecoration(
                              color: AppColors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: AppColors.gray200),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text(
                                  'Ringkasan Pesanan',
                                  style: TextStyle(
                                    color: AppColors.charcoal950,
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 16),
                                _SummaryRow(
                                  icon: LucideIcons.mapPin,
                                  label: 'Alamat Pemesan',
                                  value: addressDetail.isEmpty
                                      ? 'Alamat tidak tersedia'
                                      : addressDetail,
                                ),
                                const SizedBox(height: 14),
                                _SummaryRow(
                                  icon: LucideIcons.scissors,
                                  label: 'Jumlah Layanan',
                                  value: '$servicesCount layanan',
                                ),
                                const SizedBox(height: 14),
                                _SummaryRow(
                                  icon: LucideIcons.wallet,
                                  label: 'Total Pembayaran',
                                  value: _formatPrice(totalPrice),
                                  emphasized: true,
                                ),
                                const SizedBox(height: 8),
                                const Padding(
                                  padding: EdgeInsets.only(left: 30),
                                  child: Text(
                                    'Metode pembayaran: Tunai / Cash',
                                    style: TextStyle(
                                      color: AppColors.gray500,
                                      fontSize: 12,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () {
                        ref.invalidate(customerOrderHistoryProvider);
                        Navigator.popUntil(context, (route) => route.isFirst);
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.gold500,
                        foregroundColor: AppColors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 15),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      child: const Text(
                        'Kembali ke Beranda',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton(
                      onPressed: () {
                        ref.invalidate(customerOrderHistoryProvider);
                        Navigator.pushNamed(
                          context,
                          '/order-tracking',
                          arguments: {'order_id': arguments['order_id']},
                        );
                      },
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.charcoal950,
                        side: const BorderSide(color: AppColors.gold500),
                        padding: const EdgeInsets.symmetric(vertical: 15),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      child: const Text(
                        'Pantau Status Pesanan',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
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

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({
    required this.icon,
    required this.label,
    required this.value,
    this.emphasized = false,
  });

  final IconData icon;
  final String label;
  final String value;
  final bool emphasized;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 20, color: AppColors.gold500),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: const TextStyle(color: AppColors.gray500, fontSize: 12),
              ),
              const SizedBox(height: 3),
              Text(
                value,
                style: TextStyle(
                  color: AppColors.charcoal950,
                  fontSize: emphasized ? 16 : 14,
                  fontWeight: emphasized ? FontWeight.w700 : FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
