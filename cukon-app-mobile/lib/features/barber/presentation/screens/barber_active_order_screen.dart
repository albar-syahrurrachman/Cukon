import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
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
  // Lokasi fisik barbershop CUKON: 150 Jl. Raya Timur Panjalu (seberang BRI Unit Panjalu)
  static const LatLng _cukonPhysicalShopLocation =
      LatLng(-7.134823, 108.2732828);

  bool _isLoading = false;
  String? _error;
  final MapController _mapController = MapController();
  String? _statusOverride;
  LatLng _barberLocation = _cukonPhysicalShopLocation;
  List<LatLng> _routePoints = [];
  List<LatLng> _fullRouteCoordinates = [];
  bool _isFetchingRoute = false;
  bool _hasInitialCameraFit = false;
  StreamSubscription<Position>? _positionSubscription;
  DateTime? _lastLocationSendTime;

  // Mode Simulasi Perjalanan (Demo/Testing di Kantor)
  bool _isSimulating = false;
  Timer? _simulationTimer;
  int _simulationIndex = 0;

  @override
  void initState() {
    super.initState();
    _startLiveLocationTracking();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkAndFetchRoute();
    });
  }

  @override
  void dispose() {
    _positionSubscription?.cancel();
    _simulationTimer?.cancel();
    super.dispose();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final orderBarberLoc = _parseOrderBarberLocation(_orderData);
    if (orderBarberLoc != null && _barberLocation == _cukonPhysicalShopLocation) {
      _barberLocation = orderBarberLoc;
    }
    _checkAndFetchRoute();
  }

  LatLng? _parseOrderBarberLocation(Map<String, dynamic> data) {
    final bLat = data['barber_lat'];
    final bLng = data['barber_lng'];
    final lat = bLat is num ? bLat.toDouble() : double.tryParse(bLat?.toString() ?? '');
    final lng = bLng is num ? bLng.toDouble() : double.tryParse(bLng?.toString() ?? '');
    if (lat != null && lng != null && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
      return LatLng(lat, lng);
    }
    final barberObj = data['barber'];
    if (barberObj is Map) {
      final pLat = barberObj['last_lat'];
      final pLng = barberObj['last_lng'];
      final platNum = pLat is num ? pLat.toDouble() : double.tryParse(pLat?.toString() ?? '');
      final plngNum = pLng is num ? pLng.toDouble() : double.tryParse(pLng?.toString() ?? '');
      if (platNum != null && plngNum != null && platNum >= -90 && platNum <= 90 && plngNum >= -180 && plngNum <= 180) {
        return LatLng(platNum, plngNum);
      }
    }
    return null;
  }

  Future<void> _startLiveLocationTracking() async {
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        _sendLocationToServer(_barberLocation);
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        _sendLocationToServer(_barberLocation);
        return;
      }

      // Ambil posisi live barber segera agar posisi awal sinkron dengan Customer App
      try {
        final currentPos = await Geolocator.getLastKnownPosition() ??
            await Geolocator.getCurrentPosition(
              timeLimit: const Duration(seconds: 4),
            );
        if (mounted) {
          final livePos = LatLng(currentPos.latitude, currentPos.longitude);
          setState(() {
            _barberLocation = livePos;
          });
          _sendLocationToServer(livePos);
          final customer = _customerLocation;
          if (customer != null) {
            _fetchRoadRoute(livePos, customer);
          }
        } else {
          _sendLocationToServer(_barberLocation);
        }
      } catch (e) {
        debugPrint('Error getting initial GPS position: $e');
        _sendLocationToServer(_barberLocation);
      }

      _positionSubscription = Geolocator.getPositionStream(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          distanceFilter: 10,
        ),
      ).listen((Position position) {
        if (!_isSimulating) {
          _onBarberMoved(LatLng(position.latitude, position.longitude));
        }
      });
    } catch (e) {
      debugPrint('Error starting live barber location tracking: $e');
    }
  }

  void _onBarberMoved(LatLng newLocation) {
    if (!mounted || _isSimulating) return;

    final dist = const Distance().as(
      LengthUnit.Meter,
      _barberLocation,
      newLocation,
    );
    if (dist < 10) return;

    setState(() {
      _barberLocation = newLocation;
    });

    if (dist >= 25 && _customerLocation != null) {
      _fetchRoadRoute(newLocation, _customerLocation!);
    }

    final now = DateTime.now();
    if (_lastLocationSendTime == null ||
        now.difference(_lastLocationSendTime!).inSeconds >= 4) {
      _lastLocationSendTime = now;
      _sendLocationToServer(newLocation);
    }
  }

  Future<void> _sendLocationToServer(LatLng location) async {
    try {
      final repo = ref.read(barberRepositoryProvider);
      await repo.updateLocation(_orderId, location.latitude, location.longitude);
    } catch (e) {
      debugPrint('Gagal mengirim live location barber ke server: $e');
    }
  }

  void _toggleSimulation() {
    if (_isSimulating) {
      _pauseSimulation();
    } else {
      _startSimulation();
    }
  }

  void _startSimulation() {
    if (_fullRouteCoordinates.isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Rute perjalanan belum siap. Memuat rute...',
      );
      if (_customerLocation != null) {
        _fetchRoadRoute(_barberLocation, _customerLocation!);
      }
      return;
    }

    setState(() {
      _isSimulating = true;
    });

    _simulationTimer?.cancel();
    final totalPoints = _fullRouteCoordinates.length;
    final stepSize = (totalPoints / 25).ceil().clamp(1, 10);

    _simulationTimer = Timer.periodic(const Duration(milliseconds: 1400), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }

      _simulationIndex += stepSize;
      if (_simulationIndex >= totalPoints - 1) {
        _simulationIndex = totalPoints - 1;
        timer.cancel();
        final finalPos = _fullRouteCoordinates[_simulationIndex];
        setState(() {
          _isSimulating = false;
          _barberLocation = finalPos;
          _routePoints = [finalPos, _customerLocation ?? finalPos];
        });
        _mapController.move(finalPos, 16.5);
        _sendLocationToServer(finalPos);
        CukonNotification.showSuccess(
          context,
          message: 'Simulasi selesai! Silakan klik "Saya Sudah Sampai di Lokasi".',
        );
        return;
      }

      final nextPos = _fullRouteCoordinates[_simulationIndex];
      setState(() {
        _barberLocation = nextPos;
        _routePoints = _fullRouteCoordinates.sublist(_simulationIndex);
      });

      _mapController.move(nextPos, _mapController.camera.zoom);
      _sendLocationToServer(nextPos);
    });
  }

  void _pauseSimulation() {
    _simulationTimer?.cancel();
    setState(() {
      _isSimulating = false;
    });
  }

  void _resetSimulation() {
    _simulationTimer?.cancel();
    final startLoc = _fullRouteCoordinates.isNotEmpty
        ? _fullRouteCoordinates.first
        : _cukonPhysicalShopLocation;
    setState(() {
      _isSimulating = false;
      _simulationIndex = 0;
      _barberLocation = startLoc;
      if (_fullRouteCoordinates.isNotEmpty) {
        _routePoints = List<LatLng>.from(_fullRouteCoordinates);
      }
    });
    _fitCameraBounds(force: true);
    _sendLocationToServer(startLoc);
    CukonNotification.showSuccess(
      context,
      message: 'Simulasi rute berhasil di-reset ke titik awal.',
    );
  }

  void _checkAndFetchRoute() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final customer = _customerLocation;
      if (customer != null && _routePoints.isEmpty && !_isFetchingRoute) {
        _fetchRoadRoute(_barberLocation, customer);
      }
    });
  }

  Future<void> _fetchRoadRoute(LatLng start, LatLng destination) async {
    if (_isFetchingRoute) return;
    _isFetchingRoute = true;
    try {
      final url = Uri.parse(
        'https://router.project-osrm.org/route/v1/driving/'
        '${start.longitude},${start.latitude};'
        '${destination.longitude},${destination.latitude}'
        '?overview=full&geometries=geojson',
      );
      final client = HttpClient();
      client.connectionTimeout = const Duration(seconds: 8);
      final request = await client.getUrl(url);
      request.headers.set(HttpHeaders.userAgentHeader, 'CukonApp/1.0');
      final response = await request.close();
      if (response.statusCode == 200) {
        final responseBody = await response.transform(utf8.decoder).join();
        final jsonMap = jsonDecode(responseBody) as Map<String, dynamic>;
        if (jsonMap['code'] == 'Ok' && jsonMap['routes'] is List) {
          final routes = jsonMap['routes'] as List;
          if (routes.isNotEmpty && routes.first['geometry'] is Map) {
            final coords = routes.first['geometry']['coordinates'] as List;
            final points = coords.map<LatLng>((coord) {
              final list = coord as List;
              return LatLng(
                (list[1] as num).toDouble(),
                (list[0] as num).toDouble(),
              );
            }).toList();
            if (mounted && points.isNotEmpty) {
              setState(() {
                _fullRouteCoordinates = List<LatLng>.from(points);
                _routePoints = points;
              });
              _fitCameraBounds();
            }
          }
        }
      }
    } catch (e) {
      debugPrint('Gagal mengambil rute jalan: $e');
    } finally {
      if (mounted) {
        setState(() {
          _isFetchingRoute = false;
        });
      } else {
        _isFetchingRoute = false;
      }
    }
  }

  void _fitCameraBounds({bool force = false}) {
    if (!force && _hasInitialCameraFit) return;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final customer = _customerLocation;
      if (customer == null) return;

      final fitPoints = _routePoints.isNotEmpty
          ? _routePoints
          : [_barberLocation, customer];
      _mapController.fitCamera(
        CameraFit.coordinates(
          coordinates: fitPoints,
          padding: const EdgeInsets.all(48),
        ),
      );
      _hasInitialCameraFit = true;
    });
  }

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
      'on_the_way' => 'Saya Sudah Sampai di Lokasi',
      'arrived' => 'Mulai Cukur',
      'in_progress' => 'Selesai & Terima Pembayaran Tunai',
      _ => 'Lanjutkan',
    };
  }

  IconData get _buttonIcon {
    return switch (_status) {
      'accepted' => LucideIcons.navigation,
      'on_the_way' => LucideIcons.mapPin,
      'arrived' => LucideIcons.scissors,
      'in_progress' => LucideIcons.banknote,
      _ => LucideIcons.arrowRight,
    };
  }

  String get _nextStatus {
    return switch (_status) {
      'accepted' => 'on_the_way',
      'on_the_way' => 'arrived',
      'arrived' => 'in_progress',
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

    final nativeNavUri = Uri.parse(
      'google.navigation:q=${location.latitude},${location.longitude}&mode=d',
    );
    final fallbackWebUri = Uri.https('www.google.com', '/maps/dir/', {
      'api': '1',
      'destination': '${location.latitude},${location.longitude}',
      'travelmode': 'driving',
    });

    try {
      if (await canLaunchUrl(nativeNavUri)) {
        await launchUrl(nativeNavUri, mode: LaunchMode.externalApplication);
      } else {
        await launchUrl(fallbackWebUri, mode: LaunchMode.externalApplication);
      }
    } catch (error) {
      debugPrint('Gagal membuka peta navigasi: $error');
      await _launchExternalUri(fallbackWebUri, 'Tidak dapat membuka navigasi peta.');
    }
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
      leading: IconButton(
        icon: const Icon(LucideIcons.arrowLeft),
        onPressed: () => Navigator.of(context).pop(),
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
        String msg = e.toString();
        if (e is DioException) {
          final resData = e.response?.data;
          if (resData is Map && resData['message'] != null) {
            msg = resData['message'].toString();
          }
        }
        setState(() => _error = msg);
        CukonNotification.showError(context, message: _error);
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Color get _statusColor {
    return switch (_status) {
      'accepted' => AppColors.statusProgress,
      'on_the_way' => AppColors.statusSearching,
      'arrived' => AppColors.gold600,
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

  String? get _customerPhotoUrl {
    final photo = _customerData['photo_url'] ??
        _customerData['photo'] ??
        _customerData['avatar'] ??
        _customerData['avatar_url'] ??
        _customerData['profile_photo_url'];
    final str = photo?.toString().trim();
    if (str == null || str.isEmpty || str == 'null') return null;
    return str;
  }

  Widget _buildCustomerAvatar(String initial) {
    final photoUrl = _customerPhotoUrl;
    if (photoUrl != null && photoUrl.isNotEmpty) {
      return Container(
        width: 44,
        height: 44,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          border: Border.all(color: AppColors.gold500, width: 1.5),
        ),
        child: ClipOval(
          child: Image.network(
            photoUrl,
            width: 44,
            height: 44,
            fit: BoxFit.cover,
            errorBuilder: (ctx, err, stack) => _buildFallbackInitialAvatar(initial),
            loadingBuilder: (ctx, child, progress) {
              if (progress == null) return child;
              return Container(
                width: 44,
                height: 44,
                color: AppColors.gold50,
                child: const Center(
                  child: SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.gold500,
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      );
    }
    return _buildFallbackInitialAvatar(initial);
  }

  Widget _buildFallbackInitialAvatar(String initial) {
    return CircleAvatar(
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
    );
  }

  Widget _buildCustomerMarker() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
          decoration: BoxDecoration(
            color: AppColors.white,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: AppColors.gray200, width: 0.8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.12),
                blurRadius: 4,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: const Text(
            'Pelanggan',
            style: TextStyle(
              fontSize: 9.5,
              fontWeight: FontWeight.w700,
              color: AppColors.gray900,
            ),
          ),
        ),
        const SizedBox(height: 3),
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFFD4AF37), Color(0xFFA9782F)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            shape: BoxShape.circle,
            border: Border.all(color: Colors.white, width: 2.2),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFFA9782F).withValues(alpha: 0.45),
                blurRadius: 8,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          alignment: Alignment.center,
          child: const Icon(LucideIcons.home, color: Colors.white, size: 18),
        ),
      ],
    );
  }

  Widget _buildBarberMarker() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
          decoration: BoxDecoration(
            color: const Color(0xFF1E293B),
            borderRadius: BorderRadius.circular(10),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.2),
                blurRadius: 4,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 5,
                height: 5,
                decoration: const BoxDecoration(
                  color: Color(0xFF22C55E),
                  shape: BoxShape.circle,
                ),
              ),
              const SizedBox(width: 4),
              const Text(
                'Posisi Anda',
                style: TextStyle(
                  fontSize: 9.5,
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 3),
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF1E293B), Color(0xFF0F172A)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            shape: BoxShape.circle,
            border: Border.all(color: Colors.white, width: 2.2),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.35),
                blurRadius: 8,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          alignment: Alignment.center,
          child: const Icon(LucideIcons.navigation, color: Colors.white, size: 18),
        ),
      ],
    );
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
              _buildCustomerAvatar(initial),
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
      canPop: true,
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: _buildAppBar(),
        body: Column(
          children: [
            SizedBox(
              height: 250,
              width: double.infinity,
              child: Stack(
                children: [
                  FlutterMap(
                    mapController: _mapController,
                    options: MapOptions(
                      initialCenter: _cukonPhysicalShopLocation,
                      initialZoom: 14.5,
                      minZoom: 10,
                      maxZoom: 18,
                    ),
                    children: [
                      TileLayer(
                        urlTemplate:
                            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                        userAgentPackageName: 'com.cukon.app',
                        maxZoom: 18,
                      ),
                      if (_customerLocation != null && _routePoints.isNotEmpty)
                        PolylineLayer(
                          polylines: [
                            Polyline(
                              points: _routePoints,
                              strokeWidth: 6.5,
                              color: Colors.white.withValues(alpha: 0.95),
                            ),
                            Polyline(
                              points: _routePoints,
                              strokeWidth: 4.0,
                              color: const Color(0xFFD4AF37),
                            ),
                          ],
                        ),
                      MarkerLayer(
                        markers: [
                          if (_customerLocation != null)
                            Marker(
                              point: _customerLocation!,
                              width: 80,
                              height: 80,
                              alignment: Alignment.center,
                              child: _buildCustomerMarker(),
                            ),
                          Marker(
                            point: _barberLocation,
                            width: 80,
                            height: 80,
                            alignment: Alignment.center,
                            child: _buildBarberMarker(),
                          ),
                        ],
                      ),
                    ],
                  ),
                  // Simulation Control Pill (Top Left)
                  if (_status == 'on_the_way' || _isSimulating)
                    Positioned(
                      top: 10,
                      left: 10,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 6,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFF1E293B).withValues(alpha: 0.94),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(
                            color: const Color(0xFFD4AF37),
                            width: 1.2,
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.25),
                              blurRadius: 8,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            InkWell(
                              onTap: _toggleSimulation,
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    _isSimulating
                                        ? LucideIcons.pause
                                        : LucideIcons.play,
                                    color: const Color(0xFFD4AF37),
                                    size: 15,
                                  ),
                                  const SizedBox(width: 6),
                                  Text(
                                    _isSimulating
                                        ? 'Jeda Simulasi'
                                        : 'Simulasi Perjalanan',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (_simulationIndex > 0) ...[
                              Container(
                                margin: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                ),
                                width: 1,
                                height: 14,
                                color: Colors.white24,
                              ),
                              InkWell(
                                onTap: _resetSimulation,
                                child: const Icon(
                                  LucideIcons.rotateCcw,
                                  color: AppColors.gray300,
                                  size: 14,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),

                  Positioned(
                    right: 10,
                    bottom: 12,
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Material(
                          color: Colors.white,
                          shape: const CircleBorder(),
                          elevation: 3,
                          child: InkWell(
                            customBorder: const CircleBorder(),
                            onTap: () => _fitCameraBounds(force: true),
                            child: const Padding(
                              padding: EdgeInsets.all(8),
                              child: Icon(
                                LucideIcons.locate,
                                size: 18,
                                color: AppColors.gold700,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Container(
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.15),
                                blurRadius: 4,
                                offset: const Offset(0, 1),
                              ),
                            ],
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              InkWell(
                                borderRadius: const BorderRadius.vertical(
                                  top: Radius.circular(10),
                                ),
                                onTap: () {
                                  final currentZoom = _mapController.camera.zoom;
                                  _mapController.move(
                                    _mapController.camera.center,
                                    (currentZoom + 1).clamp(10.0, 18.0),
                                  );
                                },
                                child: const Padding(
                                  padding: EdgeInsets.all(7),
                                  child: Icon(
                                    LucideIcons.plus,
                                    size: 17,
                                    color: AppColors.gray800,
                                  ),
                                ),
                              ),
                              Container(
                                width: 22,
                                height: 0.8,
                                color: AppColors.gray200,
                              ),
                              InkWell(
                                borderRadius: const BorderRadius.vertical(
                                  bottom: Radius.circular(10),
                                ),
                                onTap: () {
                                  final currentZoom = _mapController.camera.zoom;
                                  _mapController.move(
                                    _mapController.camera.center,
                                    (currentZoom - 1).clamp(10.0, 18.0),
                                  );
                                },
                                child: const Padding(
                                  padding: EdgeInsets.all(7),
                                  child: Icon(
                                    LucideIcons.minus,
                                    size: 17,
                                    color: AppColors.gray800,
                                  ),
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
