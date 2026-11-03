import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/websocket_provider.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/review_bottom_sheet.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../order_provider.dart';
import 'customer_order_history_screen.dart';

class OrderTrackingScreen extends ConsumerStatefulWidget {
  const OrderTrackingScreen({super.key});

  @override
  ConsumerState<OrderTrackingScreen> createState() =>
      _OrderTrackingScreenState();
}

class _OrderTrackingScreenState extends ConsumerState<OrderTrackingScreen>
    with SingleTickerProviderStateMixin {
  String _status = 'searching';
  String? _barberName;
  String? _barberPhone;
  int? _estimatedArrivalMinutes;
  String? _customerAddress;
  bool _isCancelling = false;
  bool _isReviewed = false;
  bool _pollError = false;
  bool _isFetchingOrder = false;
  bool _hasLoadedOrder = false;
  LatLng _customerLocation = const LatLng(-7.327, 108.353);
  LatLng? _barberLocation;
  final MapController _mapController = MapController();
  late final AnimationController _radarController;
  Timer? _pollTimer;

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
    _radarController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    )..repeat();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _fetchOrderStatus();
        _pollTimer = Timer.periodic(
          const Duration(seconds: 4),
          (_) => _fetchOrderStatus(),
        );
        _connectWs();
      }
    });
  }

  LatLng? _parseLocation(dynamic latitude, dynamic longitude) {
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

  Future<void> _fetchOrderStatus() async {
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId == 0 || _isFetchingOrder) return;
    _isFetchingOrder = true;
    try {
      final order = await ref.read(orderRepositoryProvider).getOrder(orderId);
      if (!mounted) return;

      final barber = order['barber'] is Map
          ? Map<String, dynamic>.from(order['barber'] as Map)
          : null;
      final customerLocation = _parseLocation(
        order['address_lat'],
        order['address_lng'],
      );
      final barberLocation =
          _parseLocation(barber?['last_lat'], barber?['last_lng']) ??
          _parseLocation(order['barber_lat'], order['barber_lng']);
      final nextStatus = order['status'] as String?;
      final nextBarberName = barber?['name'] as String?;
      final nextBarberPhone = barber?['phone'] as String?;
      final nextAddress = order['address_detail'] as String?;
      final nextEstimatedArrival = barberLocation == null
          ? _estimatedArrivalMinutes
          : _estimateArrivalMinutes(
              barberLocation,
              customerLocation ?? _customerLocation,
            );
      final statusChanged = nextStatus != null && nextStatus != _status;
      final customerLocationChanged =
          customerLocation != null &&
          _distanceInMeters(_customerLocation, customerLocation) >= 15;
      final barberLocationChanged =
          barberLocation != null &&
          (_barberLocation == null ||
              _distanceInMeters(_barberLocation!, barberLocation) >= 15);
      final dataChanged =
          statusChanged ||
          customerLocation != null && customerLocation != _customerLocation ||
          barberLocation != null && barberLocation != _barberLocation ||
          nextBarberName != null && nextBarberName != _barberName ||
          nextBarberPhone != null && nextBarberPhone != _barberPhone ||
          nextEstimatedArrival != _estimatedArrivalMinutes ||
          nextAddress != null && nextAddress != _customerAddress ||
          order['is_reviewed'] == true && !_isReviewed ||
          _pollError;

      if (dataChanged && mounted) {
        setState(() {
          if (nextStatus != null) _status = nextStatus;
          if (nextBarberName != null && nextBarberName.isNotEmpty) {
            _barberName = nextBarberName;
          }
          if (nextBarberPhone != null && nextBarberPhone.isNotEmpty) {
            _barberPhone = nextBarberPhone;
          }
          _estimatedArrivalMinutes = nextEstimatedArrival;
          if (nextAddress != null && nextAddress.isNotEmpty) {
            _customerAddress = nextAddress;
          }
          if (customerLocation != null) _customerLocation = customerLocation;
          if (barberLocation != null) _barberLocation = barberLocation;
          if (order['is_reviewed'] == true) _isReviewed = true;
          _pollError = false;
        });
      }
      _hasLoadedOrder = true;
      if (statusChanged || customerLocationChanged || barberLocationChanged) {
        _moveMapToLocations();
      }
    } catch (error) {
      debugPrint('Gagal memperbarui status pesanan: $error');
      if (mounted && !_hasLoadedOrder && !_pollError) {
        setState(() => _pollError = true);
      }
    } finally {
      _isFetchingOrder = false;
    }
  }

  double _distanceInMeters(LatLng first, LatLng second) {
    return const Distance().as(LengthUnit.Meter, first, second);
  }

  int _estimateArrivalMinutes(LatLng barber, LatLng customer) {
    final distanceInKilometers = const Distance().as(
      LengthUnit.Kilometer,
      barber,
      customer,
    );
    return (distanceInKilometers * 4 + 10).round();
  }

  void _moveMapToLocations() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      if (_status == 'searching' || _barberLocation == null) {
        _mapController.move(_customerLocation, 15);
      } else {
        _mapController.fitCamera(
          CameraFit.coordinates(
            coordinates: [_customerLocation, _barberLocation!],
            padding: const EdgeInsets.all(56),
          ),
        );
      }
    });
  }

  Future<void> _contactBarber() async {
    final phone = _barberPhone?.replaceAll(RegExp(r'\D'), '') ?? '';
    final internationalPhone = phone.startsWith('0')
        ? '62${phone.substring(1)}'
        : phone.startsWith('62')
        ? phone
        : phone.startsWith('8')
        ? '62$phone'
        : '';
    if (internationalPhone.isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Nomor WhatsApp barber tidak valid.',
      );
      return;
    }

    final barberName = _barberName ?? 'Barber';
    final uri = Uri.https('wa.me', '/$internationalPhone', {
      'text':
          'Halo $barberName, saya pemesan Cukon #$_orderId. Saya ingin menghubungi Anda terkait pesanan ini.',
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
          return;
        }
        ws.listenOrder(orderId, (data) {
          final d = data as Map<String, dynamic>;
          if (mounted) {
            final nextStatus = d['status'] as String?;
            final nextBarberName = d['barber_name'] as String?;
            final statusChanged = nextStatus != null && nextStatus != _status;
            final changed =
                statusChanged ||
                nextBarberName != null && nextBarberName != _barberName ||
                d['is_reviewed'] == true && !_isReviewed;
            if (changed) {
              setState(() {
                if (nextStatus != null) _status = nextStatus;
                if (nextBarberName != null) _barberName = nextBarberName;
                if (d['is_reviewed'] == true) _isReviewed = true;
              });
            }
            if (statusChanged) _moveMapToLocations();
          }
        });
        ws.listenBarberLocation(orderId, (data) {
          final d = data as Map<String, dynamic>;
          if (mounted) {
            final location = _parseLocation(d['latitude'], d['longitude']);
            if (location != null) {
              final shouldMove =
                  _barberLocation == null ||
                  _distanceInMeters(_barberLocation!, location) >= 15;
              final eta = _estimateArrivalMinutes(location, _customerLocation);
              if (location != _barberLocation ||
                  eta != _estimatedArrivalMinutes) {
                setState(() {
                  _barberLocation = location;
                  _estimatedArrivalMinutes = eta;
                });
              }
              if (shouldMove) _moveMapToLocations();
            }
          }
        });
      } catch (error, stackTrace) {
        debugPrint('WebSocket order tracking connection failed: $error');
        debugPrintStack(stackTrace: stackTrace);
      }
    }
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _radarController.dispose();
    ref.invalidate(customerOrderHistoryProvider);
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId != 0) {
      ref.read(webSocketServiceProvider).leaveOrder(orderId);
    }
    super.dispose();
  }

  Future<void> _handleCancel() async {
    final orderId = int.tryParse(_orderId) ?? 0;
    if (orderId == 0) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        title: Row(
          children: [
            const Icon(
              LucideIcons.alertTriangle,
              size: 20,
              color: AppColors.statusDanger,
            ),
            const SizedBox(width: 8),
            Text(
              _status == 'on_the_way'
                  ? 'Biaya Pembatalan'
                  : 'Batalkan Pesanan?',
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
            ),
          ],
        ),
        content: Text(
          _status == 'on_the_way'
              ? 'Barber sudah dalam perjalanan. Pembatalan akan dikenakan biaya perjalanan yang ditagihkan pada pesanan berikutnya.'
              : 'Pesanan ini akan dibatalkan. Anda yakin ingin melanjutkan?',
          style: const TextStyle(
            fontSize: 14,
            color: AppColors.gray700,
            height: 1.4,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text(
              'Jangan Batalkan',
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

    setState(() => _isCancelling = true);
    try {
      final repo = ref.read(orderRepositoryProvider);
      await repo.cancelOrder(orderId, 'Dibatalkan oleh pelanggan');
      if (mounted) {
        setState(() {
          _status = 'cancelled';
          _isCancelling = false;
        });
        CukonNotification.showSuccess(
          context,
          message: 'Pesanan berhasil dibatalkan.',
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isCancelling = false);
        CukonNotification.showError(context, message: e.toString());
      }
    }
  }

  Future<void> _confirmExitTracking() async {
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
              'Tetap di Sini',
              style: TextStyle(color: AppColors.gray500),
            ),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Ke Beranda',
              style: TextStyle(
                color: AppColors.statusDanger,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
    if (exit == true && mounted) {
      Navigator.pushNamedAndRemoveUntil(context, '/', (route) => false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) async {
        if (didPop) return;
        await _confirmExitTracking();
      },
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: AppBar(
          leading: IconButton(
            onPressed: () {
              ref.invalidate(customerOrderHistoryProvider);
              _confirmExitTracking();
            },
            icon: const Icon(Icons.arrow_back, color: AppColors.white),
            tooltip: 'Kembali',
          ),
          title: Text(
            'Status Pesanan #${_orderId.toString().padLeft(7, '0')}',
            style: const TextStyle(
              color: AppColors.white,
              fontWeight: FontWeight.w700,
            ),
          ),
          backgroundColor: AppColors.gold500,
          foregroundColor: AppColors.white,
          elevation: 0,
        ),
        body: SafeArea(
          child: Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(20),
                  children: [
                    if (_pollError) ...[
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
                            Expanded(
                              child: Text(
                                'Status pesanan belum dapat diperbarui. Periksa koneksi Anda.',
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.statusDanger,
                                ),
                              ),
                            ),
                            TextButton(
                              onPressed: () {
                                setState(() {
                                  _pollError = false;
                                });
                                _fetchOrderStatus();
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
                          if (_estimatedArrivalMinutes != null) ...[
                            const SizedBox(height: 10),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(
                                  LucideIcons.clock,
                                  size: 15,
                                  color: AppColors.gold600,
                                ),
                                const SizedBox(width: 6),
                                Text(
                                  'Estimasi tiba ± $_estimatedArrivalMinutes mnt',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.gold700,
                                  ),
                                ),
                              ],
                            ),
                          ],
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
                          if (_barberPhone != null &&
                              _barberPhone!.isNotEmpty) ...[
                            const SizedBox(height: 12),
                            OutlinedButton.icon(
                              onPressed: _contactBarber,
                              icon: const Icon(
                                LucideIcons.messageSquare,
                                size: 17,
                              ),
                              label: const Text('Hubungi Barber'),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFF128C4A),
                                side: const BorderSide(
                                  color: Color(0xFF25D366),
                                ),
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 16,
                                  vertical: 10,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(10),
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),

                    _buildMap(),

                    if (_canCancel) ...[
                      const SizedBox(height: 32),
                      OutlinedButton.icon(
                        onPressed: _isCancelling ? null : _handleCancel,
                        icon: _isCancelling
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: AppColors.statusDanger,
                                ),
                              )
                            : const Icon(LucideIcons.x, size: 18),
                        label: Text(
                          _isCancelling ? 'Membatalkan...' : 'Batalkan Pesanan',
                        ),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.statusDanger,
                          side: BorderSide(
                            color: AppColors.statusDanger.withValues(
                              alpha: 0.55,
                            ),
                          ),
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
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
      'searching' => 'Menunggu Penugasan Barber',
      _ => 'Menunggu Penugasan Barber',
    };
  }

  String _getStatusSubtitle() {
    return switch (_status) {
      'completed' => 'Proses cukur telah selesai dilakukan',
      'cancelled' => 'Pesanan ini telah dibatalkan',
      'in_progress' => 'Barber sedang memotong rambut Anda',
      'arrived' => 'Barber sudah berada di alamat Anda',
      'on_the_way' => 'Barber sedang menuju ke lokasi Anda',
      'accepted' => 'Barber sedang bersiap menuju lokasi Anda',
      'searching' =>
        'Admin sedang mencocokkan pesanan Anda dengan jadwal barber terdekat yang tersedia',
      _ =>
        'Admin sedang mencocokkan pesanan Anda dengan jadwal barber terdekat yang tersedia',
    };
  }

  Widget _buildMap() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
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
              initialCenter: _customerLocation,
              initialZoom: 15,
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.cukon.app',
              ),
              MarkerLayer(
                markers: [
                  Marker(
                    point: _customerLocation,
                    width: 80,
                    height: 80,
                    child: _status == 'searching'
                        ? _buildSearchingMarker()
                        : _buildLocationMarker(
                            LucideIcons.home,
                            AppColors.gold500,
                          ),
                  ),
                  if (_barberLocation != null)
                    Marker(
                      point: _barberLocation!,
                      width: 48,
                      height: 48,
                      child: _buildLocationMarker(
                        LucideIcons.scissors,
                        AppColors.charcoal950,
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
        if (_customerAddress != null && _customerAddress!.isNotEmpty) ...[
          const SizedBox(height: 10),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                LucideIcons.mapPin,
                size: 16,
                color: AppColors.gold500,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  _customerAddress!,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.gray700,
                  ),
                ),
              ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _buildLocationMarker(IconData icon, Color color) {
    return Container(
      decoration: BoxDecoration(
        color: color,
        shape: BoxShape.circle,
        border: Border.all(color: AppColors.white, width: 2),
        boxShadow: [
          BoxShadow(
            color: color.withValues(alpha: 0.3),
            blurRadius: 8,
            spreadRadius: 2,
          ),
        ],
      ),
      child: Icon(icon, color: AppColors.white, size: 22),
    );
  }

  Widget _buildSearchingMarker() {
    return AnimatedBuilder(
      animation: _radarController,
      builder: (context, child) {
        final progress = _radarController.value;
        return Stack(
          alignment: Alignment.center,
          children: [
            Transform.scale(
              scale: 0.7 + progress * 0.9,
              child: Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: AppColors.gold500.withValues(
                    alpha: 0.12 * (1 - progress),
                  ),
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: AppColors.gold500.withValues(alpha: 1 - progress),
                    width: 2,
                  ),
                ),
              ),
            ),
            Container(
              width: 40,
              height: 40,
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
                LucideIcons.home,
                color: AppColors.white,
                size: 20,
              ),
            ),
          ],
        );
      },
    );
  }
}
