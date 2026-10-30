import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/review_bottom_sheet.dart';
import '../order_provider.dart';

class CustomerOrderDetailScreen extends ConsumerStatefulWidget {
  const CustomerOrderDetailScreen({super.key, required this.order});

  final Map<String, dynamic> order;

  @override
  ConsumerState<CustomerOrderDetailScreen> createState() =>
      _CustomerOrderDetailScreenState();
}

class _CustomerOrderDetailScreenState
    extends ConsumerState<CustomerOrderDetailScreen> {
  late Map<String, dynamic> _order;
  bool _isLoading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _order = Map<String, dynamic>.from(widget.order);
    final orderId =
        _order['order_id'] ?? (_order.length == 1 ? _order['id'] : null);
    if (orderId != null) {
      _loadOrder(orderId);
    }
  }

  Future<void> _loadOrder(dynamic rawId) async {
    final orderId = int.tryParse(rawId.toString());
    if (orderId == null || orderId <= 0) {
      setState(() {
        _isLoading = false;
        _error = 'Nomor pesanan tidak valid.';
      });
      return;
    }

    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final order = await ref.read(orderRepositoryProvider).getOrder(orderId);
      if (!mounted) return;
      setState(() {
        _order = order;
        _isLoading = false;
      });
    } catch (error) {
      debugPrint('Gagal memuat detail pesanan: $error');
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = 'Gagal memuat detail pesanan. Silakan coba lagi.';
      });
    }
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);
    return <String, dynamic>{};
  }

  num _number(dynamic value) {
    if (value is num) return value;
    return num.tryParse(value?.toString().replaceAll(',', '') ?? '') ?? 0;
  }

  num _firstAmount(Map<String, dynamic> map, List<String> keys, num fallback) {
    for (final key in keys) {
      if (map[key] != null) return _number(map[key]);
    }
    return fallback;
  }

  String _currency(num amount) {
    final chars = amount.toInt().abs().toString().split('').reversed.toList();
    final buffer = StringBuffer(amount < 0 ? '-Rp ' : 'Rp ');
    for (var index = chars.length - 1; index >= 0; index--) {
      buffer.write(chars[index]);
      if (index > 0 && index % 3 == 0) buffer.write('.');
    }
    return buffer.toString();
  }

  String _statusLabel(String status) {
    return switch (status.toLowerCase().trim()) {
      'completed' => 'Selesai',
      'canceled' || 'cancelled' => 'Dibatalkan',
      'accepted' => 'Diterima',
      'on_the_way' => 'Menuju Lokasi',
      'searching' || 'pending' => 'Menunggu Barber',
      _ => status.replaceAll('_', ' '),
    };
  }

  Color _statusColor(String status) {
    return switch (status.toLowerCase().trim()) {
      'completed' => AppColors.statusSuccess,
      'canceled' || 'cancelled' => AppColors.statusDanger,
      _ => AppColors.gold700,
    };
  }

  String _dateAndTime(dynamic value) {
    final parsed = DateTime.tryParse(value?.toString() ?? '');
    if (parsed == null) return 'Tanggal tidak tersedia';
    final date = parsed.toLocal();
    final day = date.day.toString().padLeft(2, '0');
    final month = date.month.toString().padLeft(2, '0');
    final hour = date.hour.toString().padLeft(2, '0');
    final minute = date.minute.toString().padLeft(2, '0');
    final timezone = switch (date.timeZoneOffset.inHours) {
      7 => 'WIB',
      8 => 'WITA',
      9 => 'WIT',
      _ => date.timeZoneName,
    };
    return '$day/$month/${date.year} • $hour:$minute'
        '${timezone.isEmpty ? '' : ' $timezone'}';
  }

  List<dynamic> _listOf(dynamic value) => value is List ? value : const [];

  String _itemName(Map<String, dynamic> item, {required bool product}) {
    final nested = _asMap(product ? item['product'] : item['service']);
    final name = item[product ? 'product_name' : 'service_name']?.toString();
    return (name?.trim().isNotEmpty ?? false)
        ? name!.trim()
        : nested['name']?.toString().trim().isNotEmpty == true
        ? nested['name'].toString().trim()
        : product
        ? 'Produk'
        : 'Layanan';
  }

  int _quantity(Map<String, dynamic> item) {
    final raw = item['qty'] ?? item['quantity'] ?? item['selected_qty'];
    return int.tryParse(raw?.toString() ?? '') ?? 1;
  }

  num _unitPrice(Map<String, dynamic> item, {required bool product}) {
    final nested = _asMap(product ? item['product'] : item['service']);
    return _number(item['unit_price'] ?? item['price'] ?? nested['price']);
  }

  num _lineTotal(Map<String, dynamic> item, {required bool product}) {
    final total = item['line_total'] ?? item['subtotal'] ?? item['total_price'];
    if (total != null) return _number(total);
    return _unitPrice(item, product: product) * _quantity(item);
  }

  List<Map<String, dynamic>> _itemMaps(dynamic value) {
    return _listOf(value).whereType<Map>().map(_asMap).toList();
  }

  num _itemsTotal(List<Map<String, dynamic>> items, {required bool product}) {
    return items.fold<num>(
      0,
      (total, item) => total + _lineTotal(item, product: product),
    );
  }

  Widget _sectionCard({required Widget child}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      child: child,
    );
  }

  Widget _sectionTitle(String title, IconData icon) {
    return Row(
      children: [
        Icon(icon, size: 18, color: AppColors.gold500),
        const SizedBox(width: 8),
        Text(
          title,
          style: const TextStyle(
            color: AppColors.gray900,
            fontSize: 15,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  Widget _itemRows(List<Map<String, dynamic>> items, {required bool product}) {
    if (items.isEmpty) {
      return Padding(
        padding: const EdgeInsets.only(top: 12),
        child: Text(
          product ? 'Tidak ada produk.' : 'Tidak ada rincian layanan.',
          style: const TextStyle(color: AppColors.gray500, fontSize: 13),
        ),
      );
    }

    return Column(
      children: [
        for (final item in items) ...[
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _itemName(item, product: product),
                      style: const TextStyle(
                        color: AppColors.gray900,
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${_currency(_unitPrice(item, product: product))} × ${_quantity(item)}',
                      style: const TextStyle(
                        color: AppColors.gray500,
                        fontSize: 11,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Text(
                _currency(_lineTotal(item, product: product)),
                style: const TextStyle(
                  color: AppColors.gray900,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _amountRow(String label, num amount, {bool emphasized = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: emphasized ? AppColors.gray900 : AppColors.gray600,
                fontSize: emphasized ? 14 : 12,
                fontWeight: emphasized ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ),
          Text(
            _currency(amount),
            style: TextStyle(
              color: emphasized ? AppColors.gold700 : AppColors.gray800,
              fontSize: emphasized ? 14 : 12,
              fontWeight: emphasized ? FontWeight.w800 : FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  String _barberStatus(Map<String, dynamic> barber, String status) {
    final value = barber['status']?.toString().trim();
    return value?.isNotEmpty == true
        ? _statusLabel(value!)
        : _statusLabel(status);
  }

  Future<void> _showReview(String barberName) async {
    final orderId = int.tryParse(
      (_order['id'] ?? _order['order_id']).toString(),
    );
    if (orderId == null) return;
    final result = await ReviewBottomSheet.show(
      context,
      orderId: orderId,
      barberName: barberName,
    );
    if (result == true && mounted) {
      setState(() => _order['is_reviewed'] = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final orderId = _order['id'] ?? _order['order_id'] ?? '';
    final status = _order['status']?.toString() ?? 'pending';
    final normalizedStatus = status.toLowerCase().trim();
    final isReviewed =
        _order['is_reviewed'] == true ||
        _order['is_reviewed'] == 1 ||
        _order['is_reviewed'] == 'true' ||
        _order['is_reviewed'] == '1';
    final barber = _asMap(_order['barber']);
    final barberName = barber['name']?.toString().trim().isNotEmpty == true
        ? barber['name'].toString().trim()
        : 'Menunggu Konfirmasi Barber';
    final barberInitial = barberName == 'Menunggu Konfirmasi Barber'
        ? '?'
        : barberName.substring(0, 1).toUpperCase();
    final services = _itemMaps(_order['items']);
    final products = _itemMaps(_order['products']);
    final serviceSubtotal = _firstAmount(_order, const [
      'service_subtotal',
      'services_subtotal',
      'subtotal_services',
    ], _itemsTotal(services, product: false));
    final productSubtotal = _firstAmount(_order, const [
      'product_subtotal',
      'products_subtotal',
      'subtotal_products',
    ], _itemsTotal(products, product: true));
    final travelFee = _firstAmount(_order, const [
      'travel_fee',
      'delivery_fee',
    ], 0);
    final total = _firstAmount(_order, const [
      'total_price',
      'total_amount',
    ], serviceSubtotal + productSubtotal + travelFee);
    final address =
        _order['address_detail']?.toString().trim() ??
        _asMap(_order['address'])['detail']?.toString().trim() ??
        '';
    final isCompleted = normalizedStatus == 'completed';

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text(
          'Detail Pesanan',
          style: TextStyle(
            color: AppColors.white,
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppColors.gold500),
            )
          : _error != null
          ? Center(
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
                      _error!,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.statusDanger),
                    ),
                    const SizedBox(height: 12),
                    if (orderId.toString().isNotEmpty)
                      TextButton(
                        onPressed: () => _loadOrder(orderId),
                        child: const Text('Coba Lagi'),
                      ),
                  ],
                ),
              ),
            )
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _sectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Pesanan #${orderId.toString().padLeft(7, '0')}',
                        style: const TextStyle(
                          color: AppColors.gray900,
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 6,
                            ),
                            decoration: BoxDecoration(
                              color: _statusColor(
                                status,
                              ).withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Text(
                              _statusLabel(status),
                              style: TextStyle(
                                color: _statusColor(status),
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                          const Spacer(),
                          const Icon(
                            LucideIcons.calendarDays,
                            size: 15,
                            color: AppColors.gray500,
                          ),
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              _dateAndTime(_order['created_at']),
                              textAlign: TextAlign.end,
                              style: const TextStyle(
                                color: AppColors.gray600,
                                fontSize: 11,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                _sectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _sectionTitle('Barber', LucideIcons.userRound),
                      const SizedBox(height: 14),
                      Row(
                        children: [
                          CircleAvatar(
                            radius: 25,
                            backgroundColor: AppColors.gold100,
                            child: Text(
                              barberInitial,
                              style: const TextStyle(
                                color: AppColors.gold700,
                                fontSize: 18,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Text(
                              barberName,
                              style: const TextStyle(
                                color: AppColors.gray900,
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                          Text(
                            _barberStatus(barber, status),
                            style: TextStyle(
                              color: _statusColor(status),
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                _sectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _sectionTitle('Rincian Item', LucideIcons.scissors),
                      const SizedBox(height: 4),
                      _itemRows(services, product: false),
                      if (products.isNotEmpty) ...[
                        const Padding(
                          padding: EdgeInsets.symmetric(vertical: 14),
                          child: Divider(height: 1, color: AppColors.gray100),
                        ),
                        const Text(
                          'Produk',
                          style: TextStyle(
                            color: AppColors.gray700,
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        _itemRows(products, product: true),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                _sectionCard(
                  child: Column(
                    children: [
                      _sectionTitle(
                        'Rincian Pembayaran',
                        LucideIcons.receiptText,
                      ),
                      const SizedBox(height: 10),
                      _amountRow('Subtotal Layanan', serviceSubtotal),
                      _amountRow('Subtotal Produk', productSubtotal),
                      _amountRow('Biaya Perjalanan', travelFee),
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 6),
                        child: Divider(height: 1, color: AppColors.gray200),
                      ),
                      _amountRow(
                        'Total Pembayaran Tunai/Cash',
                        total,
                        emphasized: true,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                _sectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _sectionTitle('Alamat Pemesan', LucideIcons.mapPin),
                      const SizedBox(height: 10),
                      Text(
                        address.isEmpty ? 'Alamat tidak tersedia.' : address,
                        style: const TextStyle(
                          color: AppColors.gray700,
                          fontSize: 13,
                          height: 1.5,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () =>
                            Navigator.pushNamed(context, '/select-services'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.gold700,
                          side: const BorderSide(color: AppColors.gold300),
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text('Pesan Lagi'),
                      ),
                    ),
                    if (isCompleted && !isReviewed) ...[
                      const SizedBox(width: 10),
                      Expanded(
                        child: FilledButton(
                          onPressed: () => _showReview(barberName),
                          style: FilledButton.styleFrom(
                            backgroundColor: AppColors.gold500,
                            foregroundColor: AppColors.white,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: const Text('Beri Ulasan'),
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 24),
              ],
            ),
    );
  }
}
