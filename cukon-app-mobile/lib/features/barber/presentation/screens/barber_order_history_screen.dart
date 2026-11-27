import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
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
  final results = await repo.getOrderHistory();
  return results
      .whereType<Map>()
      .map((order) => Map<String, dynamic>.from(order))
      .where((order) {
        final status = order['status']?.toString().toLowerCase().trim() ?? '';
        return status != 'searching';
      })
      .toList();
});

class BarberOrderHistoryScreen extends ConsumerStatefulWidget {
  const BarberOrderHistoryScreen({super.key});

  @override
  ConsumerState<BarberOrderHistoryScreen> createState() =>
      _BarberOrderHistoryScreenState();
}

class _BarberOrderHistoryScreenState
    extends ConsumerState<BarberOrderHistoryScreen>
    with WidgetsBindingObserver {
  String _selectedFilter = 'all';
  Timer? _silentSyncTimer;
  bool _isScreenActive = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _silentSyncTimer = Timer.periodic(const Duration(seconds: 10), (_) {
      if (mounted && _isScreenActive) {
        ref.invalidate(barberOrderHistoryProvider);
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _isScreenActive = state == AppLifecycleState.resumed;
    if (_isScreenActive) ref.invalidate(barberOrderHistoryProvider);
  }

  @override
  void dispose() {
    _silentSyncTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  static const _filters = [
    (key: 'all', label: 'Semua'),
    (key: 'completed', label: 'Selesai'),
    (key: 'cancelled', label: 'Dibatalkan'),
  ];

  String _formatPrice(dynamic priceValue) {
    final price = priceValue is num
        ? priceValue
        : num.tryParse(priceValue?.toString() ?? '') ?? 0;
    final digits = price.toInt().toString();
    final formatted = StringBuffer('Rp ');
    for (var index = 0; index < digits.length; index++) {
      formatted.write(digits[index]);
      final remaining = digits.length - index - 1;
      if (remaining > 0 && remaining % 3 == 0) formatted.write('.');
    }
    return formatted.toString();
  }

  String _formatDate(dynamic value) {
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
      _ => date.timeZoneName,
    };
    return '${date.day.toString().padLeft(2, '0')} '
        '${months[date.month - 1]} ${date.year} • '
        '${date.hour.toString().padLeft(2, '0')}:'
        '${date.minute.toString().padLeft(2, '0')} $timezone';
  }

  String _normalizedStatus(dynamic value) =>
      value?.toString().toLowerCase().trim() ?? '';

  String _statusLabel(String status) {
    return switch (_normalizedStatus(status)) {
      'completed' => 'Selesai',
      'canceled' || 'cancelled' => 'Dibatalkan',
      'in_progress' => 'Sedang Cukur',
      'arrived' => 'Sampai di Lokasi',
      'accepted' => 'Diterima',
      'on_the_way' => 'Menuju Lokasi',
      'searching' => 'Menunggu Diterima',
      'pending' => 'Menunggu',
      _ => status,
    };
  }

  Color _statusColor(String status) {
    return switch (_normalizedStatus(status)) {
      'completed' => AppColors.statusSuccess,
      'canceled' || 'cancelled' => AppColors.statusDanger,
      'in_progress' => AppColors.statusProgress,
      'accepted' || 'on_the_way' || 'arrived' => AppColors.gold600,
      'searching' => AppColors.gold500,
      _ => AppColors.gray500,
    };
  }

  bool _matchesFilter(dynamic order, String filterKey) {
    if (filterKey == 'all') return true;
    if (order is! Map) return false;
    final status = _normalizedStatus(order['status']);
    return switch (filterKey) {
      'completed' => status == 'completed',
      'cancelled' => status == 'canceled' || status == 'cancelled',
      _ => true,
    };
  }

  int _countForFilter(List<dynamic> orders, String filterKey) =>
      orders.where((order) => _matchesFilter(order, filterKey)).length;

  List<dynamic> _filterOrders(List<dynamic> orders) =>
      orders.where((order) => _matchesFilter(order, _selectedFilter)).toList();

  Widget _buildHeader() {
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 16, 16, 20),
      child: Row(
        children: [
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Riwayat Pesanan',
                  style: TextStyle(
                    color: AppColors.white,
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Pantau riwayat pencukuran & performa kerja Anda',
                  style: TextStyle(
                    color: Color(0xFFFFF7E6),
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
          Material(
            color: AppColors.white.withOpacity(0.18),
            shape: const CircleBorder(),
            child: InkWell(
              customBorder: const CircleBorder(),
              onTap: () => ref.refresh(barberOrderHistoryProvider),
              child: const Padding(
                padding: EdgeInsets.all(10),
                child: Icon(
                  LucideIcons.rotateCw,
                  color: AppColors.white,
                  size: 20,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChips(List<dynamic> orders) {
    return SizedBox(
      height: 58,
      child: ListView.separated(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
        scrollDirection: Axis.horizontal,
        itemCount: _filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final filter = _filters[index];
          final selected = _selectedFilter == filter.key;
          final count = _countForFilter(orders, filter.key);
          return Material(
            color: selected ? AppColors.charcoal950 : AppColors.white,
            borderRadius: BorderRadius.circular(20),
            child: InkWell(
              borderRadius: BorderRadius.circular(20),
              onTap: () => setState(() => _selectedFilter = filter.key),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: selected ? AppColors.charcoal950 : AppColors.gray200,
                  ),
                ),
                child: Row(
                  children: [
                    Text(
                      filter.label,
                      style: TextStyle(
                        color: selected ? AppColors.white : AppColors.gray700,
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: selected
                            ? AppColors.white.withOpacity(0.2)
                            : AppColors.gray100,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '$count',
                        style: TextStyle(
                          color: selected ? AppColors.white : AppColors.gray600,
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildEmptyState() {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 48),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 80,
                height: 80,
                decoration: BoxDecoration(
                  color: AppColors.gold50,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.gold100, width: 1.5),
                ),
                child: const Icon(
                  LucideIcons.clipboardList,
                  size: 36,
                  color: AppColors.gold500,
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Belum Ada Riwayat Pesanan',
                style: TextStyle(
                  color: AppColors.gray900,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 6),
              const Text(
                'Pesanan yang Anda selesaikan akan otomatis tercatat di sini.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: AppColors.gray500,
                  fontSize: 13,
                  height: 1.4,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildOrderCard(Map<String, dynamic> order) {
    final orderId = (order['id'] ?? 0).toString().padLeft(7, '0');
    final status = order['status']?.toString() ?? 'completed';
    final isActiveOrder = const {
      'accepted',
      'on_the_way',
      'in_progress',
    }.contains(status.toLowerCase().trim());
    final customer = order['customer'] is Map
        ? order['customer'] as Map
        : const {};
    final rawCustomerName = customer['name']?.toString().trim() ?? '';
    final customerName = rawCustomerName.isEmpty
        ? 'Pelanggan'
        : rawCustomerName;
    final customerInitial = customerName.substring(0, 1).toUpperCase();
    final rawCustomerPhoto = (customer['photo_url'] ??
            customer['photo'] ??
            customer['avatar'] ??
            customer['avatar_url'] ??
            customer['profile_photo_url'])
        ?.toString()
        .trim();
    final customerPhoto = (rawCustomerPhoto == null ||
            rawCustomerPhoto.isEmpty ||
            rawCustomerPhoto == 'null')
        ? null
        : rawCustomerPhoto;
    final address = order['address_detail']?.toString().trim() ?? '';
    final statusColor = _statusColor(status);
    final items = order['items'] is List ? order['items'] as List : const [];
    var serviceName = 'Layanan Cukur Cukon';
    if (items.isNotEmpty && items.first is Map) {
      final firstService = (items.first as Map)['service_name']?.toString();
      if (firstService != null && firstService.isNotEmpty) {
        serviceName = firstService;
        if (items.length > 1) {
          serviceName = '$serviceName (+${items.length - 1} lainnya)';
        }
      }
    }

    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        child: Ink(
          decoration: BoxDecoration(
            color: AppColors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.gold200),
            boxShadow: [
              BoxShadow(
                color: AppColors.charcoal950.withOpacity(0.035),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () {
              Navigator.pushNamed(
                context,
                '/barber-order-detail',
                arguments: order,
              );
            },
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Pesanan #$orderId',
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: AppColors.gray900,
                        ),
                      ),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: statusColor.withOpacity(0.1),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              _statusLabel(status),
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                                color: statusColor,
                              ),
                            ),
                          ),
                          const SizedBox(width: 4),
                          const Icon(
                            LucideIcons.chevronRight,
                            size: 16,
                            color: AppColors.gray400,
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      const Icon(
                        LucideIcons.calendar,
                        size: 12,
                        color: AppColors.gray400,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        _formatDate(order['created_at']),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.gray500,
                        ),
                      ),
                    ],
                  ),
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 10),
                    child: Divider(height: 1, color: AppColors.gray100),
                  ),
                  Row(
                    children: [
                      ClipOval(
                        child: Container(
                          width: 36,
                          height: 36,
                          decoration: BoxDecoration(
                            color: AppColors.gold100,
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: AppColors.gold300,
                              width: 0.8,
                            ),
                          ),
                          alignment: Alignment.center,
                          child: (customerPhoto != null && customerPhoto.isNotEmpty)
                              ? CachedNetworkImage(
                                  imageUrl: customerPhoto,
                                  width: 36,
                                  height: 36,
                                  fit: BoxFit.cover,
                                  placeholder: (_, _) => Center(
                                    child: Text(
                                      customerInitial,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.gold700,
                                      ),
                                    ),
                                  ),
                                  errorWidget: (_, _, _) => Center(
                                    child: Text(
                                      customerInitial,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.gold700,
                                      ),
                                    ),
                                  ),
                                )
                              : Text(
                                  customerInitial,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gold700,
                                  ),
                                ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              customerName,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gray900,
                              ),
                            ),
                            const SizedBox(height: 2),
                            const Text(
                              'Pelanggan Cukon',
                              style: TextStyle(
                                fontSize: 11,
                                color: AppColors.gray400,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      const Icon(
                        LucideIcons.scissors,
                        size: 13,
                        color: AppColors.gold500,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          serviceName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray800,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (address.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          LucideIcons.mapPin,
                          size: 13,
                          color: AppColors.gray400,
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            address,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppColors.gray500,
                              height: 1.3,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 10),
                    child: Divider(height: 1, color: AppColors.gray100),
                  ),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Expanded(
                        child: Text(
                          'Kas Tunai Diterima (Tunai/Cash)',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w500,
                            color: AppColors.gray600,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        _formatPrice(order['total_price']),
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: AppColors.gold700,
                        ),
                      ),
                    ],
                  ),
                  if (isActiveOrder) ...[
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () {
                          Navigator.pushNamed(
                            context,
                            '/barber-active-order',
                            arguments: order,
                          );
                        },
                        icon: const Icon(LucideIcons.play, size: 18),
                        label: const Text('Lanjutkan Eksekusi Pesanan'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.gold500,
                          foregroundColor: AppColors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                          elevation: 0,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final historyAsync = ref.watch(barberOrderHistoryProvider);
    final orders = historyAsync.asData?.value ?? const <dynamic>[];

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        body: Column(
          children: [
            Container(
              decoration: const BoxDecoration(
                gradient: AppColors.royalGoldGradient,
              ),
              child: SafeArea(
                bottom: false,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [_buildHeader(), _buildFilterChips(orders)],
                ),
              ),
            ),
            Expanded(
              child: historyAsync.when(
                skipLoadingOnRefresh: true,
                skipLoadingOnReload: true,
                data: (loadedOrders) {
                  final filteredOrders = _filterOrders(loadedOrders);
                  return RefreshIndicator(
                    color: AppColors.gold500,
                    onRefresh: () async {
                      ref.invalidate(barberOrderHistoryProvider);
                      await ref.read(barberOrderHistoryProvider.future);
                    },
                    child: filteredOrders.isEmpty
                        ? _buildEmptyState()
                        : ListView.builder(
                            physics: const AlwaysScrollableScrollPhysics(),
                            padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                            itemCount: filteredOrders.length,
                            itemBuilder: (context, index) {
                              final order = filteredOrders[index];
                              if (order is! Map) {
                                return const SizedBox.shrink();
                              }
                              return _buildOrderCard(
                                Map<String, dynamic>.from(order),
                              );
                            },
                          ),
                  );
                },
                loading: () => const Center(
                  child: CircularProgressIndicator(color: AppColors.gold500),
                ),
                error: (error, stackTrace) => Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          LucideIcons.wifiOff,
                          color: AppColors.statusDanger,
                          size: 36,
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'Gagal memuat riwayat: $error',
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: AppColors.statusDanger),
                        ),
                        const SizedBox(height: 12),
                        TextButton(
                          onPressed: () =>
                              ref.refresh(barberOrderHistoryProvider),
                          child: const Text('Coba Lagi'),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
