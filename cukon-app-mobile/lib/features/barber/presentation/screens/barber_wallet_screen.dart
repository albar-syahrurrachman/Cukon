import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../wallet_provider.dart';

class BarberWalletScreen extends ConsumerStatefulWidget {
  const BarberWalletScreen({super.key});

  @override
  ConsumerState<BarberWalletScreen> createState() => _BarberWalletScreenState();
}

class _BarberWalletScreenState extends ConsumerState<BarberWalletScreen>
    with WidgetsBindingObserver {
  Timer? _silentSyncTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    Future.microtask(() {
      ref.read(walletProvider.notifier).fetchWallet();
    });
    _silentSyncTimer = Timer.periodic(const Duration(seconds: 20), (_) {
      if (!mounted) return;
      ref.read(walletProvider.notifier).fetchWallet(silent: true);
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      ref.read(walletProvider.notifier).fetchWallet(silent: true);
    }
  }

  @override
  void dispose() {
    _silentSyncTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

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

  String _formatOrderId(dynamic id) {
    if (id == null) return '#0000000';
    final intId = id is int ? id : int.tryParse(id.toString()) ?? 0;
    return '#${intId.toString().padLeft(7, '0')}';
  }

  String _formatDateTime(dynamic value) {
    final raw = value?.toString().trim() ?? '';
    final parsed = DateTime.tryParse(raw);
    if (parsed == null) return raw.isEmpty ? '-' : raw;

    final date = parsed.toLocal();
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    final timezone = switch (date.timeZoneOffset.inHours) {
      7 => 'WIB',
      8 => 'WITA',
      9 => 'WIT',
      _ => 'WIB',
    };

    return '${date.day.toString().padLeft(2, '0')} ${months[date.month - 1]} ${date.year}, ${date.hour.toString().padLeft(2, '0')}:${date.minute.toString().padLeft(2, '0')} $timezone';
  }

  @override
  Widget build(BuildContext context) {
    final walletState = ref.watch(walletProvider);
    final walletData = walletState.walletData;

    if (walletState.isLoading) {
      return AnnotatedRegion<SystemUiOverlayStyle>(
        value: const SystemUiOverlayStyle(
          statusBarColor: Colors.transparent,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        child: const Center(
          child: CircularProgressIndicator(color: AppColors.gold500),
        ),
      );
    }

    if (walletState.error != null) {
      return AnnotatedRegion<SystemUiOverlayStyle>(
        value: const SystemUiOverlayStyle(
          statusBarColor: Colors.transparent,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        child: Center(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: AppColors.statusDanger.withValues(alpha: 0.10),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    LucideIcons.wifiOff,
                    size: 32,
                    color: AppColors.statusDanger,
                  ),
                ),
                const SizedBox(height: 16),
                const Text(
                  'Gagal memuat data',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  walletState.error!,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.gray500,
                  ),
                ),
                const SizedBox(height: 24),
                TextButton(
                  onPressed: () {
                    ref.read(walletProvider.notifier).fetchWallet();
                  },
                  child: const Text(
                    'Coba Lagi',
                    style: TextStyle(color: AppColors.gold500),
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    final outstandingVal = walletData?['outstanding_balance'];
    final balanceNum = (outstandingVal is num
        ? outstandingVal
        : (num.tryParse(outstandingVal?.toString() ?? '') ?? 0));
    final totalFeesVal = walletData?['total_fees'];
    final totalFees = (totalFeesVal is num
        ? totalFeesVal
        : (num.tryParse(totalFeesVal?.toString() ?? '') ?? 0));
    final totalSettledVal = walletData?['total_settled'];
    final totalSettled = (totalSettledVal is num
        ? totalSettledVal
        : (num.tryParse(totalSettledVal?.toString() ?? '') ?? 0));
    final rawFees = walletData?['platform_fees'];
    final platformFeesList = (rawFees is List)
        ? rawFees
        : (rawFees is Map
              ? (rawFees['data'] as List<dynamic>? ?? [])
              : <dynamic>[]);

    final isSettled = balanceNum <= 0;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        body: RefreshIndicator(
          color: AppColors.gold500,
          onRefresh: () async {
            await ref.read(walletProvider.notifier).fetchWallet();
          },
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              Container(
                decoration: const BoxDecoration(
                  gradient: AppColors.royalGoldGradient,
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(20, 16, 20, 46),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text(
                          'Setoran Kas Tunai',
                          style: TextStyle(
                            color: AppColors.white,
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        SizedBox(height: 7),
                        Text(
                          'Pantau penerimaan kas tunai & setoran platform',
                          style: TextStyle(
                            color: AppColors.white,
                            fontSize: 13,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              Transform.translate(
                offset: const Offset(0, -26),
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: Column(
                    children: [
                      // === OUTSTANDING BALANCE CARD ===
                      Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                          color: AppColors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.gray200,
                            width: 1,
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.charcoal950.withValues(
                                alpha: 0.06,
                              ),
                              blurRadius: 16,
                              offset: const Offset(0, 5),
                            ),
                          ],
                        ),
                        child: Column(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: AppColors.gold50,
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: const Icon(
                                LucideIcons.banknote,
                                size: 28,
                                color: AppColors.gold500,
                              ),
                            ),
                            const SizedBox(height: 16),
                            const Text(
                              'Total Kas Tunai Dipegang',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              _formatPrice(balanceNum),
                              style: const TextStyle(
                                fontSize: 28,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gray900,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: isSettled
                                    ? AppColors.statusSuccess.withValues(
                                        alpha: 0.10,
                                      )
                                    : AppColors.statusSearching.withValues(
                                        alpha: 0.10,
                                      ),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    isSettled
                                        ? LucideIcons.checkCircle
                                        : LucideIcons.clock,
                                    size: 12,
                                    color: isSettled
                                        ? AppColors.statusSuccess
                                        : AppColors.statusSearching,
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    isSettled
                                        ? 'Kas Bersih'
                                        : 'Perlu Disetor ke Kantor',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w600,
                                      color: isSettled
                                          ? AppColors.statusSuccess
                                          : AppColors.statusSearching,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),

                      // === RINGKASAN ===
                      Row(
                        children: [
                          Expanded(
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: AppColors.white,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(
                                  color: AppColors.gray200,
                                  width: 1,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Total Diterima Pelanggan',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    _formatPrice(totalFees),
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.gray900,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: AppColors.white,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(
                                  color: AppColors.gray200,
                                  width: 1,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Sudah Setor',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    _formatPrice(totalSettled),
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.statusSuccess,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // === RIWAYAT PENERIMAAN KAS TUNAI ===
                      Row(
                        children: [
                          Container(
                            width: 3,
                            height: 14,
                            decoration: BoxDecoration(
                              color: AppColors.gold500,
                              borderRadius: BorderRadius.circular(2),
                            ),
                          ),
                          const SizedBox(width: 8),
                          const Text(
                            'Riwayat Penerimaan Kas Tunai',
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: AppColors.gray900,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),

                      if (platformFeesList.isEmpty)
                        Container(
                          padding: const EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            color: AppColors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: AppColors.gray200,
                              width: 1,
                            ),
                          ),
                          child: const Center(
                            child: Text(
                              'Belum ada riwayat penerimaan kas',
                              style: TextStyle(
                                fontSize: 13,
                                color: AppColors.gray500,
                              ),
                            ),
                          ),
                        )
                      else
                        Container(
                          decoration: BoxDecoration(
                            color: AppColors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: AppColors.gray200,
                              width: 1,
                            ),
                          ),
                          child: ListView.separated(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            padding: EdgeInsets.zero,
                            itemCount: platformFeesList.length,
                            separatorBuilder: (_, _) => const Divider(
                              color: AppColors.gray200,
                              height: 1,
                              indent: 16,
                              endIndent: 16,
                            ),
                            itemBuilder: (context, index) {
                              final fee = platformFeesList[index];
                              final isSettledFee = fee['status'] == 'settled';
                              final rawFeeAmount = fee['fee_amount'];
                              final num feeAmountNum = (rawFeeAmount is num)
                                  ? rawFeeAmount
                                  : (num.tryParse(
                                          rawFeeAmount?.toString() ?? '',
                                        ) ??
                                        0);
                              final orderData = fee['order'];
                              final orderId =
                                  orderData?['id'] ?? fee['order_id'];
                              final timeStr = _formatDateTime(
                                fee['created_at'] ??
                                    orderData?['completed_at'] ??
                                    orderData?['created_at'],
                              );

                              return ListTile(
                                dense: true,
                                visualDensity: VisualDensity.compact,
                                contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 2,
                                ),
                                leading: Container(
                                  padding: const EdgeInsets.all(8),
                                  decoration: BoxDecoration(
                                    color: isSettledFee
                                        ? AppColors.statusSuccess.withValues(
                                            alpha: 0.10,
                                          )
                                        : AppColors.gold500.withValues(
                                            alpha: 0.12,
                                          ),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Icon(
                                    isSettledFee
                                        ? LucideIcons.checkCircle
                                        : LucideIcons.banknote,
                                    size: 16,
                                    color: isSettledFee
                                        ? AppColors.statusSuccess
                                        : AppColors.gold700,
                                  ),
                                ),
                                title: Text(
                                  'Kas Order ${_formatOrderId(orderId)}',
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.gray900,
                                  ),
                                ),
                                subtitle: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const SizedBox(height: 2),
                                    const Text(
                                      'Pembayaran Tunai',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w500,
                                        color: AppColors.gray600,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      timeStr,
                                      style: const TextStyle(
                                        fontSize: 11,
                                        color: AppColors.gray400,
                                      ),
                                    ),
                                  ],
                                ),
                                trailing: Text(
                                  _formatPrice(feeAmountNum),
                                  style: TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: isSettledFee
                                        ? AppColors.statusSuccess
                                        : AppColors.statusSearching,
                                  ),
                                ),
                              );
                            },
                          ),
                        ),

                      const SizedBox(height: 16),

                      // === INFO ===
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.gold300,
                            width: 1,
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(
                              LucideIcons.info,
                              size: 16,
                              color: AppColors.gold500,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'SOP Setoran Kas Kantor',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gold700,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'Semua uang tunai yang diterima langsung dari pelanggan merupakan kas milik perusahaan CUKON. '
                                    'Harap setorkan kas tunai ini ke kasir / kantor manajemen CUKON sesuai jadwal shift kerja Anda.',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gold700.withValues(
                                        alpha: 0.7,
                                      ),
                                      height: 1.4,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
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
