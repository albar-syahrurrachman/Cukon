import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../barber_dispatch_provider.dart';
import '../wallet_provider.dart';
import 'barber_order_history_screen.dart' show barberOrderHistoryProvider;

class BarberActiveOrderScreen extends ConsumerStatefulWidget {
  const BarberActiveOrderScreen({super.key});

  @override
  ConsumerState<BarberActiveOrderScreen> createState() =>
      _BarberActiveOrderScreenState();
}

class _BarberActiveOrderScreenState
    extends ConsumerState<BarberActiveOrderScreen> {
  bool _isLoading = false;
  String? _error;
  final MapController _mapController = MapController();
  String? _statusOverride;

  String get _status =>
      _statusOverride ?? (_orderData['status'] as String? ?? 'accepted');

  Map<String, dynamic> get _orderData =>
      (ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>?) ??
      {};

  String get _address =>
      _orderData['address_detail'] as String? ?? 'Alamat tidak tersedia';
  int get _orderId {
    final id = _orderData['id'];
    return id is num ? id.toInt() : (int.tryParse(id?.toString() ?? '') ?? 0);
  }

  Map<String, dynamic> get _customerData =>
      _orderData['customer'] is Map<String, dynamic>
      ? _orderData['customer'] as Map<String, dynamic>
      : {};
  String get _customerName {
    final name = _customerData['name']?.toString().trim() ?? '';
    return name.isEmpty ? 'Pelanggan Cukon' : name;
  }

  String get _customerPhone => _customerData['phone']?.toString() ?? '';
  String _formatCustomerPhone(String phone) {
    final trimmedPhone = phone.trim();
    if (trimmedPhone.startsWith('+62')) {
      return '0${trimmedPhone.substring(3)}';
    }
    if (trimmedPhone.startsWith('62')) {
      return '0${trimmedPhone.substring(2)}';
    }
    return trimmedPhone;
  }

  LatLng? get _customerLocation {
    final latitude = _orderData['address_lat'];
    final longitude = _orderData['address_lng'];
    final lat = latitude is num
        ? latitude.toDouble()
        : double.tryParse(latitude?.toString() ?? '');
    final lng = longitude is num
        ? longitude.toDouble()
        : double.tryParse(longitude?.toString() ?? '');
    if (lat == null ||
        lng == null ||
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180) {
      return null;
    }
    return LatLng(lat, lng);
  }

  List<Map<String, dynamic>> get _items =>
      (_orderData['items'] as List?)
          ?.whereType<Map<String, dynamic>>()
          .toList() ??
      [];
  double get _totalPrice {
    final val = _orderData['total_price'];
    return (val is num
            ? val.toDouble()
            : double.tryParse(val?.toString() ?? '')) ??
        0.0;
  }

  double get _travelFee {
    final val = _orderData['travel_fee'];
    return (val is num
            ? val.toDouble()
            : double.tryParse(val?.toString() ?? '')) ??
        0.0;
  }

  String get _buttonLabel {
    return switch (_status) {
      'accepted' => 'Menuju Lokasi Pelanggan',
      'arrived' || 'on_the_way' => 'Mulai Cukur',
      'in_progress' => 'Selesai & Terima Pembayaran Tunai',
      _ => 'Lanjutkan',
    };
  }

  IconData get _buttonIcon {
    return switch (_status) {
      'accepted' => LucideIcons.navigation,
      'arrived' || 'on_the_way' => LucideIcons.scissors,
      'in_progress' => LucideIcons.banknote,
      _ => LucideIcons.arrowRight,
    };
  }

  String get _nextStatus {
    return switch (_status) {
      'accepted' => 'on_the_way',
      'arrived' => 'in_progress',
      'on_the_way' => 'in_progress',
      'in_progress' => 'completed',
      _ => '',
    };
  }

  bool get _isCompleted => _status == 'completed';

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

  String? _cleanPhoneNumber(String phone) {
    var digits = phone.replaceAll(RegExp(r'\D'), '');
    if (digits.startsWith('0')) {
      digits = '62${digits.substring(1)}';
    } else if (digits.startsWith('8')) {
      digits = '62$digits';
    }
    return digits.length >= 8 ? digits : null;
  }

  Future<void> _openWhatsApp() async {
    final phone = _cleanPhoneNumber(_customerPhone);
    if (phone == null) {
      _showActionError('Nomor WhatsApp pelanggan tidak valid.');
      return;
    }

    final uri = Uri.https('wa.me', '/$phone', {
      'text':
          'Halo $_customerName, saya barber CUKON sedang menuju lokasi Anda.',
    });
    await _launchExternalUri(uri, 'Tidak dapat membuka WhatsApp.');
  }

  Future<void> _openCustomerRoute() async {
    final location = _customerLocation;
    if (location == null) {
      _showActionError('Koordinat lokasi pelanggan tidak tersedia.');
      return;
    }

    final uri = Uri.https('www.google.com', '/maps/search/', {
      'api': '1',
      'query': '${location.latitude},${location.longitude}',
    });
    await _launchExternalUri(uri, 'Tidak dapat membuka peta rute.');
  }

  Future<void> _launchExternalUri(Uri uri, String errorMessage) async {
    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched) _showActionError(errorMessage);
    } catch (error) {
      debugPrint('Gagal membuka tautan pesanan: $error');
      _showActionError(errorMessage);
    }
  }

  void _showActionError(String message) {
    if (!mounted) return;
    CukonNotification.showError(context, message: message);
  }

  void _returnToHome() {
    ref.read(barberDispatchProvider.notifier).clearActiveOrder();
    ref.invalidate(walletProvider);
    ref.invalidate(barberOrderHistoryProvider);
    Navigator.of(context).popUntil((route) => route.isFirst);
  }

  bool _isCancelling = false;

  AppBar _buildAppBar() {
    return AppBar(
      backgroundColor: AppColors.gold500,
      foregroundColor: AppColors.white,
      systemOverlayStyle: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      title: Text(
        'Pesanan #${_orderId.toString().padLeft(7, '0')}',
        style: const TextStyle(
          color: AppColors.white,
          fontWeight: FontWeight.w700,
        ),
      ),
      actions: _isCompleted || _status != 'accepted'
          ? null
          : [
              if (_isCancelling)
                const Padding(
                  padding: EdgeInsets.all(16),
                  child: SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.white,
                    ),
                  ),
                )
              else
                PopupMenuButton<String>(
                  icon: const Icon(LucideIcons.ellipsis),
                  onSelected: (value) {
                    if (value == 'emergency_cancel') _handleCancel();
                  },
                  itemBuilder: (context) => [
                    PopupMenuItem(
                      value: 'emergency_cancel',
                      child: Text(
                        'Batalkan Pesanan Darurat',
                        style: TextStyle(color: AppColors.statusDanger),
                      ),
                    ),
                  ],
                ),
            ],
    );
  }

  Future<void> _handleCancel() async {
    final reason = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Batalkan Pesanan'),
        content: const Text('Yakin ingin membatalkan pesanan ini?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Tidak'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, 'Dibatalkan oleh barber'),
            style: TextButton.styleFrom(
              foregroundColor: AppColors.statusDanger,
            ),
            child: const Text('Ya, Batalkan'),
          ),
        ],
      ),
    );

    if (reason == null) return;
    await _performCancel(reason);
  }

  Future<void> _performCancel(String reason) async {
    setState(() => _isCancelling = true);
    try {
      final repo = ref.read(barberRepositoryProvider);
      await repo.cancelOrder(_orderId, reason);
      if (mounted) {
        _returnToHome();
      }
    } catch (e) {
      if (mounted) {
        CukonNotification.showError(context, message: e.toString());
      }
    } finally {
      if (mounted) setState(() => _isCancelling = false);
    }
  }

  Future<void> _confirmExit() async {
    final action = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Batalkan Pesanan?'),
        content: const Text(
          'Pesanan masih berjalan. Apakah Anda yakin ingin membatalkan pesanan ini?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Tetap di Halaman'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, 'cancel'),
            style: TextButton.styleFrom(
              foregroundColor: AppColors.statusDanger,
            ),
            child: const Text('Batalkan Pesanan'),
          ),
        ],
      ),
    );

    if (action == 'cancel') await _performCancel('Dibatalkan oleh barber');
  }

  Future<void> _handleUpdateStatus() async {
    if (_nextStatus.isEmpty || _isLoading) return;

    setState(() => _isLoading = true);
    _error = null;

    try {
      final repo = ref.read(barberRepositoryProvider);
      await repo.updateOrderStatus(
        _orderId,
        _nextStatus,
        sopAgreed: _nextStatus == 'on_the_way',
      );

      if (mounted) {
        setState(() => _statusOverride = _nextStatus);
        CukonNotification.showSuccess(
          context,
          message: 'Status pesanan berhasil diperbarui.',
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _error = e.toString());
        CukonNotification.showError(context, message: _error);
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Color get _statusColor {
    return switch (_status) {
      'accepted' => AppColors.statusProgress,
      'arrived' => AppColors.statusSearching,
      'on_the_way' => AppColors.statusSearching,
      'in_progress' => AppColors.gold500,
      'completed' => AppColors.statusSuccess,
      _ => AppColors.gray500,
    };
  }

  String get _statusLabel {
    return switch (_status) {
      'accepted' => 'Pesanan Diterima',
      'arrived' => 'Sampai di Lokasi',
      'on_the_way' => 'Menuju Lokasi',
      'in_progress' => 'Sedang Cukur',
      'completed' => 'Selesai',
      _ => _status,
    };
  }

  Widget _buildCustomerCard() {
    final locationAvailable = _customerLocation != null;
    final phoneAvailable = _cleanPhoneNumber(_customerPhone) != null;
    final initial = _customerName.substring(0, 1).toUpperCase();

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Pelanggan',
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppColors.gold500,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: AppColors.gold50,
                child: Text(
                  initial,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gold700,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _customerName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: AppColors.gray900,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      _customerPhone.trim().isEmpty
                          ? 'Pelanggan Cukon'
                          : _formatCustomerPhone(_customerPhone),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.gray500,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: CukonButton(
                  label: 'WhatsApp',
                  icon: LucideIcons.messageSquare,
                  customBackgroundColor: const Color(0xFF25D366),
                  customForegroundColor: AppColors.white,
                  onPressed: phoneAvailable ? _openWhatsApp : null,
                ),
              ),
              if (locationAvailable) ...[
                const SizedBox(width: 8),
                Expanded(
                  child: CukonButton(
                    label: 'Buka Rute',
                    icon: LucideIcons.navigation,
                    onPressed: _openCustomerRoute,
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_isCompleted) {
      return PopScope(
        canPop: true,
        child: Scaffold(
          backgroundColor: AppColors.gray50,
          appBar: _buildAppBar(),
          body: SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 20,
                      vertical: 24,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.statusSuccess.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: AppColors.statusSuccess.withValues(alpha: 0.2),
                      ),
                    ),
                    child: const Column(
                      children: [
                        Icon(
                          LucideIcons.checkCircle2,
                          size: 48,
                          color: AppColors.statusSuccess,
                        ),
                        SizedBox(height: 12),
                        Text(
                          'Layanan Cukur Selesai!',
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),
                  Container(
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: AppColors.gold200),
                      boxShadow: [
                        BoxShadow(
                          color: AppColors.charcoal950.withValues(alpha: 0.04),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Rincian Pembayaran',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'Uang Tunai Diterima',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.gray500,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _formatPrice(_totalPrice),
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w800,
                            color: AppColors.gold700,
                          ),
                        ),
                        const Divider(height: 24),
                        const Text(
                          'Metode Pembayaran',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.gray500,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Tunai (Cash)',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Status Pembukuan',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.gray500,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Masuk ke Setoran Kas',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray900,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.gold50,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.gold300),
                    ),
                    child: const Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          LucideIcons.info,
                          size: 18,
                          color: AppColors.gold700,
                        ),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Uang tunai ini sudah otomatis tercatat di menu Setoran Kas Anda. Silakan setorkan ke kantor sesuai jadwal.',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                              color: AppColors.gold700,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  CukonButton(
                    label: 'Kembali ke Beranda',
                    icon: LucideIcons.home,
                    onPressed: _returnToHome,
                  ),
                ],
              ),
            ),
          ),
        ),
      );
    }

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) _confirmExit();
      },
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: _buildAppBar(),
        body: Column(
          children: [
            SizedBox(
              height: 250,
              width: double.infinity,
              child: FlutterMap(
                mapController: _mapController,
                options: MapOptions(
                  initialCenter:
                      _customerLocation ?? const LatLng(-7.1352, 108.2831),
                  initialZoom: 15.0,
                ),
                children: [
                  TileLayer(
                    urlTemplate:
                        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                    userAgentPackageName: 'com.cukon.app',
                  ),
                  if (_customerLocation != null)
                    MarkerLayer(
                      markers: [
                        Marker(
                          point: _customerLocation!,
                          width: 44,
                          height: 44,
                          child: Container(
                            decoration: BoxDecoration(
                              color: AppColors.gold500,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: AppColors.white,
                                width: 2,
                              ),
                              boxShadow: const [
                                BoxShadow(
                                  color: Colors.black26,
                                  blurRadius: 6,
                                  offset: Offset(0, 2),
                                ),
                              ],
                            ),
                            child: const Icon(
                              LucideIcons.mapPin,
                              color: AppColors.white,
                              size: 24,
                            ),
                          ),
                        ),
                      ],
                    ),
                ],
              ),
            ),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _PulsingStatusBadge(
                      label: _statusLabel,
                      color: _statusColor,
                    ),
                    _buildCustomerCard(),
                    const SizedBox(height: 12),
                    Container(
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.gray200, width: 1),
                      ),
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Row(
                            children: [
                              Icon(
                                Icons.location_on_outlined,
                                size: 16,
                                color: AppColors.gray500,
                              ),
                              SizedBox(width: 4),
                              Text(
                                'Alamat',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gold500,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Text(
                            _address,
                            style: const TextStyle(
                              fontSize: 14,
                              color: AppColors.gray900,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Container(
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.gray200, width: 1),
                      ),
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Detail Pesanan',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: AppColors.gold500,
                            ),
                          ),
                          const SizedBox(height: 8),
                          ..._items.map((item) {
                            final name =
                                item['service_name'] ??
                                item['product_name'] ??
                                item['name'] ??
                                'Item';
                            final isProduct =
                                item['type'] == 'product' ||
                                item['product_id'] != null ||
                                item['product_name'] != null;
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 4),
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Row(
                                      children: [
                                        if (isProduct)
                                          const Padding(
                                            padding: EdgeInsets.only(right: 6),
                                            child: Icon(
                                              LucideIcons.package,
                                              size: 14,
                                              color: AppColors.gold500,
                                            ),
                                          ),
                                        Expanded(
                                          child: Text(
                                            name.toString(),
                                            style: const TextStyle(
                                              fontSize: 14,
                                              color: AppColors.gray900,
                                            ),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Text(
                                    _formatPrice(item['price_at_order']),
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gray900,
                                    ),
                                  ),
                                ],
                              ),
                            );
                          }),
                          if (_travelFee > 0)
                            Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  const Text(
                                    'Biaya Perjalanan (Ongkir)',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: AppColors.gray600,
                                    ),
                                  ),
                                  Text(
                                    _formatPrice(_travelFee),
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gray900,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          const Divider(color: AppColors.gray200),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Total',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gray900,
                                ),
                              ),
                              Text(
                                _formatPrice(_totalPrice),
                                style: const TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gold700,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    Builder(
                      builder: (context) {
                        final hasProducts = _items.any(
                          (i) =>
                              i['type'] == 'product' ||
                              i['product_id'] != null ||
                              i['product_name'] != null,
                        );
                        if (hasProducts) {
                          return Container(
                            margin: const EdgeInsets.only(top: 12),
                            padding: const EdgeInsets.all(16),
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
                                  LucideIcons.alertCircle,
                                  size: 20,
                                  color: AppColors.gold700,
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Text(
                                        'Checklist Bawaan Produk',
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.gold700,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      const Text(
                                        'Pesanan ini memiliki barang e-commerce. Wajib pastikan Anda membawa barang fisik tersebut ke lokasi pelanggan!',
                                        style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w500,
                                          color: AppColors.gold700,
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
                        return const SizedBox.shrink();
                      },
                    ),
                    const SizedBox(height: 24),
                    CukonButton(
                      label: _buttonLabel,
                      isLoading: _isLoading,
                      icon: _buttonIcon,
                      onPressed: _handleUpdateStatus,
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Tekan tombol untuk update status ke langkah berikutnya.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PulsingDot extends StatefulWidget {
  final Color color;
  final double size;

  const _PulsingDot({required this.color, this.size = 10.0});

  @override
  State<_PulsingDot> createState() => _PulsingDotState();
}

class _PulsingDotState extends State<_PulsingDot>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _animation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 300),
    )..repeat(reverse: true);
    _animation = Tween<double>(
      begin: 0.6,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: _animation,
      child: FadeTransition(
        opacity: _animation,
        child: Container(
          width: widget.size,
          height: widget.size,
          decoration: BoxDecoration(
            color: widget.color,
            shape: BoxShape.circle,
            boxShadow: [
              BoxShadow(
                color: widget.color.withValues(alpha: 0.5),
                blurRadius: 6,
                spreadRadius: 1,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PulsingStatusBadge extends StatefulWidget {
  final String label;
  final Color color;

  const _PulsingStatusBadge({required this.label, required this.color});

  @override
  State<_PulsingStatusBadge> createState() => _PulsingStatusBadgeState();
}

class _PulsingStatusBadgeState extends State<_PulsingStatusBadge>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _animation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 300),
    )..repeat(reverse: true);
    _animation = Tween<double>(
      begin: 0.97,
      end: 1.02,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: _animation,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 16),
        margin: const EdgeInsets.only(bottom: 16),
        decoration: BoxDecoration(
          color: widget.color.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: widget.color.withValues(alpha: 0.3),
            width: 1,
          ),
          boxShadow: [
            BoxShadow(
              color: widget.color.withValues(alpha: 0.15),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          children: [
            _PulsingDot(color: widget.color, size: 8),
            const SizedBox(width: 8),
            Text(
              widget.label,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: widget.color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
