import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../booking_cart_provider.dart';
import '../catalog_provider.dart';
import '../../domain/catalog_state.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import 'cukon_location_picker_screen.dart';
import 'customer_address_list_screen.dart';

class BookingLocationScreen extends ConsumerStatefulWidget {
  const BookingLocationScreen({super.key});

  @override
  ConsumerState<BookingLocationScreen> createState() =>
      _BookingLocationScreenState();
}

class _BookingLocationScreenState extends ConsumerState<BookingLocationScreen> {
  static const List<Map<String, dynamic>> _fallbackServices = [
    {'id': 1, 'name': 'Cukur Reguler (Cukur Biasa)', 'price': 15000},
    {'id': 2, 'name': 'Cukur Anak-Anak', 'price': 12000},
    {'id': 3, 'name': 'Cukur + Cuci (Hair Wash)', 'price': 20000},
    {'id': 4, 'name': 'Cukur Jenggot & Kumis', 'price': 8000},
    {'id': 5, 'name': 'Hair Styling + Pomade', 'price': 5000},
  ];

  final _formKey = GlobalKey<FormState>();
  final _addressController = TextEditingController();
  final _landmarkController = TextEditingController();
  final _phoneController = TextEditingController();

  Position? _currentPosition;
  bool _isMapSelected = false;
  bool _isLoadingGps = false;
  String? _resolvedAddress;
  bool _isLoadingAddress = false;
  String? _gpsError;
  Future<void>? _gpsRequest;
  int _addressRequestId = 0;

