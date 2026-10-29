import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';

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

  @override
  void initState() {
    super.initState();
    _selectedLocation = widget.initialLocation ?? _fallbackCenter;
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
      setState(() => _selectedLocation = location);
      _mapController.move(location, 16);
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
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final tileUrl = _isSatellite
        ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
        : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    final attribution = _isSatellite
        ? 'Tiles © Esri'
        : '© OpenStreetMap contributors';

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
                onPositionChanged: (camera, hasGesture) {
                  final center = camera.center;
                  if (hasGesture && center != null) {
                    setState(() => _selectedLocation = center);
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
                    const SizedBox(height: 3),
                    Center(
                      child: Text(
                        attribution,
                        style: const TextStyle(
                          color: AppColors.gray500,
                          fontSize: 10,
                        ),
                      ),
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
