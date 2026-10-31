import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';

class CustomerAddressListScreen extends StatefulWidget {
  const CustomerAddressListScreen({
    super.key,
    this.isSelectMode = false,
  });

  final bool isSelectMode;

  @override
  State<CustomerAddressListScreen> createState() =>
      _CustomerAddressListScreenState();
}

class _CustomerAddressListScreenState extends State<CustomerAddressListScreen> {
  static const _storageKey = 'customer_saved_addresses';

  List<_SavedAddress> _addresses = [];
  bool _isLoading = true;
  bool _isSaving = false;

  @override
  void initState() {
    super.initState();
    _loadAddresses();
  }

  Future<void> _loadAddresses() async {
    try {
      final preferences = await SharedPreferences.getInstance();
      final storedAddresses = preferences.getString(_storageKey);
      if (storedAddresses == null) {
        if (mounted) setState(() => _isLoading = false);
        return;
      }

      final decoded = jsonDecode(storedAddresses);
      if (decoded is! List) {
        throw const FormatException('Format daftar alamat tidak valid.');
      }

      final addresses = decoded
          .map((item) {
            if (item is! Map) {
              throw const FormatException('Data alamat tidak valid.');
            }
            return _SavedAddress.fromJson(Map<String, dynamic>.from(item));
          })
          .toList(growable: true);

      if (!mounted) return;
      setState(() {
        _addresses = addresses;
        _isLoading = false;
      });
    } catch (error, stackTrace) {
      debugPrint('Unable to load saved addresses: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      setState(() => _isLoading = false);
      _showMessage('Daftar alamat gagal dimuat. Silakan coba lagi.');
    }
  }

  Future<void> _addAddress() async {
    final address = await showModalBottomSheet<_SavedAddress>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) => const _AddAddressSheet(),
    );
    if (address == null || !mounted) return;

    final saved = await _saveAddresses([..._addresses, address]);
    if (saved && mounted) {
      CukonNotification.showSuccess(
        context,
        message: 'Alamat baru berhasil disimpan.',
      );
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

    final updatedAddresses = [..._addresses]..removeAt(index);
    final saved = await _saveAddresses(updatedAddresses);
    if (saved && mounted) {
      CukonNotification.showSuccess(
        context,
        message: 'Alamat berhasil dihapus.',
      );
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
      final preferences = await SharedPreferences.getInstance();
      final saved = await preferences.setString(
        _storageKey,
        jsonEncode(addresses.map((address) => address.toJson()).toList()),
      );
      if (!saved) {
        throw StateError('Alamat tidak dapat disimpan ke perangkat.');
      }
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

  void _showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: AppColors.statusDanger),
    );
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
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              itemCount: _addresses.isEmpty ? 2 : _addresses.length + 1,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (context, index) {
                if (index == 0) return const _ServiceAddressHeroCard();
                if (_addresses.isEmpty) return _buildEmptyState();

                final addressIndex = index - 1;
                return _AddressCard(
                  address: _addresses[addressIndex],
                  isPrimary: addressIndex == 0,
                  onSelect: widget.isSelectMode
                      ? () {
                          final address = _addresses[addressIndex];
                          Navigator.of(context).pop({
                            'label': address.label,
                            'address': address.detail,
                            'landmark': address.landmark,
                            'phone': '',
                            'lat': null,
                            'lng': null,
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
    required this.onSelect,
    required this.onMakePrimary,
    required this.onDelete,
  });

  final _SavedAddress address;
  final bool isPrimary;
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
              color: isPrimary
                  ? AppColors.gold500.withValues(alpha: 0.45)
                  : AppColors.gray200,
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
                ],
              ),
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
              if (onSelect == null) ...[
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
  const _AddAddressSheet();

  @override
  State<_AddAddressSheet> createState() => _AddAddressSheetState();
}

class _AddAddressSheetState extends State<_AddAddressSheet> {
  final _formKey = GlobalKey<FormState>();
  final _labelController = TextEditingController();
  final _detailController = TextEditingController();
  final _landmarkController = TextEditingController();

  @override
  void dispose() {
    _labelController.dispose();
    _detailController.dispose();
    _landmarkController.dispose();
    super.dispose();
  }

  void _submit() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    Navigator.of(context).pop(
      _SavedAddress(
        label: _labelController.text.trim(),
        detail: _detailController.text.trim(),
        landmark: _landmarkController.text.trim(),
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
    required this.label,
    required this.detail,
    required this.landmark,
  });

  final String label;
  final String detail;
  final String landmark;

  Map<String, String> toJson() => {
    'label': label,
    'detail': detail,
    'landmark': landmark,
  };

  factory _SavedAddress.fromJson(Map<String, dynamic> json) {
    return _SavedAddress(
      label: _readRequiredString(json, 'label'),
      detail: _readRequiredString(json, 'detail'),
      landmark: json['landmark'] is String ? json['landmark'] as String : '',
    );
  }

  static String _readRequiredString(Map<String, dynamic> json, String key) {
    final value = json[key];
    if (value is! String || value.trim().isEmpty) {
      throw FormatException('Data $key pada alamat tidak valid.');
    }
    return value;
  }
}
