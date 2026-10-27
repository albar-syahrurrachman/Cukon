import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../../core/constants/app_colors.dart';

class CustomerAddressListScreen extends StatefulWidget {
  const CustomerAddressListScreen({super.key});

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

    await _saveAddresses([..._addresses, address]);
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
    await _saveAddresses(updatedAddresses);
  }

  Future<void> _saveAddresses(List<_SavedAddress> addresses) async {
    if (_isSaving) return;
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
      if (!mounted) return;
      setState(() => _addresses = addresses);
    } catch (error, stackTrace) {
      debugPrint('Unable to save addresses: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      _showMessage('Alamat gagal disimpan. Silakan coba lagi.');
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: AppColors.statusDanger,
      ),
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
        title: const Text(
          'Daftar Alamat',
          style: TextStyle(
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
          : _addresses.isEmpty
          ? _buildEmptyState()
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              itemCount: _addresses.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (context, index) => _AddressCard(
                address: _addresses[index],
                isPrimary: index == 0,
                onDelete: () => _deleteAddress(index),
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
    required this.onDelete,
  });

  final _SavedAddress address;
  final bool isPrimary;
  final VoidCallback onDelete;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: AppColors.gray200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: AppColors.gold50,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(
                LucideIcons.mapPin,
                color: AppColors.gold700,
                size: 20,
              ),
            ),
            const SizedBox(width: 12),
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
                          fontSize: 15,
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
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: const Text(
                            'Alamat Utama',
                            style: TextStyle(
                              color: AppColors.gold700,
                              fontSize: 10,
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
                      fontSize: 13,
                      height: 1.45,
                    ),
                  ),
                  if (address.landmark.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Patokan: ${address.landmark}',
                      style: const TextStyle(
                        color: AppColors.gray500,
                        fontSize: 12,
                        height: 1.4,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            IconButton(
              tooltip: 'Hapus alamat',
              onPressed: onDelete,
              icon: const Icon(
                LucideIcons.trash2,
                size: 18,
                color: AppColors.statusDanger,
              ),
            ),
          ],
        ),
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
                TextFormField(
                  controller: _labelController,
                  textCapitalization: TextCapitalization.words,
                  decoration: const InputDecoration(
                    labelText: 'Label Alamat',
                    hintText: 'Rumah, Kantor, atau Kost',
                    prefixIcon: Icon(LucideIcons.tag),
                    border: OutlineInputBorder(),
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
                    border: OutlineInputBorder(),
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
                    border: OutlineInputBorder(),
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
