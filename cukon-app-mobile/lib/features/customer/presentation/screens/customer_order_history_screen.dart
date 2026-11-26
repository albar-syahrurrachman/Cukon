import 'package:cached_network_image/cached_network_image.dart';
import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/type_cast.dart';
import '../../../../shared/widgets/review_bottom_sheet.dart';
import '../order_provider.dart';

final customerOrderHistoryProvider = FutureProvider.autoDispose<List<dynamic>>((
  ref,
) async {
  final repo = ref.watch(orderRepositoryProvider);
  return repo.getOrderHistory();
});

class CustomerOrderHistoryScreen extends ConsumerStatefulWidget {
  const CustomerOrderHistoryScreen({super.key});

  @override
  ConsumerState<CustomerOrderHistoryScreen> createState() =>
      _CustomerOrderHistoryScreenState();
}

class _CustomerOrderHistoryScreenState
    extends ConsumerState<CustomerOrderHistoryScreen>
    with WidgetsBindingObserver {
  Timer? _silentSyncTimer;
  bool _isScreenActive = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _silentSyncTimer = Timer.periodic(const Duration(seconds: 15), (_) {
      if (mounted && _isScreenActive) {
        ref.invalidate(customerOrderHistoryProvider);
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _isScreenActive = state == AppLifecycleState.resumed;
    if (_isScreenActive) ref.invalidate(customerOrderHistoryProvider);
  }

  @override
  void dispose() {
    _silentSyncTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  static const _filters = [
    (key: 'all', label: 'Semua'),
    (key: 'in_progress', label: 'Berlangsung'),
    (key: 'completed', label: 'Selesai'),
    (key: 'cancelled', label: 'Dibatalkan'),
  ];

  String _selectedFilter = 'all';

  Map<String, dynamic> _asOrderMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);
    return <String, dynamic>{};
  }

  String _statusOf(Map<String, dynamic> order) {
    final status = order['status']?.toString().toLowerCase() ?? 'pending';
    return status == 'canceled' ? 'cancelled' : status;
  }

  bool _isInProgress(String status) =>
      status != 'completed' && status != 'cancelled';

  bool _matchesFilter(Map<String, dynamic> order) {
    final status = _statusOf(order);
    return switch (_selectedFilter) {
      'in_progress' => _isInProgress(status),
      'completed' => status == 'completed',
      'cancelled' => status == 'cancelled',
      _ => true,
    };
  }

  int _countForFilter(List<dynamic> orders, String filter) {
    return orders.where((value) {
      final status = _statusOf(_asOrderMap(value));
      return switch (filter) {
        'in_progress' => _isInProgress(status),
        'completed' => status == 'completed',
        'cancelled' => status == 'cancelled',
        _ => true,
      };
    }).length;
  }

  String _statusLabel(String status) {
    return switch (status) {
      'completed' => 'Selesai',
      'cancelled' => 'Dibatalkan',
      'in_progress' => 'Sedang Berlangsung',
      'accepted' => 'Diterima',
      'on_the_way' => 'Menuju Lokasi',
      'searching' || 'pending' => 'Menunggu Barber',
      _ => status.replaceAll('_', ' '),
    };
  }

  Color _statusColor(String status) {
    return switch (status) {
      'completed' => AppColors.statusSuccess,
      'cancelled' => AppColors.statusDanger,
      _ => AppColors.gold700,
    };
  }

  bool _isReviewed(Map<String, dynamic> order) {
    final value = order['is_reviewed'];
    return value == true || value == 1 || value == 'true' || value == '1';
  }

  String _barberName(Map<String, dynamic> order) {
    final barber = order['barber'];
    if (barber is Map) {
      final name = barber['name']?.toString().trim() ?? '';
      if (name.isNotEmpty) return name;
    }

    final status = _statusOf(order);
    if (status == 'cancelled') {
      final canceledBy = order['canceled_by']?.toString().toLowerCase() ?? '';
      if (canceledBy == 'customer') {
        return 'Dibatalkan oleh Pelanggan';
      } else if (canceledBy == 'system') {
        return 'Dibatalkan oleh Sistem (Kadaluarsa)';
      } else if (canceledBy == 'admin') {
        return 'Dibatalkan oleh Admin';
      }
      return 'Pesanan Dibatalkan (Belum Ada Barber)';
    }

    return 'Menunggu Penugasan Barber';
  }

  List<String> _serviceNames(Map<String, dynamic> order) {
    final names = <String>[];
    final items = order['items'];
    if (items is List) {
      for (final item in items) {
        if (item is! Map) continue;
        var name = item['service_name']?.toString().trim() ?? '';
        if (name.isEmpty && item['service'] is Map) {
          name = (item['service'] as Map)['name']?.toString().trim() ?? '';
        }
        if (name.isNotEmpty) names.add(name);
      }
    }

    final products = order['products'];
    if (products is List) {
      for (final product in products) {
        if (product is! Map) continue;
        var name = product['product_name']?.toString().trim() ?? '';
        if (name.isEmpty && product['product'] is Map) {
          name = (product['product'] as Map)['name']?.toString().trim() ?? '';
        }
        if (name.isEmpty) continue;
        final quantity = int.tryParse(product['qty']?.toString() ?? '') ?? 1;
        names.add('$name (x$quantity)');
      }
    }
    return names;
  }

  String _paymentMethod(Map<String, dynamic> order) {
    final method = order['payment_method']?.toString().toLowerCase() ?? '';
    return switch (method) {
      'cash' => 'Tunai/Cash',
      '' => 'Tunai/Cash',
      _ => method.replaceAll('_', ' '),
    };
  }

  String _formatDate(dynamic value) {
    final rawDate = value?.toString().trim() ?? '';
    final date = DateTime.tryParse(rawDate)?.toLocal();
    if (date == null) {
      return rawDate.isEmpty ? 'Tanggal tidak tersedia' : rawDate;
    }
    final day = date.day.toString().padLeft(2, '0');
    final month = date.month.toString().padLeft(2, '0');
    final hour = date.hour.toString().padLeft(2, '0');
    final minute = date.minute.toString().padLeft(2, '0');
    final tzName = date.timeZoneName.isNotEmpty ? ' ${date.timeZoneName}' : '';
    return '$day/$month/${date.year} • $hour:$minute$tzName';
  }

  String _formatCurrency(num amount) {
    final intValue = amount.toInt();
    final chars = intValue.toString().split('').reversed.toList();
    final buffer = StringBuffer('Rp ');
    for (var i = chars.length - 1; i >= 0; i--) {
      buffer.write(chars[i]);
      if (i > 0 && i % 3 == 0) buffer.write('.');
    }
    return buffer.toString();
  }

  num _totalPrice(Map<String, dynamic> order) {
    final value = order['total_price'] ?? order['total_amount'] ?? 0;
    if (value is num) return value;
    return num.tryParse(value.toString()) ?? 0;
  }

  Future<void> _refreshHistory() async {
    await ref.refresh(customerOrderHistoryProvider.future).then<void>((_) {});
  }

  void _openBooking() {
    Navigator.pushNamed(context, '/select-services');
  }

  Widget _buildHeader() {
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 18, 16, 18),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Riwayat Pesanan',
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w700,
                    color: AppColors.white,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Pantau status dan riwayat cukur Anda',
                  style: TextStyle(
                    fontSize: 12,
                    color: Colors.white.withValues(alpha: 0.85),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          IconButton(
            tooltip: 'Muat ulang riwayat',
            onPressed: _refreshHistory,
            style: IconButton.styleFrom(
              backgroundColor: AppColors.white.withValues(alpha: 0.2),
              foregroundColor: AppColors.white,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
                side: BorderSide(
                  color: AppColors.white.withValues(alpha: 0.45),
                ),
              ),
            ),
            icon: const Icon(LucideIcons.rotateCw, size: 18),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChips(List<dynamic> orders) {
    return SizedBox(
      height: 66,
      child: ListView.separated(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        scrollDirection: Axis.horizontal,
        itemCount: _filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final filter = _filters[index];
          final isSelected = _selectedFilter == filter.key;
          final count = _countForFilter(orders, filter.key);
          return Material(
            color: isSelected
                ? AppColors.charcoal950
                : AppColors.white.withValues(alpha: 0.92),
            borderRadius: BorderRadius.circular(24),
            child: InkWell(
              borderRadius: BorderRadius.circular(24),
              onTap: () => setState(() => _selectedFilter = filter.key),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(
                    color: isSelected ? AppColors.charcoal950 : AppColors.white,
                  ),
                ),
                child: Row(
                  children: [
                    Text(
                      filter.label,
                      style: TextStyle(
                        color: isSelected ? AppColors.white : AppColors.gray700,
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(width: 7),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? AppColors.white.withValues(alpha: 0.2)
                            : AppColors.gray100,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '$count',
                        style: TextStyle(
                          color: isSelected
                              ? AppColors.white
                              : AppColors.gray600,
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
    final title = switch (_selectedFilter) {
      'in_progress' => 'Tidak Ada Pesanan Berlangsung',
      'completed' => 'Belum Ada Pesanan Selesai',
      'cancelled' => 'Belum Ada Pesanan Dibatalkan',
      _ => 'Belum Ada Riwayat Pesanan',
    };
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 24),
      children: [
        SizedBox(
          height: 400,
          child: Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 90,
                  height: 90,
                  decoration: BoxDecoration(
                    color: AppColors.gold50,
                    shape: BoxShape.circle,
                    border: Border.all(color: AppColors.gold100, width: 1.5),
                  ),
                  child: const Icon(
                    LucideIcons.clipboardList,
                    size: 40,
                    color: AppColors.gold500,
                  ),
                ),
                const SizedBox(height: 20),
                Text(
                  title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Pesan barber profesional sekarang dan nikmati layanan '
                  'potong rambut premium langsung di rumahmu!',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.gray600,
                    fontSize: 13,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 20),
                FilledButton.icon(
                  onPressed: _openBooking,
                  icon: const Icon(LucideIcons.scissors, size: 18),
                  label: const Text('Pesan Barber Sekarang'),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.gold500,
                    foregroundColor: AppColors.white,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 18,
                      vertical: 13,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    textStyle: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildOrderCard(Map<String, dynamic> order) {
    final status = _statusOf(order);
    final isCompleted = status == 'completed';
    final isCancelled = status == 'cancelled';
    final isReviewed = _isReviewed(order);
    final orderId = order['id'];
    final barberName = _barberName(order);
    final statusColor = _statusColor(status);
    final serviceNames = _serviceNames(order);
    final date = _formatDate(order['created_at']);
    final total = _formatCurrency(_totalPrice(order));
    final address = order['address_detail']?.toString().trim() ?? '';
    final barber = order['barber'];
    final hasAssignedBarber =
        barber is Map &&
        (barber['name']?.toString().trim().isNotEmpty ?? false);
    final barberInitial = hasAssignedBarber
        ? barberName.trim().substring(0, 1).toUpperCase()
        : '';
    final barberPhoto = (barber is Map)
        ? (barber['photo_url']?.toString() ??
            barber['profile_photo_url']?.toString() ??
            barber['avatar_url']?.toString())
        : null;

    return InkWell(
      onTap: () => Navigator.pushNamed(
        context,
        '/customer-order-detail',
        arguments: order,
      ),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.gold200),
          boxShadow: [
            BoxShadow(
              color: AppColors.charcoal950.withValues(alpha: 0.05),
              blurRadius: 12,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Pesanan #${orderId.toString().padLeft(7, '0')}',
                          style: const TextStyle(
                            color: AppColors.charcoal950,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            const Icon(
                              LucideIcons.calendarDays,
                              size: 13,
                              color: AppColors.gray500,
                            ),
                            const SizedBox(width: 5),
                            Flexible(
                              child: Text(
                                date,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: AppColors.gray600,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      _statusLabel(status),
                      style: TextStyle(
                        color: status == 'completed'
                            ? AppColors.statusSuccess
                            : status == 'cancelled'
                            ? AppColors.statusDanger
                            : AppColors.gold700,
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
              ),
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 14),
                child: Divider(height: 1, color: AppColors.gray100),
              ),
              Row(
                children: [
                  Container(
                    width: 38,
                    height: 38,
                    decoration: BoxDecoration(
                      color: isCancelled && !hasAssignedBarber
                          ? AppColors.gray100
                          : AppColors.gold50,
                      shape: BoxShape.circle,
                    ),
                    child: Center(
                      child: isCancelled && !hasAssignedBarber
                          ? const Icon(
                              LucideIcons.userX,
                              size: 16,
                              color: AppColors.gray500,
                            )
                          : ClipOval(
                              child: SizedBox(
                                width: 38,
                                height: 38,
                                child: (barberPhoto != null && barberPhoto.trim().isNotEmpty)
                                    ? CachedNetworkImage(
                                        imageUrl: barberPhoto.trim(),
                                        fit: BoxFit.cover,
                                        placeholder: (_, _) => Center(
                                          child: Text(
                                            barberInitial,
                                            style: const TextStyle(
                                              color: AppColors.gold700,
                                              fontSize: 16,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ),
                                        errorWidget: (_, _, _) => Center(
                                          child: Text(
                                            barberInitial,
                                            style: const TextStyle(
                                              color: AppColors.gold700,
                                              fontSize: 16,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ),
                                      )
                                    : Center(
                                        child: Text(
                                          barberInitial,
                                          style: const TextStyle(
                                            color: AppColors.gold700,
                                            fontSize: 16,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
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
                          isCancelled && !hasAssignedBarber
                              ? 'Status Barber'
                              : 'Barber',
                          style: const TextStyle(
                            color: AppColors.gray500,
                            fontSize: 11,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          barberName,
                          style: const TextStyle(
                            color: AppColors.gray900,
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    LucideIcons.scissors,
                    size: 16,
                    color: AppColors.gold500,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            serviceNames.isEmpty
                                ? 'Layanan belum tersedia'
                                : serviceNames.first,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              color: AppColors.gray700,
                              fontSize: 12,
                              height: 1.4,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                        if (serviceNames.length > 1) ...[
                          const SizedBox(width: 8),
                          Container(
                            decoration: BoxDecoration(
                              color: AppColors.gold50,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: InkWell(
                              onTap: () => Navigator.pushNamed(
                                context,
                                '/customer-order-detail',
                                arguments: order,
                              ),
                              borderRadius: BorderRadius.circular(12),
                              child: Padding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                child: Text(
                                  '+${serviceNames.length - 1} lainnya >',
                                  style: const TextStyle(
                                    color: AppColors.gold700,
                                    fontSize: 10,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    LucideIcons.mapPin,
                    size: 15,
                    color: AppColors.gray500,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      address.isEmpty ? 'Alamat tidak tersedia' : address,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: AppColors.gray600,
                        fontSize: 12,
                        height: 1.35,
                      ),
                    ),
                  ),
                ],
              ),
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Divider(height: 1, color: AppColors.gray100),
              ),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Total Pembayaran (${_paymentMethod(order)})',
                        style: const TextStyle(
                          color: AppColors.gray500,
                          fontSize: 11,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        total,
                        style: const TextStyle(
                          color: AppColors.charcoal950,
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                  if (isCompleted && isReviewed)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.statusSuccess.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Text(
                        'Sudah Diulas',
                        style: TextStyle(
                          color: AppColors.statusSuccess,
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              _buildOrderActions(
                orderId: orderId,
                barberName: barberName,
                barberPhoto: barberPhoto,
                isCompleted: isCompleted,
                isCancelled: isCancelled,
                isReviewed: isReviewed,
                order: order,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOrderActions({
    required dynamic orderId,
    required String barberName,
    String? barberPhoto,
    required bool isCompleted,
    required bool isCancelled,
    required bool isReviewed,
    required Map<String, dynamic> order,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (!isCompleted && !isCancelled) ...[
          FilledButton.icon(
            onPressed: () => Navigator.pushNamed(
              context,
              '/order-tracking',
              arguments: {'order_id': orderId.toString()},
            ),
            icon: const Icon(LucideIcons.mapPin, size: 16),
            label: const Text('Lacak Barber'),
            style: _primaryButtonStyle(),
          ),
          const SizedBox(height: 8),
        ],
        if (isCompleted && !isReviewed) ...[
          FilledButton.icon(
            onPressed: () async {
              final result = await ReviewBottomSheet.show(
                context,
                orderId: asInt(orderId),
                barberName: barberName,
                barberPhoto: barberPhoto,
              );
              if (result == true) {
                ref.invalidate(customerOrderHistoryProvider);
              }
            },
            icon: const Icon(LucideIcons.star, size: 16),
            label: const Text('Beri Ulasan ⭐'),
            style: _primaryButtonStyle(),
          ),
          const SizedBox(height: 8),
        ],
        Row(
          children: [
            Expanded(child: _detailButton(order: order)),
            const SizedBox(width: 10),
            Expanded(child: _reorderButton()),
          ],
        ),
      ],
    );
  }

  Widget _detailButton({required Map<String, dynamic> order}) {
    return OutlinedButton(
      onPressed: () => Navigator.pushNamed(
        context,
        '/customer-order-detail',
        arguments: order,
      ),
      style: OutlinedButton.styleFrom(
        foregroundColor: AppColors.charcoal950,
        backgroundColor: AppColors.white,
        side: const BorderSide(color: AppColors.gray300, width: 1.2),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        textStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
      ),
      child: const Text('Lihat Detail'),
    );
  }

  ButtonStyle _primaryButtonStyle() {
    return FilledButton.styleFrom(
      backgroundColor: AppColors.gold500,
      foregroundColor: AppColors.white,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      textStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
    );
  }

  Widget _reorderButton() {
    return FilledButton(
      onPressed: _openBooking,
      style: FilledButton.styleFrom(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        textStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
      ),
      child: const Text('Pesan Lagi'),
    );
  }

  Widget _buildHistoryContent(AsyncValue<List<dynamic>> historyAsync) {
    return historyAsync.when(
      skipLoadingOnRefresh: true,
      skipLoadingOnReload: true,
      data: (orders) {
        final filteredOrders = orders
            .map(_asOrderMap)
            .where(_matchesFilter)
            .toList();
        if (filteredOrders.isEmpty) return _buildEmptyState();

        return ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          itemCount: filteredOrders.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (context, index) {
            try {
              return _buildOrderCard(filteredOrders[index]);
            } catch (error, stackTrace) {
              debugPrint('Gagal menampilkan kartu riwayat pesanan: $error');
              debugPrintStack(stackTrace: stackTrace);
              return Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.gray200),
                ),
                child: const Text(
                  'Detail pesanan tidak dapat ditampilkan.',
                  style: TextStyle(color: AppColors.gray600, fontSize: 13),
                ),
              );
            }
          },
        );
      },
      loading: () => ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: const [
          SizedBox(
            height: 280,
            child: Center(
              child: CircularProgressIndicator(color: AppColors.gold500),
            ),
          ),
        ],
      ),
      error: (error, _) => ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(24),
        children: [
          SizedBox(
            height: 300,
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    LucideIcons.wifiOff,
                    size: 38,
                    color: AppColors.statusDanger,
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Gagal memuat riwayat',
                    style: TextStyle(
                      color: AppColors.gray900,
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: AppColors.statusDanger,
                      fontSize: 12,
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextButton(
                    onPressed: _refreshHistory,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final historyAsync = ref.watch(customerOrderHistoryProvider);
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
              child: RefreshIndicator(
                color: AppColors.gold500,
                onRefresh: _refreshHistory,
                child: _buildHistoryContent(historyAsync),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
