import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../barber_dispatch_provider.dart';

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
  late String _status;

  @override
  void initState() {
    super.initState();
    _status = _orderData['status'] as String? ?? 'accepted';
  }

  Map<String, dynamic> get _orderData =>
      (ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>?) ??
      {};

  String get _address =>
      _orderData['address_detail'] as String? ?? 'Alamat tidak tersedia';
  int get _orderId => _orderData['id'] as int? ?? 0;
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

  String get _buttonLabel {
    return switch (_status) {
      'accepted' => 'Menuju Lokasi',
      'arrived' => 'Mulai Cukur',
      'on_the_way' => 'Mulai Cukur',
      'in_progress' => 'Selesaikan & Terima Pembayaran',
      _ => 'Lanjutkan',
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

  bool _isCancelling = false;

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
        ref.read(barberDispatchProvider.notifier).clearActiveOrder();
        Navigator.pushNamedAndRemoveUntil(
          context,
          '/dispatch',
          (route) => false,
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: AppColors.statusDanger,
          ),
        );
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
        setState(() => _status = _nextStatus);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _error = e.toString());
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(_error ?? 'Gagal'),
            backgroundColor: AppColors.statusDanger,
          ),
        );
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
      'accepted' => 'Order Diterima',
      'arrived' => 'Sampai di Lokasi',
      'on_the_way' => 'Menuju Lokasi',
      'in_progress' => 'Sedang Cukur',
      'completed' => 'Selesai',
      _ => _status,
    };
  }

  @override
  Widget build(BuildContext context) {
    if (_isCompleted) {
      final platformFee = _totalPrice * 0.20;
      final netBarber = _totalPrice - platformFee;

      return PopScope(
        canPop: true,
        child: Scaffold(
          backgroundColor: AppColors.gray50,
          appBar: AppBar(title: const Text('Ringkasan Order')),
          body: SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(
                    padding: const EdgeInsets.all(20),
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
                          LucideIcons.checkCircle,
                          size: 48,
                          color: AppColors.statusSuccess,
                        ),
                        SizedBox(height: 12),
                        Text(
                          'Pekerjaan Selesai!',
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.gray200),
                    ),
                    child: Column(
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Total Pendapatan',
                              style: TextStyle(color: AppColors.gray500),
                            ),
                            Text(
                              _formatPrice(_totalPrice),
                              style: const TextStyle(
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray900,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Potongan Platform (20%)',
                              style: TextStyle(color: AppColors.statusDanger),
                            ),
                            Text(
                              '-${_formatPrice(platformFee)}',
                              style: const TextStyle(
                                fontWeight: FontWeight.w600,
                                color: AppColors.statusDanger,
                              ),
                            ),
                          ],
                        ),
                        const Divider(height: 24),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Net Barber',
                              style: TextStyle(
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray900,
                              ),
                            ),
                            Text(
                              _formatPrice(netBarber),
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
                  const SizedBox(height: 12),
                  Text(
                    'Fee platform sebesar ${_formatPrice(platformFee)} telah dicatat sebagai tagihan ke dompet Anda.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.gray500,
                    ),
                  ),
                  const SizedBox(height: 32),
                  CukonButton(
                    label: 'Kembali ke Beranda',
                    onPressed: () {
                      ref
                          .read(barberDispatchProvider.notifier)
                          .clearActiveOrder();
                      Navigator.pushNamedAndRemoveUntil(
                        context,
                        '/dispatch',
                        (route) => false,
                      );
                    },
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
        appBar: AppBar(title: const Text('Pesanan Aktif')),
        body: Column(
          children: [
            SizedBox(
              height: 250,
              width: double.infinity,
              child: FlutterMap(
                mapController: _mapController,
                options: MapOptions(
                  initialCenter: const LatLng(-6.200000, 106.816666),
                  initialZoom: 15.0,
                ),
                children: [
                  TileLayer(
                    urlTemplate:
                        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                    userAgentPackageName: 'com.cukon.app',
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
                                            name as String,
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
                                    _formatPrice(
                                      item['price_at_order'] as num? ?? 0,
                                    ),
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
                      icon: LucideIcons.arrowRight,
                      onPressed: _handleUpdateStatus,
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Tekan tombol untuk update status ke langkah berikutnya.',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    if (_status == 'accepted' && !_isCancelling) ...[
                      const SizedBox(height: 12),
                      CukonButton(
                        label: 'Batalkan Pesanan',
                        variant: CukonButtonVariant.danger,
                        onPressed: _handleCancel,
                      ),
                    ],
                    if (_isCancelling) ...[
                      const SizedBox(height: 12),
                      const Center(
                        child: CircularProgressIndicator(
                          color: AppColors.gold500,
                        ),
                      ),
                    ],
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
