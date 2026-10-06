import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/websocket_provider.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/review_bottom_sheet.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../order_provider.dart';

class OrderTrackingScreen extends ConsumerStatefulWidget {
  const OrderTrackingScreen({super.key});

  @override
  ConsumerState<OrderTrackingScreen> createState() =>
      _OrderTrackingScreenState();
}

class _OrderTrackingScreenState extends ConsumerState<OrderTrackingScreen> {
  String _status = 'searching';
  String? _barberName;
  bool _isCancelling = false;
  bool _isReviewed = false;
  bool _wsError = false;
  LatLng? _barberLocation;
  final MapController _mapController = MapController();

  String get _orderId {
    final args =
        ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>?;
    return args?['order_id']?.toString() ?? '';
  }

  bool get _canCancel =>
      _status == 'searching' ||
      _status == 'accepted' ||
      _status == 'on_the_way';

  @override
  void initState() {
    super.initState();
    _connectWs();
  }

  Future<void> _connectWs() async {
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId == 0) return;
    final authState = ref.read(authProvider);
    if (authState is AuthSuccess) {
      final ws = ref.read(webSocketServiceProvider);
      try {
        if (!ws.isConnected) {
          await ws.connect(token: authState.token, appKey: 'reverb-dev-key');
        }
        if (!ws.isConnected) {
          if (mounted) setState(() => _wsError = true);
          return;
        }
        ws.listenOrder(orderId, (data) {
          final d = data as Map<String, dynamic>;
          if (mounted) {
            setState(() {
              _status = d['status'] as String? ?? _status;
              _barberName = d['barber_name'] as String? ?? _barberName;
              if (d['is_reviewed'] == true) {
                _isReviewed = true;
              }
            });
          }
        });
        ws.listenBarberLocation(orderId, (data) {
          final d = data as Map<String, dynamic>;
          if (mounted) {
            setState(() {
              final lat = double.tryParse(d['latitude']?.toString() ?? '');
              final lng = double.tryParse(d['longitude']?.toString() ?? '');
              if (lat != null && lng != null) {
                _barberLocation = LatLng(lat, lng);
                _mapController.move(_barberLocation!, 15.0);
              }
            });
          }
        });
      } catch (_) {
        if (mounted) setState(() => _wsError = true);
      }
    }
  }

  @override
  void dispose() {
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId != 0) {
      ref.read(webSocketServiceProvider).leaveOrder(orderId);
    }
    super.dispose();
  }

  Future<void> _handleCancel() async {
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId == 0) return;
    if (_status == 'on_the_way') {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          title: const Row(
            children: [
              Icon(
                LucideIcons.alertTriangle,
                size: 20,
                color: AppColors.statusDanger,
              ),
              SizedBox(width: 8),
              Text(
                'Biaya Pembatalan',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
            ],
          ),
          content: const Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Barber sudah dalam perjalanan menuju lokasi Anda.',
                style: TextStyle(fontSize: 14, color: AppColors.gray900),
              ),
              SizedBox(height: 12),
              Text(
                'Pembatalan akan dikenakan biaya sebesar biaya perjalanan (travel fee) yang akan tertagih di pesanan berikutnya.',
                style: TextStyle(
                  fontSize: 13,
                  color: AppColors.gray500,
                  height: 1.4,
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text(
                'Batal',
                style: TextStyle(color: AppColors.gray500),
              ),
            ),
            TextButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text(
                'Ya, Batalkan',
                style: TextStyle(
                  color: AppColors.statusDanger,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
      );
      if (confirmed != true) return;
    }

    setState(() => _isCancelling = true);
    try {
      final repo = ref.read(orderRepositoryProvider);
      await repo.cancelOrder(orderId, 'Dibatalkan oleh pelanggan');
      if (mounted) {
        setState(() {
          _status = 'cancelled';
          _isCancelling = false;
        });
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Pesanan berhasil dibatalkan.'),
            backgroundColor: AppColors.statusSuccess,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isCancelling = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString()),
            backgroundColor: AppColors.statusDanger,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) async {
        if (didPop) return;
        final exit = await showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            title: const Text('Keluar dari Pelacakan?'),
            content: const Text(
              'Anda akan diarahkan kembali ke beranda.',
              style: TextStyle(fontSize: 14, color: AppColors.gray500),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: const Text(
                  'Batal',
                  style: TextStyle(color: AppColors.gray500),
                ),
              ),
              TextButton(
                onPressed: () => Navigator.pop(ctx, true),
                child: const Text(
                  'Keluar',
                  style: TextStyle(
                    color: AppColors.statusDanger,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        );
        if (exit == true && context.mounted) {
          Navigator.pushNamedAndRemoveUntil(context, '/', (route) => false);
        }
      },
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: AppBar(
          title: Text('Status Pesanan #${_orderId.isNotEmpty ? _orderId : ""}'),
          backgroundColor: AppColors.white,
          elevation: 0,
          automaticallyImplyLeading: false,
        ),
        body: SafeArea(
          child: Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(20),
                  children: [
                    if (_wsError) ...[
                      Container(
                        margin: const EdgeInsets.only(bottom: 16),
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: AppColors.statusDanger.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: AppColors.statusDanger),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              LucideIcons.wifiOff,
                              color: AppColors.statusDanger,
                            ),
                            const SizedBox(width: 12),
                            const Expanded(
                              child: Text(
                                'Koneksi real-time gagal. Periksa koneksi Anda.',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.statusDanger,
                                ),
                              ),
                            ),
                            TextButton(
                              onPressed: () {
                                setState(() => _wsError = false);
                                _connectWs();
                              },
                              child: const Text('Coba Lagi'),
                            ),
                          ],
                        ),
                      ),
                    ],
                    // Status Header Card
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.gray200),
                      ),
                      child: Column(
                        children: [
                          _buildStatusIcon(),
                          const SizedBox(height: 16),
                          Text(
                            _getStatusTitle(),
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gray900,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            _getStatusSubtitle(),
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.gray500,
                            ),
                          ),
                          if (_barberName != null &&
                              _barberName!.isNotEmpty) ...[
                            const SizedBox(height: 16),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 8,
                              ),
                              decoration: BoxDecoration(
                                color: AppColors.gold50,
                                borderRadius: BorderRadius.circular(20),
                                border: Border.all(color: AppColors.gold300),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(
                                    LucideIcons.user,
                                    size: 16,
                                    color: AppColors.gold500,
                                  ),
                                  const SizedBox(width: 8),
                                  Text(
                                    'Barber: $_barberName',
                                    style: const TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gold700,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),

                    // Timeline Steps
                    _buildTimeline(),

                    if (_canCancel) ...[
                      const SizedBox(height: 32),
                      CukonButton(
                        label: 'Batalkan Pesanan',
                        isLoading: _isCancelling,
                        onPressed: _isCancelling ? null : _handleCancel,
                      ),
                    ],

                    if (_status == 'cancelled') ...[
                      const SizedBox(height: 32),
                      CukonButton(
                        label: 'Kembali ke Beranda',
                        onPressed: () {
                          Navigator.pushNamedAndRemoveUntil(
                            context,
                            '/',
                            (route) => false,
                          );
                        },
                      ),
                    ],

                    if (_status == 'completed') ...[
                      const SizedBox(height: 24),
                      Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                          color: AppColors.statusSuccess.withValues(
                            alpha: 0.08,
                          ),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                            color: AppColors.statusSuccess.withValues(
                              alpha: 0.2,
                            ),
                          ),
                        ),
                        child: Column(
                          children: [
                            const Icon(
                              LucideIcons.checkCircle,
                              size: 48,
                              color: AppColors.statusSuccess,
                            ),
                            const SizedBox(height: 12),
                            const Text(
                              'Pesanan Selesai!',
                              style: TextStyle(
                                fontSize: 18,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gray900,
                              ),
                            ),
                            const SizedBox(height: 4),
                            const Text(
                              'Terima kasih telah menggunakan CUKON',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                              ),
                            ),
                            if (!_isReviewed && _orderId.isNotEmpty) ...[
                              const SizedBox(height: 16),
                              ElevatedButton.icon(
                                onPressed: () async {
                                  final orderId = int.tryParse(_orderId) ?? 0;
                                  if (orderId == 0) return;
                                  final res = await ReviewBottomSheet.show(
                                    context,
                                    orderId: orderId,
                                    barberName: _barberName,
                                  );
                                  if (res == true && mounted) {
                                    setState(() => _isReviewed = true);
                                  }
                                },
                                icon: const Icon(LucideIcons.star, size: 16),
                                label: const Text('Beri Ulasan Layanan'),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.gold500,
                                  foregroundColor: AppColors.white,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 20,
                                    vertical: 12,
                                  ),
                                ),
                              ),
                            ] else if (_isReviewed) ...[
                              const SizedBox(height: 12),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 12,
                                  vertical: 6,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.gold50,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      LucideIcons.star,
                                      size: 14,
                                      color: AppColors.gold500,
                                    ),
                                    SizedBox(width: 6),
                                    Text(
                                      'Ulasan Telah Dikirim',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.gold700,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      CukonButton(
                        label: 'Kembali ke Beranda',
                        onPressed: () {
                          Navigator.pushNamedAndRemoveUntil(
                            context,
                            '/',
                            (route) => false,
                          );
                        },
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatusIcon() {
    return switch (_status) {
      'completed' => const Icon(
        LucideIcons.checkCircle,
        size: 56,
        color: AppColors.statusSuccess,
      ),
      'cancelled' => const Icon(
        LucideIcons.xCircle,
        size: 56,
        color: AppColors.statusDanger,
      ),
      'in_progress' => const Icon(
        LucideIcons.scissors,
        size: 56,
        color: AppColors.gold500,
      ),
      'arrived' => const Icon(
        LucideIcons.mapPin,
        size: 56,
        color: AppColors.gold500,
      ),
      'on_the_way' => const Icon(
        LucideIcons.navigation,
        size: 56,
        color: AppColors.gold500,
      ),
      'accepted' => const Icon(
        LucideIcons.userCheck,
        size: 56,
        color: AppColors.gold500,
      ),
      _ => const CircularProgressIndicator(color: AppColors.gold500),
    };
  }

  String _getStatusTitle() {
    return switch (_status) {
      'completed' => 'Pesanan Selesai',
      'cancelled' => 'Pesanan Dibatalkan',
      'in_progress' => 'Sedang Dicukur',
      'arrived' => 'Barber Sampai di Lokasi',
      'on_the_way' => 'Barber Dalam Perjalanan',
      'accepted' => 'Pesanan Diterima Barber',
      _ => 'Mencari Barber Terdekat...',
    };
  }

  String _getStatusSubtitle() {
    return switch (_status) {
      'completed' => 'Proses cukur telah selesai dilakukan',
      'cancelled' => 'Pesanan ini telah dibatalkan',
      'in_progress' => 'Barber sedang memotong rambut Anda',
      'arrived' => 'Barber sudah berada di alamat Anda',
      'on_the_way' => 'Barber sedang menuju lokasi lokasi Anda',
      'accepted' => 'Barber sedang bersiap menuju lokasi Anda',
      _ => 'Sistem sedang mencocokkan pesanan Anda dengan pegawai barber',
    };
  }

  Widget _buildTimeline() {
    return Container(
      height: 300,
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      clipBehavior: Clip.antiAlias,
      child: FlutterMap(
        mapController: _mapController,
        options: MapOptions(
          initialCenter: _barberLocation ?? const LatLng(-6.200000, 106.816666),
          initialZoom: 15.0,
        ),
        children: [
          TileLayer(
            urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            userAgentPackageName: 'com.cukon.app',
          ),
          if (_barberLocation != null)
            MarkerLayer(
              markers: [
                Marker(
                  point: _barberLocation!,
                  width: 40,
                  height: 40,
                  child: Container(
                    decoration: BoxDecoration(
                      color: AppColors.gold500,
                      shape: BoxShape.circle,
                      border: Border.all(color: AppColors.white, width: 2),
                      boxShadow: [
                        BoxShadow(
                          color: AppColors.gold500.withValues(alpha: 0.3),
                          blurRadius: 8,
                          spreadRadius: 2,
                        ),
                      ],
                    ),
                    child: const Icon(
                      LucideIcons.scissors,
                      color: AppColors.white,
                      size: 20,
                    ),
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }
}
