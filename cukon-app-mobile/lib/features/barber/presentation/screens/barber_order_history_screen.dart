import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/network/dio_client.dart';
import '../../data/barber_repository.dart';

final barberRepositoryProvider = Provider<BarberRepository>((ref) {
  return BarberRepository(DioClient());
});

final barberOrderHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((
  ref,
) async {
  final repo = ref.watch(barberRepositoryProvider);
  return repo.getOrderHistory();
});

class BarberOrderHistoryScreen extends ConsumerWidget {
  const BarberOrderHistoryScreen({super.key});

  String _formatPrice(dynamic priceVal) {
    final num price = priceVal is num
        ? priceVal
        : (num.tryParse(priceVal?.toString() ?? '') ?? 0);
    final chars = price.toInt().toString().split('').reversed.toList();
    final b = StringBuffer('Rp ');
    for (var i = chars.length - 1; i >= 0; i--) {
      b.write(chars[i]);
      if (i > 0 && i % 3 == 0) b.write('.');
    }
    return b.toString();
  }

  String _formatDate(String dateString) {
    if (dateString.isEmpty) return '-';
    try {
      final date = DateTime.parse(dateString).toLocal();
      return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year} ${date.hour.toString().padLeft(2, '0')}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return dateString;
    }
  }

  String _statusLabel(String status) {
    return switch (status) {
      'completed' => 'Selesai',
      'canceled' || 'cancelled' => 'Dibatalkan',
      'in_progress' => 'Sedang Memangkas',
      'accepted' => 'Diterima',
      'on_the_way' => 'Menuju Lokasi',
      'pending' => 'Menunggu',
      _ => status,
    };
  }

  Color _statusColor(String status) {
    return switch (status) {
      'completed' => AppColors.statusSuccess,
      'canceled' || 'cancelled' => AppColors.statusDanger,
      'in_progress' => AppColors.statusProgress,
      'accepted' || 'on_the_way' => AppColors.statusSearching,
      _ => AppColors.gray500,
    };
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final historyAsync = ref.watch(barberOrderHistoryProvider);

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        title: const Text('Riwayat Pesanan'),
        backgroundColor: AppColors.white,
        elevation: 0,
      ),
      body: RefreshIndicator(
        color: AppColors.gold500,
        onRefresh: () async {
          return ref.refresh(barberOrderHistoryProvider);
        },
        child: historyAsync.when(
          data: (orders) {
            if (orders.isEmpty) {
              return ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  SizedBox(
                    height: MediaQuery.of(context).size.height * 0.7,
                    child: const Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            LucideIcons.history,
                            size: 64,
                            color: AppColors.gray400,
                          ),
                          SizedBox(height: 16),
                          Text(
                            'Belum ada riwayat pesanan.',
                            style: TextStyle(
                              color: AppColors.gray500,
                              fontSize: 16,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              );
            }
            return ListView.builder(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              itemCount: orders.length,
              itemBuilder: (context, index) {
                final order = orders[index];
                final status = order['status'] as String? ?? 'completed';
                final customerName = order['customer'] is Map
                    ? (order['customer']['name'] as String? ?? 'Pelanggan')
                    : 'Pelanggan';
                final totalPrice = _formatPrice(order['total_price']);
                final dateString = order['created_at'] as String? ?? '';
                final formattedDate = _formatDate(dateString);
                final statusColor = _statusColor(status);
                final statusLabel = _statusLabel(status);

                return Card(
                  margin: const EdgeInsets.only(bottom: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                    side: const BorderSide(color: AppColors.gray200),
                  ),
                  color: AppColors.white,
                  elevation: 0,
                  child: InkWell(
                    onTap: () {},
                    borderRadius: BorderRadius.circular(12),
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Pesanan #${order['id']}',
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.bold,
                                  color: AppColors.gray900,
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: statusColor.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Text(
                                  statusLabel,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: statusColor,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Row(
                            children: [
                              const Icon(
                                LucideIcons.user,
                                size: 16,
                                color: AppColors.gray500,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  customerName,
                                  style: const TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.gray900,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              const Icon(
                                LucideIcons.calendar,
                                size: 16,
                                color: AppColors.gray500,
                              ),
                              const SizedBox(width: 8),
                              Text(
                                formattedDate,
                                style: const TextStyle(
                                  fontSize: 13,
                                  color: AppColors.gray500,
                                ),
                              ),
                            ],
                          ),
                          const Divider(color: AppColors.gray200, height: 24),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Total Tarif',
                                style: TextStyle(
                                  fontSize: 13,
                                  color: AppColors.gray500,
                                ),
                              ),
                              Text(
                                totalPrice,
                                style: const TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.bold,
                                  color: AppColors.gold500,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            );
          },
          loading: () => const Center(
            child: CircularProgressIndicator(color: AppColors.gold500),
          ),
          error: (err, stack) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              SizedBox(
                height: MediaQuery.of(context).size.height * 0.7,
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(16.0),
                    child: Text(
                      'Gagal memuat riwayat: ${err.toString()}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.statusDanger),
                    ),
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
