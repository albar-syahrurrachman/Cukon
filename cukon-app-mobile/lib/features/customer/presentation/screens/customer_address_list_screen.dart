import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geocoding/geocoding.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/constants/api_endpoints.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import 'cukon_location_picker_screen.dart';

class CustomerAddressListScreen extends ConsumerStatefulWidget {
  const CustomerAddressListScreen({
    super.key,
    this.isSelectMode = false,
    this.currentAddressDetail,
  });

  final bool isSelectMode;
  final String? currentAddressDetail;

  @override
  ConsumerState<CustomerAddressListScreen> createState() =>
      _CustomerAddressListScreenState();
}

class _CustomerAddressListScreenState
    extends ConsumerState<CustomerAddressListScreen>
    with WidgetsBindingObserver {
  static const _storageKey = 'customer_saved_addresses';

  List<_SavedAddress> _addresses = [];
  bool _isLoading = true;
  bool _isSaving = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadAddresses();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) {
      _loadAddresses(silent: true);
    }
  }

  Future<void> _loadAddresses({bool silent = false}) async {
    late final List<_SavedAddress> addresses;
    try {
      final response = await ref
          .read(dioClientProvider)
          .dio
          .get(ApiEndpoints.customerAddresses);
      final responseData = response.data;
      final data = responseData is Map ? responseData['data'] : null;
      if (data is! List) {
        throw const FormatException('Format daftar alamat tidak valid.');
      }
      addresses = data
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data alamat tidak valid.');
            }
            return _SavedAddress.fromJson(Map<String, dynamic>.from(item));
          })
          .toList(growable: true);
    } catch (error, stackTrace) {
      debugPrint('Unable to load addresses from server: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (silent) return;
      try {
        final addresses = await _readCachedAddresses();
        if (!mounted) return;
        setState(() {
          _addresses = addresses;
          _isLoading = false;
        });
        if (addresses.isEmpty) {
          _showMessage('Daftar alamat gagal dimuat. Silakan coba lagi.');
        }
      } catch (cacheError, cacheStackTrace) {
        debugPrint('Unable to load cached addresses: $cacheError');
        debugPrintStack(stackTrace: cacheStackTrace);
        if (!mounted) return;
        setState(() => _isLoading = false);
        _showMessage('Daftar alamat gagal dimuat. Silakan coba lagi.');
      }
      return;
    }

    if (!mounted) return;
    setState(() {
      _addresses = addresses;
      _isLoading = false;
    });
    try {
      await _cacheAddresses(addresses);
    } catch (error, stackTrace) {
      debugPrint('Unable to cache addresses: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (mounted && !silent) {
        _showMessage('Alamat dimuat, tetapi cadangan offline gagal disimpan.');
      }
    }
  }

  Future<void> _addAddress() async {
    final selectedLocation = await Navigator.push<LatLng>(
      context,
      MaterialPageRoute<LatLng>(
        builder: (_) => const CukonLocationPickerScreen(),
      ),
    );
    if (selectedLocation == null || !mounted) return;

    final address = await showModalBottomSheet<_SavedAddress>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) => _AddAddressSheet(initialLocation: selectedLocation),
    );
    if (address == null || !mounted) return;

    if (_isSaving) return;
    setState(() => _isSaving = true);
    try {
      await ref
          .read(dioClientProvider)
          .dio
          .post(
            ApiEndpoints.customerAddresses,
            data: {
              'label': address.label,
              'detail': address.detail,
              'lat': address.latitude,
              'lng': address.longitude,
              'landmark': address.landmark,
            },
          );
      await _loadAddresses();
      if (!mounted) return;
      CukonNotification.showSuccess(
        context,
        message: 'Alamat baru berhasil disimpan.',
      );
    } catch (error, stackTrace) {
      debugPrint('Unable to save address to server: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (mounted) {
        _showMessage('Alamat gagal disimpan. Silakan coba lagi.');
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Future<void> _deleteAddress(int index) async {
    final address = _addresses[index];
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: AppColors.white,
        title: const Text('Hapus Alamat?'),
        content: Text(
          'Alamat "${address.label}" akan dihapus dari daftar Anda.',
          style: const TextStyle(color: AppColors.gray600, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text(
              'Hapus',
              style: TextStyle(color: AppColors.statusDanger),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    if (_isSaving) return;
    setState(() => _isSaving = true);
    try {
      if (address.id != null) {
        await ref
            .read(dioClientProvider)
            .dio
            .delete(ApiEndpoints.customerAddress(address.id!));
      }
      final updatedAddresses = [..._addresses]..removeAt(index);
      await _cacheAddresses(updatedAddresses);
      if (!mounted) return;
      setState(() => _addresses = updatedAddresses);
      CukonNotification.showSuccess(
        context,
        message: 'Alamat berhasil dihapus.',
      );
    } catch (error, stackTrace) {
      debugPrint('Unable to delete address: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (mounted) _showMessage('Alamat gagal dihapus. Silakan coba lagi.');
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Future<void> _makePrimary(int index) async {
    if (_isSaving || index == 0) return;
    final updatedAddresses = [..._addresses];
    final address = updatedAddresses.removeAt(index);
    updatedAddresses.insert(0, address);

    final saved = await _saveAddresses(updatedAddresses);
    if (saved && mounted) {
      CukonNotification.showSuccess(
        context,
        message: 'Alamat utama berhasil diperbarui.',
      );
    }
  }

  Future<bool> _saveAddresses(List<_SavedAddress> addresses) async {
    if (_isSaving) return false;
    setState(() => _isSaving = true);
    try {
      await _cacheAddresses(addresses);
      if (!mounted) return false;
      setState(() => _addresses = addresses);
      return true;
    } catch (error, stackTrace) {
      debugPrint('Unable to save addresses: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return false;
      _showMessage('Alamat gagal disimpan. Silakan coba lagi.');
      return false;
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Future<List<_SavedAddress>> _readCachedAddresses() async {
    final preferences = await SharedPreferences.getInstance();
    final storedAddresses = preferences.getString(_storageKey);
    if (storedAddresses == null) return [];

    final decoded = jsonDecode(storedAddresses);
    if (decoded is! List) {
      throw const FormatException('Format daftar alamat tidak valid.');
    }
    return decoded
        .map((item) {
          if (item is! Map) {
            throw const FormatException('Data alamat tidak valid.');
          }
          return _SavedAddress.fromJson(Map<String, dynamic>.from(item));
        })
        .toList(growable: true);
  }

  Future<void> _cacheAddresses(List<_SavedAddress> addresses) async {
    final preferences = await SharedPreferences.getInstance();
    final saved = await preferences.setString(
      _storageKey,
      jsonEncode(addresses.map((address) => address.toJson()).toList()),
    );
    if (!saved) {
      throw StateError('Alamat tidak dapat disimpan ke perangkat.');
    }
  }

  void _showMessage(String message) {
    CukonNotification.showError(context, message: message);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        title: Text(
          widget.isSelectMode ? 'Pilih Alamat Cukur' : 'Daftar Alamat',
          style: const TextStyle(
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppColors.gold500),
            )
          : RefreshIndicator(
              color: AppColors.gold500,
              onRefresh: () => _loadAddresses(silent: true),
              child: ListView.separated(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              itemCount: _addresses.isEmpty ? 2 : _addresses.length + 1,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (context, index) {
                if (index == 0) return const _ServiceAddressHeroCard();
                if (_addresses.isEmpty) return _buildEmptyState();

                final addressIndex = index - 1;
                final address = _addresses[addressIndex];
                final currentAddressDetail = widget.currentAddressDetail;
                final isSelected =
                    widget.isSelectMode &&
                    currentAddressDetail != null &&
                    currentAddressDetail.isNotEmpty &&
                    address.detail.trim().toLowerCase() ==
                        currentAddressDetail.trim().toLowerCase();
                return _AddressCard(
                  address: address,
                  isPrimary: addressIndex == 0,
                  showSelection: widget.isSelectMode,
                  isSelected: isSelected,
                  onSelect: widget.isSelectMode
                      ? () {
                          Navigator.of(context).pop({
                            'label': address.label,
                            'address': address.detail,
                            'landmark': address.landmark,
                            'phone': '',
                            'lat': address.latitude,
                            'lng': address.longitude,
                          });
                        }
                      : null,
                  onMakePrimary: _isSaving || addressIndex == 0
                      ? null
                      : () => _makePrimary(addressIndex),
                  onDelete: _isSaving
                      ? null
                      : () => _deleteAddress(addressIndex),
                );
              },
            ),
          ),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
          child: FilledButton.icon(
            onPressed: _isSaving ? null : _addAddress,
            icon: const Icon(LucideIcons.plus, size: 18),
            label: const Text('Tambah Alamat Baru'),
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.gold500,
              foregroundColor: AppColors.white,
              minimumSize: const Size.fromHeight(50),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14),
              ),
              textStyle: const TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: const BoxDecoration(
                color: AppColors.gold50,
                shape: BoxShape.circle,
              ),
              child: const Icon(
                LucideIcons.mapPin,
                color: AppColors.gold700,
                size: 28,
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Belum Ada Alamat Tersimpan',
              style: TextStyle(
                color: AppColors.gray900,
                fontSize: 16,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'Tambahkan alamat rumah, kantor, atau kost untuk memudahkan '
              'barber menemukan lokasimu.',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: AppColors.gray500,
                fontSize: 13,
                height: 1.5,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _AddressCard extends StatelessWidget {
  const _AddressCard({
    required this.address,
    required this.isPrimary,
    required this.showSelection,
    required this.isSelected,
    required this.onSelect,
    required this.onMakePrimary,
    required this.onDelete,
  });

  final _SavedAddress address;
  final bool isPrimary;
  final bool showSelection;
  final bool isSelected;
  final VoidCallback? onSelect;
  final VoidCallback? onMakePrimary;
  final VoidCallback? onDelete;

  IconData get _addressIcon {
    final label = address.label.toLowerCase();
    if (label.contains('rumah')) return LucideIcons.home;
    if (label.contains('kantor') || label.contains('office')) {
      return LucideIcons.building2;
    }
    return LucideIcons.mapPin;
  }

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.white,
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        onTap: onSelect,
        borderRadius: BorderRadius.circular(18),
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.transparent,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(
              color: isSelected
                  ? AppColors.gold500
                  : isPrimary
                  ? AppColors.gold500.withValues(alpha: 0.45)
                  : AppColors.gray200,
              width: isSelected ? 1.8 : 1,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.035),
                blurRadius: 14,
                offset: const Offset(0, 5),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 46,
                    height: 46,
                    decoration: BoxDecoration(
                      color: AppColors.gold50,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(
                      _addressIcon,
                      color: AppColors.gold700,
                      size: 21,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Text(
                              address.label,
                              style: const TextStyle(
                                color: AppColors.gray900,
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            if (isPrimary)
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.gold50,
                                  border: Border.all(
                                    color: AppColors.gold500.withValues(
                                      alpha: 0.25,
                                    ),
                                  ),
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: const Text(
                                  'Alamat Utama',
                                  style: TextStyle(
                                    color: AppColors.gold700,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          address.detail,
                          style: const TextStyle(
                            color: AppColors.gray700,
                            fontSize: 14,
                            height: 1.55,
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (showSelection) ...[
                    const SizedBox(width: 8),
                    Icon(
                      isSelected
                          ? LucideIcons.checkCircle2
                          : LucideIcons.circle,
                      color: isSelected ? AppColors.gold500 : AppColors.gray300,
                      size: 21,
                    ),
                  ],
                ],
              ),
              if (isSelected) ...[
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.gold50,
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    '✓ Dipakai Saat Ini',
                    style: TextStyle(
                      color: AppColors.gold700,
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
              if (address.landmark.isNotEmpty) ...[
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 10,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.gray50,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Padding(
                        padding: EdgeInsets.only(top: 2),
                        child: Icon(
                          LucideIcons.compass,
                          color: AppColors.gray500,
                          size: 15,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          address.landmark,
                          style: const TextStyle(
                            color: AppColors.gray600,
                            fontSize: 12,
                            height: 1.45,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (address.latitude != null && address.longitude != null) ...[
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.statusSuccess.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        LucideIcons.mapPin,
                        size: 13,
                        color: AppColors.statusSuccess,
                      ),
                      SizedBox(width: 5),
                      Text(
                        'Titik Peta Tersedia',
                        style: TextStyle(
                          color: AppColors.statusSuccess,
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 14),
              const Divider(height: 1, color: AppColors.gray100),
              const SizedBox(height: 8),
              Row(
                children: [
                  if (!isPrimary)
                    TextButton.icon(
                      onPressed: onMakePrimary,
                      style: TextButton.styleFrom(
                        foregroundColor: AppColors.gold700,
                        padding: const EdgeInsets.symmetric(horizontal: 4),
                        visualDensity: VisualDensity.compact,
                      ),
                      icon: const Icon(LucideIcons.star, size: 16),
                      label: const Text(
                        'Jadikan Alamat Utama',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 12,
                        ),
                      ),
                    )
                  else
                    const Expanded(
                      child: Text(
                        'Digunakan sebagai alamat utama',
                        style: TextStyle(
                          color: AppColors.gray500,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  if (!isPrimary) const Spacer(),
                  IconButton(
                    tooltip: 'Hapus alamat',
                    onPressed: onDelete,
                    style: IconButton.styleFrom(
                      backgroundColor: AppColors.statusDanger.withValues(
                        alpha: 0.08,
                      ),
                      foregroundColor: AppColors.statusDanger,
                      minimumSize: const Size(38, 38),
                      fixedSize: const Size(38, 38),
                    ),
                    icon: const Icon(LucideIcons.trash2, size: 17),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ServiceAddressHeroCard extends StatelessWidget {
  const _ServiceAddressHeroCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.gray200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 14,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(
              color: AppColors.gold50,
              borderRadius: BorderRadius.circular(14),
            ),
            child: const Icon(
              LucideIcons.mapPin,
              color: AppColors.gold700,
              size: 23,
            ),
          ),
          const SizedBox(width: 14),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Alamat Layanan Barber',
                  style: TextStyle(
                    color: AppColors.gray900,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                SizedBox(height: 6),
                Text(
                  'Simpan alamat tempat tinggal, kantor, atau lokasi lainnya '
                  'untuk memudahkan barber datang ke lokasi Anda.',
                  style: TextStyle(
                    color: AppColors.gray600,
                    fontSize: 13,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _AddAddressSheet extends StatefulWidget {
  const _AddAddressSheet({required this.initialLocation});

  final LatLng? initialLocation;

  @override
  State<_AddAddressSheet> createState() => _AddAddressSheetState();
}

class _AddAddressSheetState extends State<_AddAddressSheet> {
  final _formKey = GlobalKey<FormState>();
  final _labelController = TextEditingController();
  final _detailController = TextEditingController();
  final _landmarkController = TextEditingController();
  LatLng? _selectedLocation;
  String? _resolvedAddress;
  bool _isLoadingAddress = false;
  bool _hasManuallyEditedDetail = false;
  int _addressRequestId = 0;

  @override
  void initState() {
    super.initState();
    _selectedLocation = widget.initialLocation;
    final location = _selectedLocation;
    if (location != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        unawaited(_fetchAddress(location));
      });
    }
  }

  @override
  void dispose() {
    _labelController.dispose();
    _detailController.dispose();
    _landmarkController.dispose();
    super.dispose();
  }

  void _submit() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final location = _selectedLocation;
    if (location == null) return;
    Navigator.of(context).pop(
      _SavedAddress(
        label: _labelController.text.trim(),
        detail: _detailController.text.trim(),
        landmark: _landmarkController.text.trim(),
        latitude: location.latitude,
        longitude: location.longitude,
      ),
    );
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

    final parts = <String>[];
    for (final raw in [
      street,
      place.subLocality,
      place.locality,
      place.subAdministrativeArea,
      place.administrativeArea,
    ]) {
      final part = raw?.trim();
      if (part != null && part.isNotEmpty && !parts.contains(part)) {
        parts.add(part);
      }
    }
    return parts.join(', ');
  }

  Future<void> _fetchAddress(LatLng location) async {
    if (!mounted) return;
    final requestId = ++_addressRequestId;
    setState(() {
      _isLoadingAddress = true;
      _resolvedAddress = null;
    });

    try {
      final placemarks = await Geocoding().placemarkFromCoordinates(
        location.latitude,
        location.longitude,
      );
      if (!mounted || requestId != _addressRequestId) return;
      final address = placemarks.isEmpty
          ? ''
          : _formatPlacemarkAddress(placemarks.first);
      setState(() {
        _resolvedAddress = address.isEmpty ? null : address;
        if (address.isNotEmpty && !_hasManuallyEditedDetail) {
          _detailController.text = address;
        }
      });
    } catch (error, stackTrace) {
      debugPrint('Gagal mencari alamat titik tersimpan: $error');
      debugPrintStack(stackTrace: stackTrace);
    } finally {
      if (mounted && requestId == _addressRequestId) {
        setState(() => _isLoadingAddress = false);
      }
    }
  }

  Future<void> _changeLocation() async {
    final selectedLocation = await Navigator.of(context).push<LatLng>(
      MaterialPageRoute<LatLng>(
        builder: (_) =>
            CukonLocationPickerScreen(initialLocation: _selectedLocation),
      ),
    );
    if (!mounted || selectedLocation == null) return;

    setState(() {
      _selectedLocation = selectedLocation;
      _resolvedAddress = null;
      _hasManuallyEditedDetail = false;
    });
    unawaited(_fetchAddress(selectedLocation));
  }

  Widget _buildLocationPreview() {
    final location = _selectedLocation;
    final coordinates = location == null
        ? 'Titik lokasi belum dipilih'
        : '${location.latitude.toStringAsFixed(6)}, '
              '${location.longitude.toStringAsFixed(6)}';

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.gold50,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gold200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                LucideIcons.mapPin,
                color: AppColors.gold700,
                size: 20,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Titik Lokasi Alamat',
                      style: TextStyle(
                        color: AppColors.gray900,
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 4),
                    if (_isLoadingAddress)
                      const Row(
                        children: [
                          SizedBox(
                            width: 13,
                            height: 13,
                            child: CircularProgressIndicator(
                              strokeWidth: 1.8,
                              color: AppColors.gold500,
                            ),
                          ),
                          SizedBox(width: 7),
                          Expanded(
                            child: Text(
                              'Mencari nama jalan dan wilayah...',
                              style: TextStyle(
                                color: AppColors.gray600,
                                fontSize: 11,
                              ),
                            ),
                          ),
                        ],
                      )
                    else
                      Text(
                        _resolvedAddress ?? coordinates,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: AppColors.gray600,
                          fontSize: 11,
                          height: 1.4,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(
              onPressed: _changeLocation,
              style: TextButton.styleFrom(
                foregroundColor: AppColors.gold700,
                visualDensity: VisualDensity.compact,
                padding: const EdgeInsets.symmetric(horizontal: 8),
              ),
              child: const Text(
                'Ubah di Peta',
                style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          20,
          20,
          MediaQuery.viewInsetsOf(context).bottom + 20,
        ),
        child: Form(
          key: _formKey,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 38,
                    height: 4,
                    decoration: BoxDecoration(
                      color: AppColors.gray200,
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
                const SizedBox(height: 20),
                const Text(
                  'Tambah Alamat Baru',
                  style: TextStyle(
                    color: AppColors.gray900,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 16),
                _buildLocationPreview(),
                const SizedBox(height: 16),
                const Text(
                  'Pilih label cepat',
                  style: TextStyle(
                    color: AppColors.gray700,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  children: ['Rumah', 'Kantor', 'Kost']
                      .map(
                        (label) => ActionChip(
                          label: Text(label),
                          onPressed: () {
                            _labelController.text = label;
                            _labelController.selection =
                                TextSelection.collapsed(offset: label.length);
                          },
                          backgroundColor: AppColors.gold50,
                          side: BorderSide(
                            color: AppColors.gold500.withValues(alpha: 0.2),
                          ),
                          labelStyle: const TextStyle(
                            color: AppColors.gold700,
                            fontWeight: FontWeight.w600,
                            fontSize: 12,
                          ),
                          visualDensity: VisualDensity.compact,
                        ),
                      )
                      .toList(),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _labelController,
                  textCapitalization: TextCapitalization.words,
                  decoration: const InputDecoration(
                    labelText: 'Label Alamat',
                    hintText: 'Rumah, Kantor, atau Kost',
                    prefixIcon: Icon(LucideIcons.tag),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.all(Radius.circular(12)),
                    ),
                  ),
                  validator: (value) => value == null || value.trim().isEmpty
                      ? 'Label alamat wajib diisi.'
                      : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _detailController,
                  textCapitalization: TextCapitalization.sentences,
                  minLines: 2,
                  maxLines: 3,
                  decoration: const InputDecoration(
                    labelText: 'Detail Jalan / Nomor',
                    hintText: 'Nama jalan, nomor rumah, kelurahan, kota',
                    prefixIcon: Icon(LucideIcons.mapPin),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.all(Radius.circular(12)),
                    ),
                    alignLabelWithHint: true,
                  ),
                  onChanged: (_) => _hasManuallyEditedDetail = true,
                  validator: (value) => value == null || value.trim().isEmpty
                      ? 'Detail alamat wajib diisi.'
                      : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _landmarkController,
                  textCapitalization: TextCapitalization.sentences,
                  decoration: const InputDecoration(
                    labelText: 'Catatan Patokan (Opsional)',
                    hintText: 'Contoh: pagar hitam, dekat minimarket',
                    prefixIcon: Icon(LucideIcons.navigation),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.all(Radius.circular(12)),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                FilledButton(
                  onPressed: _submit,
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.gold500,
                    foregroundColor: AppColors.white,
                    minimumSize: const Size.fromHeight(48),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    textStyle: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  child: const Text('Simpan Alamat'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _SavedAddress {
  const _SavedAddress({
    this.id,
    required this.label,
    required this.detail,
    required this.landmark,
    this.latitude,
    this.longitude,
  });

  final int? id;
  final String label;
  final String detail;
  final String landmark;
  final double? latitude;
  final double? longitude;

  Map<String, dynamic> toJson() => {
    'id': id,
    'label': label,
    'detail': detail,
    'landmark': landmark,
    'lat': latitude,
    'lng': longitude,
  };

  factory _SavedAddress.fromJson(Map<String, dynamic> json) {
    return _SavedAddress(
      id: _readId(json['id']),
      label: _readRequiredString(json, 'label'),
      detail: _readRequiredString(json, 'detail'),
      landmark: json['landmark'] is String ? json['landmark'] as String : '',
      latitude: _readCoordinate(json['lat'] ?? json['latitude']),
      longitude: _readCoordinate(json['lng'] ?? json['longitude']),
    );
  }

  static int? _readId(dynamic value) {
    if (value is int) return value;
    return value is String ? int.tryParse(value) : null;
  }

  static double? _readCoordinate(dynamic value) {
    if (value is num) return value.toDouble();
    return value is String ? double.tryParse(value) : null;
  }

  static String _readRequiredString(Map<String, dynamic> json, String key) {
    final value = json[key];
    if (value is! String || value.trim().isEmpty) {
      throw FormatException('Data $key pada alamat tidak valid.');
    }
    return value;
  }
}
