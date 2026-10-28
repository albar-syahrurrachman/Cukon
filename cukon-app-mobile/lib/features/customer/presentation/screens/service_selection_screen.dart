import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/type_cast.dart';
import '../booking_cart_provider.dart';
import '../catalog_provider.dart';
import '../../domain/catalog_state.dart';

class ServiceSelectionScreen extends ConsumerStatefulWidget {
  final String? initialCategory;

  const ServiceSelectionScreen({super.key, this.initialCategory});

  @override
  ConsumerState<ServiceSelectionScreen> createState() =>
      _ServiceSelectionScreenState();
}

class _ServiceSelectionScreenState
    extends ConsumerState<ServiceSelectionScreen> {
  static const List<Map<String, dynamic>> _fallbackServices = [
    {
      'id': 1,
      'category': 'Haircut',
      'name': 'Cukur Reguler (Cukur Biasa)',
      'price': 15000,
      'estimated_duration_minutes': 30,
    },
    {
      'id': 2,
      'category': 'Haircut',
      'name': 'Cukur Anak-Anak',
      'price': 12000,
      'estimated_duration_minutes': 25,
    },
    {
      'id': 3,
      'category': 'Haircut',
      'name': 'Cukur + Cuci (Hair Wash)',
      'price': 20000,
      'estimated_duration_minutes': 40,
    },
    {
      'id': 4,
      'category': 'Shaving',
      'name': 'Cukur Jenggot & Kumis',
      'price': 8000,
      'estimated_duration_minutes': 15,
    },
    {
      'id': 5,
      'category': 'Styling',
      'name': 'Hair Styling + Pomade',
      'price': 5000,
      'estimated_duration_minutes': 10,
    },
  ];

  late String _selectedCategory;
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _selectedCategory = widget.initialCategory ?? 'Semua';
    _searchController.addListener(_updateSearchQuery);
  }

  void _updateSearchQuery() {
    setState(() {
      _searchQuery = _searchController.text.trim().toLowerCase();
    });
  }

  @override
  void dispose() {
    _searchController
      ..removeListener(_updateSearchQuery)
      ..dispose();
    super.dispose();
  }

  String _formatPrice(dynamic priceValue) {
    final price = priceValue is num
        ? priceValue.toInt()
        : int.tryParse(priceValue?.toString() ?? '') ?? 0;
    final digits = price.toString();
    final formatted = StringBuffer();
    for (var index = 0; index < digits.length; index++) {
      if (index > 0 && (digits.length - index) % 3 == 0) {
        formatted.write('.');
      }
      formatted.write(digits[index]);
    }
    return 'Rp $formatted';
  }

  num _calculateTotalPrice(
    BookingCartState cart,
    List<Map<String, dynamic>> services,
    List<Map<String, dynamic>> products,
  ) {
    num total = 0;
    for (final service in services) {
      if (cart.selectedServiceIds.contains(asInt(service['id']))) {
        final price = service['price'];
        total += price is num
            ? price
            : num.tryParse(price?.toString() ?? '') ?? 0;
      }
    }
    for (final product in products) {
      final quantity = cart.productQuantities[asInt(product['id'])] ?? 0;
      if (quantity > 0) {
        final price = product['price'];
        final numericPrice = price is num
            ? price
            : num.tryParse(price?.toString() ?? '') ?? 0;
        total += numericPrice * quantity;
      }
    }
    return total;
  }

  IconData _categoryIcon(String category) {
    final normalizedCategory = category.toLowerCase();
    if (normalizedCategory.contains('shav')) return LucideIcons.eye;
    if (normalizedCategory.contains('styl')) return LucideIcons.wind;
    if (normalizedCategory.contains('hair') ||
        normalizedCategory.contains('cukur')) {
      return LucideIcons.scissors;
    }
    return LucideIcons.sparkles;
  }

  @override
  Widget build(BuildContext context) {
    final catalogState = ref.watch(catalogProvider);
    final cart = ref.watch(bookingCartProvider);
    final servicesList =
        catalogState is CatalogLoaded && catalogState.services.isNotEmpty
        ? catalogState.services
        : _fallbackServices;
    final productsList = catalogState is CatalogLoaded
        ? catalogState.products
        : <Map<String, dynamic>>[];
    final hasCartItems = cart.selectedServiceIds.isNotEmpty;
    final categories = <String>{};
    for (final service in servicesList) {
      final category = service['category']?.toString().trim() ?? '';
      categories.add(category.isEmpty ? 'Lainnya' : category);
    }

    final filteredServices = servicesList.where((service) {
      final name = service['name']?.toString().toLowerCase() ?? '';
      final category = service['category']?.toString().toLowerCase() ?? '';
      final matchesSearch =
          _searchQuery.isEmpty ||
          name.contains(_searchQuery) ||
          category.contains(_searchQuery);
      final matchesCategory =
          _selectedCategory == 'Semua' ||
          category == _selectedCategory.toLowerCase();
      return matchesSearch && matchesCategory;
    }).toList();

    final groupedServices = <String, List<Map<String, dynamic>>>{};
    for (final service in filteredServices) {
      final category = service['category']?.toString().trim();
      final categoryName = category == null || category.isEmpty
          ? 'Lainnya'
          : category;
      groupedServices.putIfAbsent(categoryName, () => []).add(service);
    }

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.white,
        body: SafeArea(
          child: Container(
            color: AppColors.white,
            child: Stack(
              children: [
                Column(
                  children: [
                    _buildHeader(categories),
                    Expanded(
                      child: RefreshIndicator(
                        color: AppColors.gold500,
                        onRefresh: () =>
                            ref.read(catalogProvider.notifier).fetchCatalog(),
                        child: ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: EdgeInsets.fromLTRB(
                            16,
                            16,
                            16,
                            hasCartItems ? 120 : 24,
                          ),
                          children: [
                            if (filteredServices.isEmpty)
                              _buildEmptyState()
                            else
                              for (final entry in groupedServices.entries) ...[
                                _buildCategoryHeading(entry.key),
                                for (final service in entry.value)
                                  Padding(
                                    padding: const EdgeInsets.only(bottom: 10),
                                    child: _ServiceSelectionCard(
                                      title:
                                          service['name']?.toString() ??
                                          'Layanan',
                                      duration:
                                          service['estimated_duration_minutes']
                                              ?.toString() ??
                                          '-',
                                      price: _formatPrice(service['price']),
                                      icon: _categoryIcon(
                                        service['category']?.toString() ?? '',
                                      ),
                                      isSelected: cart.selectedServiceIds
                                          .contains(asInt(service['id'])),
                                      onTap: () => ref
                                          .read(bookingCartProvider.notifier)
                                          .toggleService(asInt(service['id'])),
                                    ),
                                  ),
                                const SizedBox(height: 8),
                              ],
                            if (productsList.isNotEmpty)
                              ..._buildProducts(productsList, cart),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
                if (hasCartItems)
                  Positioned(
                    left: 16,
                    right: 16,
                    bottom: 12,
                    child: _buildCartBar(cart, servicesList, productsList),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(Set<String> categories) {
    final categoryChips = [
      {'key': 'Semua', 'icon': LucideIcons.layoutGrid},
      ...categories.map(
        (category) => {'key': category, 'icon': _categoryIcon(category)},
      ),
    ];

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 14),
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(bottom: BorderSide(color: AppColors.gray100)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              IconButton(
                tooltip: 'Kembali',
                onPressed: () => Navigator.pop(context),
                icon: const Icon(
                  LucideIcons.arrowLeft,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(width: 4),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pilih Layanan Cukon',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: AppColors.gray900,
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Pilih minimal 1 layanan barber ke lokasi Anda',
                      style: TextStyle(fontSize: 12, color: AppColors.gray500),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _searchController,
            decoration: InputDecoration(
              hintText: 'Cari layanan...',
              prefixIcon: const Icon(
                LucideIcons.search,
                size: 18,
                color: AppColors.gray400,
              ),
              suffixIcon: _searchQuery.isEmpty
                  ? null
                  : IconButton(
                      onPressed: _searchController.clear,
                      icon: const Icon(
                        LucideIcons.x,
                        size: 16,
                        color: AppColors.gray400,
                      ),
                    ),
              filled: true,
              fillColor: AppColors.white,
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 12,
              ),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.gray200),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.gray200),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(
                  color: AppColors.gold500,
                  width: 1.5,
                ),
              ),
            ),
          ),
          const SizedBox(height: 12),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: categoryChips.map((chip) {
                final category = chip['key'] as String;
                final isSelected = _selectedCategory == category;
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    selected: isSelected,
                    showCheckmark: false,
                    avatar: Icon(
                      chip['icon'] as IconData,
                      size: 14,
                      color: isSelected ? AppColors.white : AppColors.gray700,
                    ),
                    label: Text(category),
                    labelStyle: TextStyle(
                      color: isSelected ? AppColors.white : AppColors.gray700,
                      fontSize: 13,
                      fontWeight: isSelected
                          ? FontWeight.w600
                          : FontWeight.w500,
                    ),
                    backgroundColor: AppColors.white,
                    selectedColor: AppColors.gold500,
                    side: BorderSide(
                      color: isSelected ? AppColors.gold500 : AppColors.gray200,
                    ),
                    onSelected: (_) {
                      setState(() => _selectedCategory = category);
                    },
                  ),
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCategoryHeading(String category) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 18,
            decoration: BoxDecoration(
              color: AppColors.gold500,
              borderRadius: BorderRadius.circular(3),
            ),
          ),
          const SizedBox(width: 8),
          Text(
            category,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.gray900,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyState() {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 56, horizontal: 24),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: const BoxDecoration(
              color: AppColors.gold50,
              shape: BoxShape.circle,
            ),
            child: const Icon(
              LucideIcons.scissors,
              size: 32,
              color: AppColors.gold500,
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'Tidak ada layanan ditemukan',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              color: AppColors.gray900,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Coba ubah kata kunci atau pilih kategori lain.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: AppColors.gray500),
          ),
        ],
      ),
    );
  }

  List<Widget> _buildProducts(
    List<Map<String, dynamic>> products,
    BookingCartState cart,
  ) {
    return [
      _buildCategoryHeading('Tambah Produk (Opsional)'),
      const Padding(
        padding: EdgeInsets.only(bottom: 12),
        child: Text(
          'Produk hanya bisa ditambahkan sebagai pelengkap layanan',
          style: TextStyle(fontSize: 12, color: AppColors.gray500),
        ),
      ),
      for (final product in products)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: _ProductSelectionCard(
            title: product['name']?.toString() ?? 'Produk',
            stock: product['stock']?.toString() ?? '-',
            price: _formatPrice(product['price']),
            quantity: cart.productQuantities[asInt(product['id'])] ?? 0,
            onDecrease: () => ref
                .read(bookingCartProvider.notifier)
                .removeProduct(asInt(product['id'])),
            onIncrease: () => ref
                .read(bookingCartProvider.notifier)
                .addProduct(asInt(product['id'])),
          ),
        ),
    ];
  }

  Widget _buildCartBar(
    BookingCartState cart,
    List<Map<String, dynamic>> services,
    List<Map<String, dynamic>> products,
  ) {
    return Container(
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
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  '${cart.selectedServiceIds.length} Layanan Dipilih',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.gray300,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  _formatPrice(_calculateTotalPrice(cart, services, products)),
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gold300,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          FilledButton.icon(
            onPressed: () {
              Navigator.pushNamed(context, '/booking-location');
            },
            icon: const Icon(LucideIcons.arrowRight, size: 16),
            label: const Text(
              'Lanjut Pemesanan',
              maxLines: 1,
              softWrap: false,
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
            ),
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.gold500,
              foregroundColor: AppColors.white,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 13),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _ServiceSelectionCard extends StatelessWidget {
  const _ServiceSelectionCard({
    required this.title,
    required this.duration,
    required this.price,
    required this.icon,
    required this.isSelected,
    required this.onTap,
  });

  final String title;
  final String duration;
  final String price;
  final IconData icon;
  final bool isSelected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.white,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: isSelected ? AppColors.gold500 : AppColors.gray200,
              width: isSelected ? 1.5 : 1,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.035),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Column(
            children: [
              Row(
                children: [
                  Container(
                    width: 42,
                    height: 42,
                    decoration: const BoxDecoration(
                      color: AppColors.gold50,
                      shape: BoxShape.circle,
                    ),
                    child: Icon(icon, size: 20, color: AppColors.gold500),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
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
                        const SizedBox(height: 5),
                        Row(
                          children: [
                            const Icon(
                              LucideIcons.clock3,
                              size: 14,
                              color: AppColors.gray500,
                            ),
                            const SizedBox(width: 5),
                            Text(
                              '$duration Menit',
                              style: const TextStyle(
                                fontSize: 12,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    price,
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.gold700,
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 7,
                    ),
                    decoration: BoxDecoration(
                      color: isSelected ? AppColors.gold500 : AppColors.white,
                      borderRadius: BorderRadius.circular(9),
                      border: Border.all(
                        color: isSelected
                            ? AppColors.gold500
                            : AppColors.gold500,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (isSelected) ...[
                          const Icon(
                            LucideIcons.check,
                            size: 14,
                            color: AppColors.white,
                          ),
                          const SizedBox(width: 5),
                        ] else ...[
                          const Icon(
                            LucideIcons.plus,
                            size: 14,
                            color: AppColors.gold500,
                          ),
                          const SizedBox(width: 5),
                        ],
                        Text(
                          isSelected ? 'Dipilih' : 'Pilih',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: isSelected
                                ? AppColors.white
                                : AppColors.gold500,
                          ),
                        ),
                      ],
                    ),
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

class _ProductSelectionCard extends StatelessWidget {
  const _ProductSelectionCard({
    required this.title,
    required this.stock,
    required this.price,
    required this.quantity,
    required this.onDecrease,
    required this.onIncrease,
  });

  final String title;
  final String stock;
  final String price;
  final int quantity;
  final VoidCallback onDecrease;
  final VoidCallback onIncrease;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Row(
        children: [
          const CircleAvatar(
            backgroundColor: AppColors.gold50,
            child: Icon(
              LucideIcons.package,
              color: AppColors.gold500,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Stok: $stock • $price',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.gray500,
                  ),
                ),
              ],
            ),
          ),
          _QuantityButton(icon: LucideIcons.minus, onTap: onDecrease),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 9),
            child: Text(
              '$quantity',
              style: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
          ),
          _QuantityButton(icon: LucideIcons.plus, onTap: onIncrease),
        ],
      ),
    );
  }
}

class _QuantityButton extends StatelessWidget {
  const _QuantityButton({required this.icon, required this.onTap});

  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 30,
      height: 30,
      child: IconButton(
        onPressed: onTap,
        padding: EdgeInsets.zero,
        constraints: const BoxConstraints(),
        style: IconButton.styleFrom(
          foregroundColor: AppColors.gold700,
          side: const BorderSide(color: AppColors.gray200),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(7)),
        ),
        icon: Icon(icon, size: 16),
      ),
    );
  }
}
