import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/review_bottom_sheet.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../order_provider.dart';

class CustomerOrderDetailScreen extends ConsumerStatefulWidget {
  const CustomerOrderDetailScreen({super.key, required this.order});

  final Map<String, dynamic> order;

  @override
  ConsumerState<CustomerOrderDetailScreen> createState() =>
      _CustomerOrderDetailScreenState();
}

class _CustomerOrderDetailScreenState
    extends ConsumerState<CustomerOrderDetailScreen>
    with WidgetsBindingObserver {
  late Map<String, dynamic> _order;
  bool _isLoading = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _order = Map<String, dynamic>.from(widget.order);
    final orderId = _order['id'] ?? _order['order_id'];
    if (orderId != null) {
      _loadOrder(orderId, showLoading: !_hasInitialOrderData);
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      final orderId = _order['id'] ?? _order['order_id'];
      if (orderId != null) {
        _loadOrder(orderId, showLoading: false);
      }
    }
  }

  bool get _hasInitialOrderData =>
      (_order['status']?.toString().trim().isNotEmpty ?? false) ||
      (_order['items'] is List && (_order['items'] as List).isNotEmpty);

  Future<void> _loadOrder(dynamic rawId, {bool showLoading = true}) async {
    final orderId = int.tryParse(rawId.toString());
    if (orderId == null || orderId <= 0) {
      setState(() {
        _isLoading = false;
        if (!_hasInitialOrderData) {
          _error = 'Nomor pesanan tidak valid.';
        }
      });
      return;
    }

    setState(() {
      _isLoading = showLoading;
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
        if (!_hasInitialOrderData) {
          _error = 'Gagal memuat detail pesanan. Silakan coba lagi.';
        }
      });
    }
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) {
      return Map<String, dynamic>.fromEntries(
        value.entries
            .where((entry) => entry.key is String)
            .map((entry) => MapEntry(entry.key as String, entry.value)),
      );
    }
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
      'arrived' => 'Sampai di Lokasi',
      'in_progress' => 'Sedang Cukur',
      'searching' || 'pending' => 'Menunggu Barber',
      _ => status.replaceAll('_', ' '),
    };
  }

  String _statusHeadline(String status) {
    return switch (status.toLowerCase().trim()) {
      'completed' => 'Pesanan Selesai',
      'canceled' || 'cancelled' => 'Pesanan Dibatalkan',
      'accepted' => 'Pesanan Diterima',
      'on_the_way' => 'Barber Menuju Lokasi',
      'arrived' => 'Barber Tiba di Lokasi',
      'in_progress' => 'Layanan Cukur Berlangsung',
      'searching' || 'pending' => 'Mencari Barber',
      _ => 'Status Pesanan ${_statusLabel(status)}',
    };
  }

  IconData _statusIcon(String status) {
    return switch (status.toLowerCase().trim()) {
      'completed' => LucideIcons.checkCircle2,
      'canceled' || 'cancelled' => LucideIcons.xCircle,
      'accepted' || 'on_the_way' || 'arrived' => LucideIcons.clock3,
      'in_progress' => LucideIcons.scissors,
      _ => LucideIcons.search,
    };
  }

  Color _statusTint(String status) {
    return switch (status.toLowerCase().trim()) {
      'completed' => AppColors.statusSuccess,
      'canceled' || 'cancelled' => AppColors.statusDanger,
      _ => AppColors.gold700,
    };
  }

  String _dateAndTime(dynamic value) {
    final raw = value?.toString().trim() ?? '';
    final parsed = DateTime.tryParse(raw);
    if (parsed == null) {
      return raw.isEmpty ? 'Tanggal tidak tersedia' : raw;
    }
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
    final monthName = date.month >= 1 && date.month <= 12
        ? months[date.month - 1]
        : '';
    final day = date.day.toString().padLeft(2, '0');
    final hour = date.hour.toString().padLeft(2, '0');
    final minute = date.minute.toString().padLeft(2, '0');
    final timezone = switch (date.timeZoneOffset.inHours) {
      7 => 'WIB',
      8 => 'WITA',
      9 => 'WIT',
      _ => date.timeZoneName,
    };
    return '$day $monthName ${date.year}, $hour:$minute ${timezone.trim()}'
        .trim();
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
    return _number(
      item['price_at_order'] ??
          item['price'] ??
          nested['price'] ??
          item['unit_price'],
    );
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
        for (var index = 0; index < items.length; index++) ...[
          if (index > 0)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Divider(height: 1, color: AppColors.gray100),
            ),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _itemName(items[index], product: product),
                      style: const TextStyle(
                        color: AppColors.gray900,
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      _itemSubtitle(items[index], product: product),
                      style: const TextStyle(
                        color: AppColors.gray500,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Text(
                _currency(_lineTotal(items[index], product: product)),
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

  String _itemSubtitle(Map<String, dynamic> item, {required bool product}) {
    final qty = _quantity(item);
    final unitPrice = _unitPrice(item, product: product);
    final String subtitle;

    if (!product) {
      if (qty <= 1) {
        subtitle = '1x Layanan Cukur';
      } else {
        subtitle = '$qty Orang · ${_currency(unitPrice)} / orang';
      }
    } else {
      if (qty <= 1) {
        subtitle = '1 pcs';
      } else {
        subtitle = '$qty pcs · ${_currency(unitPrice)} / pcs';
      }
    }

    return subtitle;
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
                fontSize: emphasized ? 16 : 12,
                fontWeight: emphasized ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ),
          Text(
            _currency(amount),
            style: TextStyle(
              color: emphasized ? AppColors.gold700 : AppColors.gray800,
              fontSize: emphasized ? 16 : 12,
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

  String _cancellationName() {
    return switch (_order['canceled_by']?.toString().toLowerCase().trim()) {
      'customer' => 'Dibatalkan oleh Pelanggan',
      'system' => 'Dibatalkan oleh Sistem',
      'admin' => 'Dibatalkan oleh Admin',
      _ => 'Dibatalkan',
    };
  }

  String? _barberPhone(Map<String, dynamic> barber) {
    final user = _asMap(barber['user']);
    for (final value in [
      barber['phone'],
      barber['phone_number'],
      user['phone'],
    ]) {
      final phone = value?.toString().trim();
      if (phone != null && phone.isNotEmpty) return phone;
    }
    return null;
  }

  Future<void> _contactBarber(String phone, String barberName) async {
    final digits = phone.replaceAll(RegExp(r'\D'), '');
    final internationalPhone = digits.startsWith('0')
        ? '62${digits.substring(1)}'
        : digits.startsWith('62')
        ? digits
        : digits.startsWith('8')
        ? '62$digits'
        : '';
    if (internationalPhone.isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Nomor WhatsApp barber tidak valid.',
      );
      return;
    }

    final orderId = _order['id'] ?? _order['order_id'] ?? '';
    final uri = Uri.https('wa.me', '/$internationalPhone', {
      'text':
          'Halo $barberName, saya pemesan Cukon #$orderId. Saya ingin menghubungi Anda terkait pesanan ini.',
    });
    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && mounted) {
        CukonNotification.showError(
          context,
          message: 'Tidak dapat membuka WhatsApp.',
        );
      }
    } catch (error) {
      debugPrint('Gagal membuka WhatsApp barber: $error');
      if (mounted) {
        CukonNotification.showError(
          context,
          message: 'Tidak dapat membuka WhatsApp.',
        );
      }
    }
  }

  Future<void> _showReview(String barberName, {String? barberPhoto}) async {
    final orderId = int.tryParse(
      (_order['id'] ?? _order['order_id']).toString(),
    );
    if (orderId == null) return;
    final result = await ReviewBottomSheet.show(
      context,
      orderId: orderId,
      barberName: barberName,
      barberPhoto: barberPhoto,
    );
    if (result == true && mounted) {
      setState(() => _order['is_reviewed'] = true);
    }
  }

  Widget _buildHeroCard(dynamic orderId, String status) {
    final tint = _statusTint(status);
    final displayId = orderId.toString().padLeft(7, '0');
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: tint.withValues(alpha: 0.18)),
        boxShadow: [
          BoxShadow(
            color: AppColors.charcoal950.withValues(alpha: 0.04),
            blurRadius: 18,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 56,
            height: 56,
            decoration: BoxDecoration(
              color: tint.withValues(alpha: 0.1),
              shape: BoxShape.circle,
            ),
            child: Icon(_statusIcon(status), color: tint, size: 30),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _statusHeadline(status),
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 18,
                    height: 1.2,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 7),
                Text(
                  'Pesanan #$displayId • ${_dateAndTime(_order['created_at'])}',
                  style: const TextStyle(
                    color: AppColors.gray600,
                    fontSize: 12,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBarberCard({
    required Map<String, dynamic> barber,
    required String barberName,
    required String status,
    required bool hasBarber,
    required bool isCanceled,
    required String? barberPhone,
  }) {
    final initial = barberName.trim().isNotEmpty
        ? barberName.trim().substring(0, 1).toUpperCase()
        : 'B';
    final photoUrl = barber['photo_url']?.toString() ??
        barber['profile_photo_url']?.toString() ??
        barber['avatar_url']?.toString() ??
        '';

    return _sectionCard(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: hasBarber ? AppColors.gold100 : AppColors.gray100,
            child: hasBarber
                ? ClipOval(
                    child: SizedBox(
                      width: 48,
                      height: 48,
                      child: photoUrl.trim().isNotEmpty
                          ? CachedNetworkImage(
                              imageUrl: photoUrl.trim(),
                              fit: BoxFit.cover,
                              placeholder: (_, _) => Center(
                                child: Text(
                                  initial,
                                  style: const TextStyle(
                                    color: AppColors.gold700,
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                              errorWidget: (_, _, _) => Center(
                                child: Text(
                                  initial,
                                  style: const TextStyle(
                                    color: AppColors.gold700,
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                            )
                          : Center(
                              child: Text(
                                initial,
                                style: const TextStyle(
                                  color: AppColors.gold700,
                                  fontSize: 16,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                    ),
                  )
                : Icon(
                    isCanceled ? LucideIcons.userX : LucideIcons.userRound,
                    color: AppColors.gray500,
                    size: 20,
                  ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  barberName,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 4),
                if (hasBarber)
                  const Row(
                    children: [
                      Icon(
                        LucideIcons.badgeCheck,
                        color: AppColors.statusSuccess,
                        size: 14,
                      ),
                      SizedBox(width: 4),
                      Text(
                        'Mitra Terverifikasi Cukon',
                        style: TextStyle(
                          color: AppColors.gray500,
                          fontSize: 11,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  )
                else
                  Text(
                    isCanceled
                        ? 'Belum ada barber yang ditugaskan'
                        : _barberStatus(barber, status),
                    style: const TextStyle(
                      color: AppColors.gray500,
                      fontSize: 11,
                    ),
                  ),
              ],
            ),
          ),
          if (barberPhone != null && barberPhone.trim().isNotEmpty) ...[
            const SizedBox(width: 8),
            Material(
              color: Colors.transparent,
              child: InkWell(
                onTap: () => _contactBarber(barberPhone, barberName),
                borderRadius: BorderRadius.circular(10),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFE8F5E9),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFF8FD3AA)),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        LucideIcons.messageCircle,
                        size: 14,
                        color: Color(0xFF168A4A),
                      ),
                      SizedBox(width: 4),
                      Text(
                        'WhatsApp',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF168A4A),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildReceipt({
    required List<Map<String, dynamic>> services,
    required List<Map<String, dynamic>> products,
    required num serviceSubtotal,
    required num productSubtotal,
    required num travelFee,
    required num total,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.gold200),
        boxShadow: [
          BoxShadow(
            color: AppColors.charcoal950.withValues(alpha: 0.035),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle('Rincian Pembayaran', LucideIcons.receiptText),
          const SizedBox(height: 18),
          _itemRows(services, product: false),
          if (products.isNotEmpty) ...[
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 14),
              child: Divider(height: 1, color: AppColors.gray100),
            ),
            _itemRows(products, product: true),
          ],
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 16),
            child: Divider(height: 1, color: AppColors.gray200),
          ),
          _amountRow('Subtotal Layanan', serviceSubtotal),
          if (products.isNotEmpty)
            _amountRow('Subtotal Produk', productSubtotal),
          _amountRow('Biaya Perjalanan (Ongkir)', travelFee),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Divider(height: 1, color: AppColors.gray300),
          ),
          _amountRow('Total Pembayaran (Tunai/Cash)', total, emphasized: true),
        ],
      ),
    );
  }

  Widget _buildLocationCard(String address) {
    return _sectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle('Alamat Lokasi Cukur', LucideIcons.mapPin),
          const SizedBox(height: 12),
          Text(
            address.isEmpty ? 'Alamat tidak tersedia.' : address,
            style: const TextStyle(
              color: AppColors.gray700,
              fontSize: 13,
              height: 1.5,
            ),
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 14),
            child: Divider(height: 1, color: AppColors.gray100),
          ),
          const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(LucideIcons.banknote, size: 16, color: AppColors.gold700),
              SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Metode Pembayaran: Bayar Tunai langsung ke barber setelah layanan selesai',
                  style: TextStyle(
                    color: AppColors.gray500,
                    fontSize: 11,
                    height: 1.45,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    try {
      return _buildOrderScreen(context);
    } catch (error, stackTrace) {
      debugPrint('Gagal merender detail pesanan: $error');
      debugPrintStack(stackTrace: stackTrace);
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
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(
                  LucideIcons.circleAlert,
                  color: AppColors.statusDanger,
                  size: 40,
                ),
                const SizedBox(height: 12),
                const Text(
                  'Detail pesanan belum dapat ditampilkan.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.gray700,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Silakan coba muat ulang pesanan.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppColors.gray500, fontSize: 12),
                ),
                const SizedBox(height: 12),
                TextButton(
                  onPressed: () {
                    final id = _order['id'] ?? _order['order_id'];
                    if (id != null) _loadOrder(id);
                  },
                  child: const Text('Coba Lagi'),
                ),
              ],
            ),
          ),
        ),
      );
    }
  }

  Widget _buildOrderScreen(BuildContext context) {
    final orderId = _order['id'] ?? _order['order_id'] ?? '';
    final status = _order['status']?.toString() ?? 'pending';
    final normalizedStatus = status.toLowerCase().trim();
    final isReviewed =
        _order['is_reviewed'] == true ||
        _order['is_reviewed'] == 1 ||
        _order['is_reviewed'] == 'true' ||
        _order['is_reviewed'] == '1';
    final barber = _asMap(_order['barber']);
    final hasBarber = barber['name']?.toString().trim().isNotEmpty == true;
    final isCanceled =
        normalizedStatus == 'canceled' || normalizedStatus == 'cancelled';
    final barberName = hasBarber
        ? barber['name'].toString().trim()
        : isCanceled
        ? _cancellationName()
        : 'Menunggu Konfirmasi Barber';
    final barberPhone = hasBarber ? _barberPhone(barber) : null;
    final services = _itemMaps(_order['items']);
    final products = _itemMaps(_order['products']);
    final serviceSubtotal = _firstAmount(_order, const [
      'service_price_subtotal',
      'service_subtotal',
      'services_subtotal',
      'subtotal_services',
    ], _itemsTotal(services, product: false));
    final productSubtotal = _firstAmount(_order, const [
      'product_price_subtotal',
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
        elevation: 0,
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
          : RefreshIndicator(
              color: AppColors.gold500,
              onRefresh: () async {
                if (orderId.toString().isNotEmpty) {
                  await _loadOrder(orderId, showLoading: false);
                }
              },
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 20),
              children: [
                _buildHeroCard(orderId, status),
                const SizedBox(height: 12),
                _buildBarberCard(
                  barber: barber,
                  barberName: barberName,
                  status: status,
                  hasBarber: hasBarber,
                  isCanceled: isCanceled,
                  barberPhone: barberPhone,
                ),
                const SizedBox(height: 12),
                _buildReceipt(
                  services: services,
                  products: products,
                  serviceSubtotal: serviceSubtotal,
                  productSubtotal: productSubtotal,
                  travelFee: travelFee,
                  total: total,
                ),
                const SizedBox(height: 12),
                _buildLocationCard(address),
                const SizedBox(height: 12),
              ],
              ),
            ),
      bottomNavigationBar: Container(
        padding: EdgeInsets.fromLTRB(16, 12, 16, 12),
        decoration: BoxDecoration(
          color: AppColors.white,
          boxShadow: [
            BoxShadow(
              color: AppColors.charcoal950.withValues(alpha: 0.08),
              blurRadius: 16,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SafeArea(
          top: false,
          child: Row(
            children: [
              Expanded(
                child: FilledButton(
                  onPressed: () =>
                      Navigator.pushNamed(context, '/select-services'),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.gold500,
                    foregroundColor: AppColors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    textStyle: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  child: const Text('Pesan Lagi'),
                ),
              ),
              if (isCompleted && !isReviewed) ...[
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _showReview(barberName, barberPhoto: barber['photo_url']?.toString() ?? barber['profile_photo_url']?.toString() ?? barber['avatar_url']?.toString()),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.gold700,
                      side: const BorderSide(color: AppColors.gold300),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 12,
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      textStyle: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    child: const Text(
                      'Beri Ulasan Layanan ⭐',
                      textAlign: TextAlign.center,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
