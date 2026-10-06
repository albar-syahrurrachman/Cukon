import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../loyalty_provider.dart';

class CustomerLoyaltyScreen extends ConsumerStatefulWidget {
  const CustomerLoyaltyScreen({super.key});

  @override
  ConsumerState<CustomerLoyaltyScreen> createState() =>
      _CustomerLoyaltyScreenState();
}

class _CustomerLoyaltyScreenState extends ConsumerState<CustomerLoyaltyScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(loyaltyProvider.notifier).fetchLoyalty();
    });
  }

  String _formatNumber(num value) {
    final chars = value.toInt().toString().split('').reversed.toList();
    final b = StringBuffer();
    for (var i = chars.length - 1; i >= 0; i--) {
      b.write(chars[i]);
      if (i > 0 && i % 3 == 0) b.write('.');
    }
    return b.toString();
  }

  String _formatDate(String dateString) {
    try {
      final date = DateTime.parse(dateString).toLocal();
      return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year} ${date.hour.toString().padLeft(2, '0')}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return dateString;
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(loyaltyProvider);

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(title: const Text('Poin Loyalitas')),
      body: state.isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppColors.gold500),
            )
          : state.error != null
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(
                    LucideIcons.alertTriangle,
                    size: 48,
                    color: AppColors.statusDanger,
                  ),
                  const SizedBox(height: 16),
                  Text(
                    'Gagal memuat data',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    state.error!,
                    style: const TextStyle(color: AppColors.gray500),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: () {
                      ref.read(loyaltyProvider.notifier).fetchLoyalty();
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.gold500,
                      foregroundColor: AppColors.white,
                    ),
                    child: const Text('Coba Lagi'),
                  ),
                ],
              ),
            )
          : SafeArea(
              child: RefreshIndicator(
                onRefresh: () =>
                    ref.read(loyaltyProvider.notifier).fetchLoyalty(),
                color: AppColors.gold500,
                child: ListView(
                  padding: const EdgeInsets.all(24),
                  children: [
                    // === BALANCE CARD ===
                    Container(
                      padding: const EdgeInsets.all(24),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                          color: AppColors.gold500,
                          width: 1.5,
                        ),
                        boxShadow: const [
                          BoxShadow(
                            color: Color(0x05000000),
                            blurRadius: 10,
                            offset: Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: AppColors.gold50,
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(
                              LucideIcons.star,
                              size: 32,
                              color: AppColors.gold500,
                            ),
                          ),
                          const SizedBox(height: 16),
                          const Text(
                            'Saldo Poin Anda',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w500,
                              color: AppColors.gray500,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            _formatNumber(state.balance),
                            style: const TextStyle(
                              fontSize: 32,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gold700,
                            ),
                          ),
                          const SizedBox(height: 16),
                          const Text(
                            'Setiap 1 Poin bernilai Rp 100 untuk diskon transaksi',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 12,
                              color: AppColors.gray400,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 32),

                    // === HISTORY LIST ===
                    const Text(
                      'Riwayat Poin',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppColors.gray900,
                      ),
                    ),
                    const SizedBox(height: 16),
                    if (state.history.isEmpty)
                      Container(
                        padding: const EdgeInsets.all(32),
                        decoration: BoxDecoration(
                          color: AppColors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.gray200,
                            width: 1,
                          ),
                        ),
                        child: const Column(
                          children: [
                            Icon(
                              LucideIcons.history,
                              size: 32,
                              color: AppColors.gray400,
                            ),
                            SizedBox(height: 16),
                            Text(
                              'Belum Ada Riwayat',
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray900,
                              ),
                            ),
                            SizedBox(height: 4),
                            Text(
                              'Transaksi dan dapatkan poin loyalitas.',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 12,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                        ),
                      )
                    else
                      ...state.history.map((item) {
                        final type = item['type'] as String? ?? 'earn';
                        final isEarn = type == 'earn';
                        final points = item['points'] as int? ?? 0;
                        final desc =
                            item['description'] as String? ?? 'Transaksi';
                        final date = item['created_at'] as String? ?? '';

                        return Container(
                          margin: const EdgeInsets.only(bottom: 12),
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: AppColors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: AppColors.gray200,
                              width: 1,
                            ),
                          ),
                          child: Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: isEarn
                                      ? AppColors.statusSuccess.withValues(
                                          alpha: 0.1,
                                        )
                                      : AppColors.statusDanger.withValues(
                                          alpha: 0.1,
                                        ),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(
                                  isEarn
                                      ? LucideIcons.arrowDownLeft
                                      : LucideIcons.arrowUpRight,
                                  size: 20,
                                  color: isEarn
                                      ? AppColors.statusSuccess
                                      : AppColors.statusDanger,
                                ),
                              ),
                              const SizedBox(width: 16),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      desc,
                                      style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.gray900,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      _formatDate(date),
                                      style: const TextStyle(
                                        fontSize: 12,
                                        color: AppColors.gray400,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 12),
                              Text(
                                '${isEarn ? '+' : '-'}$points',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700,
                                  color: isEarn
                                      ? AppColors.statusSuccess
                                      : AppColors.gray900,
                                ),
                              ),
                            ],
                          ),
                        );
                      }),
                  ],
                ),
              ),
            ),
    );
  }
}
