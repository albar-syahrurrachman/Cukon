import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';

class CukonLocationPickerScreen extends StatefulWidget {
  const CukonLocationPickerScreen({super.key, this.initialLocation});

  final LatLng? initialLocation;

  @override
  State<CukonLocationPickerScreen> createState() =>
      _CukonLocationPickerScreenState();
}

class _CukonLocationPickerScreenState extends State<CukonLocationPickerScreen> {
  static const _fallbackCenter = LatLng(-2.5, 118);

  final MapController _mapController = MapController();
  late LatLng _selectedLocation;
  bool _isSatellite = false;
  bool _isLoadingLocation = false;
  bool _isLoadingAddress = false;
  String? _resolvedAddress;
  Timer? _addressDebounce;
  int _addressRequestId = 0;
  bool _isMapReady = false;
  LatLng? _pendingMapLocation;

  @override
  void initState() {
    super.initState();
    _selectedLocation = widget.initialLocation ?? _fallbackCenter;
    _isLoadingLocation = widget.initialLocation == null;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final initialLocation = widget.initialLocation;
      if (initialLocation != null) {
        unawaited(
          _fetchAddress(initialLocation.latitude, initialLocation.longitude),
        );
      } else {
        unawaited(_initializeCurrentLocation());
      }
    });
  }

  @override
  void dispose() {
    _addressDebounce?.cancel();
    super.dispose();
  }

  String _formatPlacemarkAddress(Placemark place) {
    bool isPlusCode(String? value) {
      if (value == null || value.trim().isEmpty) return false;
      return RegExp(r'^[A-Z0-9]{2,8}\+[A-Z0-9]{2,8}').hasMatch(value.trim());
    }

    var street = place.street?.trim();
    if (street != null) {
      street = street
          .replaceAll(RegExp(r'^[A-Z0-9]{2,8}\+[A-Z0-9]{2,8}\s*,?\s*'), '')
          .trim();
      if (street.isEmpty || isPlusCode(street)) {
        street = null;
      }
    }

    if (street != null && street.contains(',')) {
      final lowerStreet = street.toLowerCase();
      final hasArea =
          [
            place.locality,
            place.subAdministrativeArea,
            place.administrativeArea,
            place.country,
          ].any(
            (area) =>
                area != null &&
                area.trim().isNotEmpty &&
                lowerStreet.contains(area.toLowerCase().trim()),
          );

      if (hasArea) {
        return street;
      }
    }

    final rawParts = [
      street,
      place.subLocality,
      place.locality,
      place.subAdministrativeArea,
      place.administrativeArea,
      place.country,
    ];

    final parts = <String>[];
    for (final raw in rawParts) {
      if (raw == null) continue;
      final part = raw.trim();
      if (part.isEmpty) continue;
      if (!parts.contains(part)) {
        parts.add(part);
      }
    }

    return parts.join(', ');
  }

  void _scheduleAddressLookup(LatLng location) {
    _addressDebounce?.cancel();
    _addressDebounce = Timer(const Duration(milliseconds: 500), () {
      unawaited(_fetchAddress(location.latitude, location.longitude));
    });
  }

  Future<void> _initializeCurrentLocation() async {
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        _showMessage(
          'Aktifkan layanan lokasi perangkat untuk menemukan lokasi Anda.',
        );
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        _showMessage(
          'Izin lokasi belum tersedia. Periksa pengaturan perangkat untuk menemukan lokasi Anda.',
        );
        return;
      }

      Position? lastKnownPosition;
      try {
        lastKnownPosition = await Geolocator.getLastKnownPosition();
      } catch (error, stackTrace) {
        debugPrint('Gagal mendapatkan lokasi terakhir: $error');
        debugPrintStack(stackTrace: stackTrace);
      }
      if (!mounted) return;
      if (lastKnownPosition != null) {
        _moveToLocation(
          LatLng(lastKnownPosition.latitude, lastKnownPosition.longitude),
          17,
        );
      }

      try {
        final position = await Geolocator.getCurrentPosition(
          desiredAccuracy: LocationAccuracy.high,
          timeLimit: const Duration(seconds: 15),
        );
        if (!mounted) return;
        _moveToLocation(LatLng(position.latitude, position.longitude), 17);
      } on TimeoutException {
        if (lastKnownPosition == null) {
          _showMessage('GPS belum mendapatkan titik. Silakan coba lagi.');
        }
      } on LocationServiceDisabledException {
        _showMessage('Layanan lokasi perangkat tidak aktif.');
      } on PermissionDeniedException {
        _showMessage(
          'Izin lokasi belum tersedia. Periksa pengaturan perangkat.',
        );
      } catch (error, stackTrace) {
        debugPrint('Gagal mendapatkan lokasi presisi: $error');
        debugPrintStack(stackTrace: stackTrace);
        if (lastKnownPosition == null) {
          _showMessage('Lokasi belum berhasil didapatkan. Silakan coba lagi.');
        }
      }
    } on LocationServiceDisabledException {
      _showMessage(
        'Aktifkan layanan lokasi perangkat untuk menemukan lokasi Anda.',
      );
    } on PermissionDeniedException {
      _showMessage(
        'Izin lokasi belum tersedia. Periksa pengaturan perangkat untuk menemukan lokasi Anda.',
      );
    } catch (error, stackTrace) {
      debugPrint('Gagal menginisialisasi lokasi peta: $error');
      debugPrintStack(stackTrace: stackTrace);
      _showMessage('Lokasi belum berhasil didapatkan. Silakan coba lagi.');
    } finally {
      if (mounted) setState(() => _isLoadingLocation = false);
    }
  }

  void _moveToLocation(LatLng location, double zoom) {
    if (!mounted) return;
    setState(() => _selectedLocation = location);
    if (_isMapReady) {
      _mapController.move(location, zoom);
    } else {
      _pendingMapLocation = location;
    }
    unawaited(_fetchAddress(location.latitude, location.longitude));
  }

  Future<void> _fetchAddress(double lat, double lng) async {
    if (!mounted) return;
    final requestId = ++_addressRequestId;
    setState(() {
      _isLoadingAddress = true;
      _resolvedAddress = null;
    });
    try {
      final placemarks = await Geocoding().placemarkFromCoordinates(lat, lng);
      if (!mounted || requestId != _addressRequestId) return;
      final address = placemarks.isEmpty
          ? ''
          : _formatPlacemarkAddress(placemarks.first);
      setState(() {
        _resolvedAddress = address.isEmpty ? null : address;
      });
    } catch (error, stackTrace) {
      debugPrint('Gagal mencari alamat titik peta: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted || requestId != _addressRequestId) return;
      setState(() => _resolvedAddress = null);
    } finally {
      if (mounted && requestId == _addressRequestId) {
        setState(() => _isLoadingAddress = false);
      }
    }
  }

  Future<void> _goToMyLocation() async {
    if (_isLoadingLocation) return;
    setState(() => _isLoadingLocation = true);
    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        _showMessage('Aktifkan layanan lokasi perangkat untuk melanjutkan.');
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        _showMessage(
          'Izin lokasi belum tersedia. Periksa pengaturan perangkat.',
        );
        return;
      }

      final position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );
      if (!mounted) return;
      final location = LatLng(position.latitude, position.longitude);
      _moveToLocation(location, 16);
    } on LocationServiceDisabledException {
      _showMessage('Aktifkan layanan lokasi perangkat untuk melanjutkan.');
    } on PermissionDeniedException {
      _showMessage('Izin lokasi belum tersedia. Periksa pengaturan perangkat.');
    } on TimeoutException {
      _showMessage('GPS belum mendapatkan titik. Silakan coba lagi.');
    } catch (error, stackTrace) {
      debugPrint('Gagal mendapatkan lokasi untuk peta: $error');
      debugPrintStack(stackTrace: stackTrace);
      _showMessage('Lokasi belum berhasil didapatkan. Silakan coba lagi.');
    } finally {
      if (mounted) setState(() => _isLoadingLocation = false);
    }
  }

  void _showMessage(String message) {
    if (!mounted) return;
    CukonNotification.showError(context, message: message);
  }

  @override
  Widget build(BuildContext context) {
    final tileUrl = _isSatellite
        ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
        : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        systemOverlayStyle: SystemUiOverlayStyle.light,
        elevation: 0,
        title: const Text(
          'Pilih Titik Lokasi',
          style: TextStyle(
            color: AppColors.white,
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      body: Stack(
        children: [
          Positioned.fill(
            child: FlutterMap(
              mapController: _mapController,
              options: MapOptions(
                initialCenter: _selectedLocation,
                initialZoom: widget.initialLocation == null ? 5 : 16,
                onMapReady: () {
                  _isMapReady = true;
                  final pendingLocation = _pendingMapLocation;
                  if (pendingLocation != null) {
                    _pendingMapLocation = null;
                    _mapController.move(pendingLocation, 17);
                  }
                },
                onPositionChanged: (camera, hasGesture) {
                  final center = camera.center;
                  if (hasGesture && center != null) {
                    setState(() => _selectedLocation = center);
                    _scheduleAddressLookup(center);
                  }
                },
              ),
              children: [
                TileLayer(
                  urlTemplate: tileUrl,
                  userAgentPackageName: 'com.cukon.app',
                ),
              ],
            ),
          ),
          const Center(
            child: Padding(
              padding: EdgeInsets.only(bottom: 42),
              child: Icon(
                Icons.location_pin,
                color: AppColors.statusDanger,
                size: 48,
                shadows: [
                  Shadow(
                    color: Colors.black38,
                    blurRadius: 5,
                    offset: Offset(0, 2),
                  ),
                ],
              ),
            ),
          ),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Material(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(10),
                    elevation: 3,
                    child: InkWell(
                      borderRadius: BorderRadius.circular(10),
                      onTap: () {
                        setState(() => _isSatellite = !_isSatellite);
                      },
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 11,
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              _isSatellite
                                  ? LucideIcons.map
                                  : LucideIcons.layers,
                              color: AppColors.gold700,
                              size: 17,
                            ),
                            const SizedBox(width: 7),
                            Text(
                              _isSatellite ? 'Satelit' : 'Peta',
                              style: const TextStyle(
                                color: AppColors.gray900,
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          Positioned(
            right: 16,
            bottom: 188,
            child: FloatingActionButton.extended(
              heroTag: 'my-location',
              onPressed: _isLoadingLocation ? null : _goToMyLocation,
              backgroundColor: AppColors.white,
              foregroundColor: AppColors.gold700,
              elevation: 3,
              icon: _isLoadingLocation
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: AppColors.gold500,
                      ),
                    )
                  : const Icon(Icons.my_location, size: 18),
              label: const Text(
                'Lokasi Saya',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ),
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            child: SafeArea(
              top: false,
              child: Container(
                margin: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.white,
                  borderRadius: BorderRadius.circular(16),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.charcoal950.withValues(alpha: 0.18),
                      blurRadius: 20,
                      offset: const Offset(0, 6),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      'Titik Lokasi Terpilih',
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                        color: AppColors.gray900,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      _isLoadingAddress
                          ? 'Mencari nama jalan & alamat...'
                          : _resolvedAddress ??
                                '${_selectedLocation.latitude.toStringAsFixed(6)}, ${_selectedLocation.longitude.toStringAsFixed(6)}',
                      style: const TextStyle(
                        color: AppColors.gray600,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 12),
                    CukonButton(
                      label: 'Gunakan Lokasi Ini',
                      icon: LucideIcons.mapPin,
                      onPressed: () =>
                          Navigator.pop(context, _selectedLocation),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