  @override
  void initState() {
    super.initState();
    final authState = ref.read(authProvider);
    if (authState is AuthSuccess) {
      _phoneController.text = _formatLocalPhone(
        authState.user['phone']?.toString() ?? '',
      );
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      unawaited(_determinePosition());
    });
  }

  @override
  void dispose() {
    _addressController.dispose();
    _landmarkController.dispose();
    _phoneController.dispose();
    super.dispose();
  }

  Future<void> _determinePosition() async {
    if (!mounted) return;
    if (_isLoadingGps) {
      await _gpsRequest;
      return;
    }
    setState(() {
      _isLoadingGps = true;
      _gpsError = null;
    });
    final requestCompleter = Completer<void>();
    _gpsRequest = requestCompleter.future;

    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        _gpsError =
            'Layanan lokasi perangkat belum aktif. Aktifkan GPS lalu coba lagi.';
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied) {
        _gpsError =
            'Izin lokasi belum diberikan. Izinkan akses lokasi untuk menentukan titik kunjungan.';
        return;
      }
      if (permission == LocationPermission.deniedForever) {
        _gpsError =
            'Izin lokasi ditolak permanen. Ubah izin lokasi Cukon melalui Pengaturan perangkat.';
        return;
      }

      final position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );
      if (!mounted) return;
      setState(() {
        _currentPosition = position;
        _isMapSelected = false;
      });
      await _fetchAddress(position.latitude, position.longitude);
    } on LocationServiceDisabledException {
      _gpsError =
          'Layanan lokasi perangkat belum aktif. Aktifkan GPS lalu coba lagi.';
    } on PermissionDeniedException {
      _gpsError =
          'Akses lokasi ditolak. Periksa izin lokasi Cukon di Pengaturan perangkat.';
    } on TimeoutException {
      _gpsError =
          'GPS belum mendapatkan titik lokasi. Coba pindah ke area terbuka lalu perbarui.';
    } catch (error, stackTrace) {
      debugPrint('Gagal mendapatkan lokasi GPS: $error');
      debugPrintStack(stackTrace: stackTrace);
      _gpsError =
          'Lokasi belum berhasil didapatkan. Periksa GPS perangkat dan coba lagi.';
    } finally {
      if (mounted) {
        setState(() {
          _isLoadingGps = false;
        });
      }
      requestCompleter.complete();
      _gpsRequest = null;
    }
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
      if (address.isNotEmpty) {
        _addressController.text = address;
      }
    } catch (error, stackTrace) {
      debugPrint('Gagal mencari alamat dari koordinat: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted || requestId != _addressRequestId) return;
      setState(() => _resolvedAddress = null);
    } finally {
      if (mounted && requestId == _addressRequestId) {
        setState(() => _isLoadingAddress = false);
      }
    }
  }

  String _formatLocalPhone(String raw) {
    var cleaned = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (cleaned.startsWith('62')) {
      cleaned = '0${cleaned.substring(2)}';
    }
    return cleaned;
  }

  String _formatRupiah(int amount) {
    final digits = amount.toString();
    final formatted = digits.replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (_) => '.',
    );
    return 'Rp $formatted';
  }

  Future<void> _openLocationPicker() async {
    if (_currentPosition == null) {
      await _determinePosition();
    }
    if (!mounted) return;

    final position = _currentPosition;
    final selectedLocation = await Navigator.push<LatLng>(
      context,
      MaterialPageRoute<LatLng>(
        builder: (_) => CukonLocationPickerScreen(
          initialLocation: position == null
              ? null
              : LatLng(position.latitude, position.longitude),
        ),
      ),
    );
    if (!mounted || selectedLocation == null) return;

    setState(() {
      _currentPosition = Position(
        longitude: selectedLocation.longitude,
        latitude: selectedLocation.latitude,
        timestamp: DateTime.now(),
        accuracy: 0,
        altitude: 0,
        altitudeAccuracy: 0,
        heading: 0,
        headingAccuracy: 0,
        speed: 0,
        speedAccuracy: 0,
      );
      _isMapSelected = true;
      _gpsError = null;
    });
    await _fetchAddress(selectedLocation.latitude, selectedLocation.longitude);
  }

  Future<void> _selectSavedAddress() async {
    final selected = await Navigator.of(context).push<Map<String, dynamic>>(
      MaterialPageRoute(
        builder: (_) => CustomerAddressListScreen(
          isSelectMode: true,
          currentAddressDetail: _addressController.text.trim(),
        ),
      ),
    );
    if (!mounted || selected == null) return;

    final address = selected['address'];
    final landmark = selected['landmark'];
    final phone = selected['phone'];
    final latitude = selected['lat'];
    final longitude = selected['lng'];
    final hasCoordinates =
        latitude is num &&
        longitude is num &&
        latitude.isFinite &&
        longitude.isFinite &&
        latitude >= -90 &&
        latitude <= 90 &&
        longitude >= -180 &&
        longitude <= 180;

    setState(() {
      _addressController.text = address is String ? address : '';
      _landmarkController.text = landmark is String ? landmark : '';
      if (phone is String && phone.isNotEmpty) {
        _phoneController.text = phone;
      }
      if (hasCoordinates) {
        _currentPosition = Position(
          latitude: latitude.toDouble(),
          longitude: longitude.toDouble(),
          timestamp: DateTime.now(),
          accuracy: 0,
          altitude: 0,
          altitudeAccuracy: 0,
          heading: 0,
          headingAccuracy: 0,
          speed: 0,
          speedAccuracy: 0,
        );
        _isMapSelected = true;
        _gpsError = null;
      } else {
        _currentPosition = null;
        _isMapSelected = false;
        _gpsError =
            'Alamat ini belum memiliki titik lokasi. Pilih titik di peta sebelum melanjutkan.';
      }
      _resolvedAddress =
          hasCoordinates && address is String && address.isNotEmpty
          ? address
          : null;
    });
  }

  void _handleNext() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final position = _currentPosition;
    if (position == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _gpsError ??
                'Titik GPS belum tersedia. Perbarui titik lokasi sebelum melanjutkan.',
          ),
          backgroundColor: AppColors.statusDanger,
        ),
      );
      return;
    }

    final address = _addressController.text.trim();
    final landmark = _landmarkController.text.trim();
    Navigator.pushNamed(
      context,
      '/booking-summary',
      arguments: {
        'address': address,
        'landmark': landmark,
        'note': landmark,
        'phone': _phoneController.text.trim(),
        'lat': position.latitude,
        'lng': position.longitude,
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final cart = ref.watch(bookingCartProvider);
    final catalogState = ref.watch(catalogProvider);
    final catalogServices = catalogState is CatalogLoaded
        ? catalogState.services
        : const <Map<String, dynamic>>[];
    final catalogProducts = catalogState is CatalogLoaded
        ? catalogState.products
        : const <Map<String, dynamic>>[];
    final services = catalogServices.isEmpty
        ? _fallbackServices
        : catalogServices;

    var totalCartPrice = 0;
    for (final service in services) {
      final rawId = service['id'];
      final id = rawId is num
          ? rawId.toInt()
          : int.tryParse(rawId?.toString() ?? '');
      if (id != null && cart.selectedServiceIds.contains(id)) {
        final price = service['price'];
        final priceNumber = price is num
            ? price
            : (num.tryParse(price?.toString() ?? '') ?? 0);
        totalCartPrice += priceNumber.toInt();
      }
    }
    for (final product in catalogProducts) {
      final rawId = product['id'];
      final id = rawId is num
          ? rawId.toInt()
          : int.tryParse(rawId?.toString() ?? '');
      if (id != null) {
        final quantity = cart.productQuantities[id] ?? 0;
        if (quantity > 0) {
          final price = product['price'];
          final priceNumber = price is num
              ? price
              : (num.tryParse(price?.toString() ?? '') ?? 0);
          totalCartPrice += priceNumber.toInt() * quantity;
        }
      }
    }
    ref.listen<AuthState>(authProvider, (previous, next) {
      if (next is AuthSuccess && _phoneController.text.isEmpty) {
        _phoneController.text = _formatLocalPhone(
          next.user['phone']?.toString() ?? '',
        );
      }
    });

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          backgroundColor: AppColors.gold500,
          foregroundColor: AppColors.white,
          systemOverlayStyle: SystemUiOverlayStyle.light,
          elevation: 0,
          title: const Text(
            'Atur Lokasi Anda',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppColors.white,
            ),
          ),
        ),
        body: Container(
          color: AppColors.white,
          child: SafeArea(
            top: true,
            bottom: false,
            child: Column(
              children: [
                Expanded(
                  child: Form(
                    key: _formKey,
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        _buildGpsCard(),
                        const SizedBox(height: 20),
                        const _SectionTitle(
                          title: 'Alamat Anda',
                          subtitle:
                              'Bantu barber menemukan rumah Anda dengan mudah',
                        ),
                        const SizedBox(height: 12),
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton(
                            onPressed: _selectSavedAddress,
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppColors.gold700,
                              backgroundColor: AppColors.gold50,
                              side: const BorderSide(color: AppColors.gold200),
                              padding: const EdgeInsets.symmetric(
                                horizontal: 12,
                                vertical: 12,
                              ),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                            ),
                            child: const Row(
                              children: [
                                Icon(LucideIcons.mapPin, size: 18),
                                SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Pilih dari Alamat Tersimpan',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                                Icon(LucideIcons.chevronRight, size: 18),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        CukonTextField(
                          controller: _addressController,
                          labelText: 'Alamat / Kampung',
                          hintText: 'Nama Jalan, Kampung, RT/RW, atau Blok',
                          prefixIcon: const Icon(
                            LucideIcons.mapPin,
                            color: AppColors.gold500,
                          ),
                          borderRadius: 12,
                          maxLines: 2,
                          validator: (value) {
                            if (value == null || value.trim().isEmpty) {
                              return 'Alamat atau nama kampung wajib diisi';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        CukonTextField(
                          controller: _landmarkController,
                          labelText: 'Patokan Rumah (Opsional)',
                          hintText:
                              'Patokan Rumah (misal: depan mushola, pagar hitam)',
                          prefixIcon: const Icon(
                            LucideIcons.home,
                            color: AppColors.gold500,
                          ),
                          borderRadius: 12,
                          maxLines: 2,
                        ),
                        const SizedBox(height: 12),
                        CukonTextField(
                          controller: _phoneController,
                          labelText: 'Kontak WhatsApp',
                          hintText: 'Nomor WhatsApp Pemesan (08...)',
                          keyboardType: TextInputType.phone,
                          prefixIcon: const Icon(
                            LucideIcons.phone,
                            color: AppColors.gold500,
                          ),
                          borderRadius: 12,
                          validator: (value) {
                            final phone = value?.trim() ?? '';
                            if (phone.isEmpty) {
                              return 'Nomor HP penerima wajib diisi';
                            }
                            if (phone.replaceAll(RegExp(r'\D'), '').length <
                                8) {
                              return 'Masukkan nomor HP yang valid';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 20),
                        _buildServiceGuarantees(),
                        const SizedBox(height: 20),
                      ],
                    ),
                  ),
                ),
                _buildBottomBar(cart, totalCartPrice),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildGpsCard() {
    final position = _currentPosition;
    final isActive = position != null;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gray200),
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
          Row(
            children: [
              const Icon(
                LucideIcons.mapPin,
                color: AppColors.gold500,
                size: 21,
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Titik Lokasi Cukur Anda',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: AppColors.gray900,
                      ),
                    ),
                    const SizedBox(height: 5),
                    _GpsStatusBadge(
                      label: _isMapSelected
                          ? 'Titik Peta Dipilih'
                          : isActive
                          ? 'GPS Akurat'
                          : 'GPS belum terdeteksi',
                      isActive: isActive && !_isMapSelected,
                      isLoading: _isLoadingGps,
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: AppColors.gray50,
              borderRadius: BorderRadius.circular(10),
            ),
            child: _buildAddressLabel(position),
          ),
          if (_gpsError != null) ...[
            const SizedBox(height: 10),
            Text(
              _gpsError!,
              style: const TextStyle(
                fontSize: 12,
                height: 1.4,
                color: AppColors.statusDanger,
              ),
            ),
          ],
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _isLoadingGps ? null : _determinePosition,
                  icon: const Icon(Icons.refresh, size: 17),
                  label: const Text('Perbarui GPS'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.gold700,
                    side: const BorderSide(color: AppColors.gold200),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    textStyle: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _openLocationPicker,
                  icon: const Icon(LucideIcons.map, size: 17),
                  label: const Text('Pilih di Peta'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.gold700,
                    side: const BorderSide(color: AppColors.gold200),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    textStyle: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildAddressLabel(Position? position) {
    const textStyle = TextStyle(
      fontSize: 12,
      fontWeight: FontWeight.w600,
      color: AppColors.gray700,
    );
    if (_isLoadingAddress) {
      return const Row(
        children: [
          SizedBox(
            width: 14,
            height: 14,
            child: CircularProgressIndicator(
              strokeWidth: 2,
              color: AppColors.gold500,
            ),
          ),
          SizedBox(width: 8),
          Expanded(
            child: Text('Mencari nama jalan & alamat...', style: textStyle),
          ),
        ],
      );
    }
    if (_resolvedAddress != null) {
      return Text(_resolvedAddress!, style: textStyle);
    }
    return Text(
      position == null
          ? 'Koordinat akan tampil setelah GPS aktif'
          : 'Koordinat: ${position.latitude.toStringAsFixed(4)}, ${position.longitude.toStringAsFixed(4)}',
      style: textStyle,
    );
  }

  Widget _buildServiceGuarantees() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.gold50,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gold200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Jaminan Standar Layanan Cukon',
            style: TextStyle(
              color: AppColors.charcoal950,
              fontSize: 14,
              fontWeight: FontWeight.w700,
            ),
          ),
          SizedBox(height: 14),
          _GuaranteeRow(icon: Icons.bolt, title: 'Barber Terdekat Otomatis'),
          SizedBox(height: 12),
          _GuaranteeRow(
            icon: LucideIcons.scissors,
            title: 'Peralatan Higienis & Steril',
          ),
          SizedBox(height: 12),
          _GuaranteeRow(
            icon: Icons.timer_outlined,
            title: 'Estimasi Tiba 15–30 Menit',
          ),
        ],
      ),
    );
  }

  Widget _buildBottomBar(BookingCartState cart, int totalCartPrice) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 8, 16, 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.charcoal950,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: AppColors.charcoal950.withValues(alpha: 0.24),
            blurRadius: 18,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: LayoutBuilder(
          builder: (context, constraints) {
            final isNarrow = constraints.maxWidth < 360;
            final itemLabel = cart.productCount > 0
                ? '${cart.serviceCount} Layanan • ${cart.productCount} Produk'
                : '${cart.serviceCount} Layanan Dipilih';
            final summary = Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  itemLabel,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.gray300,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  _formatRupiah(totalCartPrice),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gold300,
                  ),
                ),
              ],
            );
            final button = CukonButton(
              label: 'Konfirmasi & Lanjut',
              icon: LucideIcons.arrowRight,
              iconPosition: CukonIconPosition.trailing,
              labelFontSize: 12,
              padding: const EdgeInsets.symmetric(horizontal: 8),
              onPressed: cart.serviceCount == 0 ? null : _handleNext,
            );

            if (isNarrow) {
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                mainAxisSize: MainAxisSize.min,
                children: [summary, const SizedBox(height: 10), button],
              );
            }

            return Row(
              children: [
                Expanded(child: summary),
                const SizedBox(width: 8),
                SizedBox(width: 164, child: button),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle({required this.title, required this.subtitle});

  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: const TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.w700,
            color: AppColors.gray900,
          ),
        ),
        const SizedBox(height: 3),
        Text(
          subtitle,
          style: const TextStyle(fontSize: 12, color: AppColors.gray500),
        ),
      ],
    );
  }
}

class _GpsStatusBadge extends StatelessWidget {
  const _GpsStatusBadge({
    required this.label,
    required this.isActive,
    required this.isLoading,
  });

  final String label;
  final bool isActive;
  final bool isLoading;

  @override
  Widget build(BuildContext context) {
    final color = isActive ? AppColors.statusSuccess : AppColors.gray500;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (isLoading && !isActive) ...[
          const SizedBox(
            width: 12,
            height: 12,
            child: CircularProgressIndicator(
              strokeWidth: 1.8,
              color: AppColors.gold500,
            ),
          ),
          const SizedBox(width: 6),
        ] else ...[
          Icon(Icons.circle, size: 8, color: color),
          const SizedBox(width: 6),
        ],
        Flexible(
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: isActive
                  ? AppColors.statusSuccess.withValues(alpha: 0.1)
                  : AppColors.gray100,
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              isLoading && !isActive ? 'Mencari GPS...' : label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: isLoading && !isActive ? AppColors.gold700 : color,
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class _GuaranteeRow extends StatelessWidget {
  const _GuaranteeRow({required this.icon, required this.title});

  final IconData icon;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Icon(icon, size: 18, color: AppColors.gold300),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            title,
            style: const TextStyle(
              color: AppColors.charcoal900,
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}
