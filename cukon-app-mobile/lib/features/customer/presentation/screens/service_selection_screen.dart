import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/type_cast.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/service_card.dart';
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

class _ServiceSelectionScreenState extends ConsumerState<ServiceSelectionScreen>
    with TickerProviderStateMixin {
  late String _selectedCategory;
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';

  late final AnimationController _entranceController;
  late final Animation<double> _fadeIn;
  late final Animation<Offset> _slideIn;

  final List<Map<String, dynamic>> _categories = [
    {'key': 'Semua', 'label': 'Semua', 'icon': LucideIcons.layoutGrid},
    {'key': 'Haircut', 'label': 'Haircut', 'icon': LucideIcons.scissors},
    {'key': 'Shaving', 'label': 'Shaving', 'icon': LucideIcons.eye},
    {'key': 'Styling', 'label': 'Styling', 'icon': LucideIcons.wind},
    {'key': 'Lainnya', 'label': 'Lainnya', 'icon': LucideIcons.moreHorizontal},
  ];

  @override
  void initState() {
    super.initState();
    _selectedCategory = widget.initialCategory ?? 'Semua';

    _entranceController = AnimationController(
      duration: const Duration(milliseconds: 450),
      vsync: this,
    );

    _fadeIn = CurvedAnimation(
      parent: _entranceController,
      curve: const Interval(0.0, 0.8, curve: Curves.easeOut),
    );

    _slideIn = Tween<Offset>(begin: const Offset(0, 0.08), end: Offset.zero)
        .animate(
          CurvedAnimation(
            parent: _entranceController,
            curve: const Interval(0.0, 0.7, curve: Curves.easeOutCubic),
          ),
        );

    _entranceController.forward();

    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _entranceController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  String _formatPrice(dynamic priceVal) {
    final num price = priceVal is num
        ? priceVal
        : (num.tryParse(priceVal?.toString() ?? '') ?? 0);
    final intValue = price.toInt();
    final chars = intValue.toString().split('').reversed.toList();
    final buffer = StringBuffer('Rp ');
    for (var i = chars.length - 1; i >= 0; i--) {
      buffer.write(chars[i]);
      if (i > 0 && i % 3 == 0) buffer.write('.');
    }
    return buffer.toString();
  }

  num _calculateTotalPrice(
    BookingCartState cart,
    List<Map<String, dynamic>> services,
    List<Map<String, dynamic>> products,
  ) {
    num total = 0;
    for (final s in services) {
      if (cart.selectedServiceIds.contains(asInt(s['id']))) {
        final p = s['price'];
        total += p is num ? p : (num.tryParse(p?.toString() ?? '') ?? 0);
      }
    }
    for (final p in products) {
      final qty = cart.productQuantities[p['id']] ?? 0;
      if (qty > 0) {
        final pr = p['price'];
        final priceNum = pr is num
            ? pr
            : (num.tryParse(pr?.toString() ?? '') ?? 0);
        total += priceNum * qty;
      }
    }
    return total;
  }

  @override
  Widget build(BuildContext context) {
    final catalogState = ref.watch(catalogProvider);
    final cart = ref.watch(bookingCartProvider);

    if (catalogState is CatalogInitial) {
      Future.microtask(() {
        ref.read(catalogProvider.notifier).fetchCatalog();
      });
    }

    final servicesList = catalogState is CatalogLoaded
        ? catalogState.services
        : <Map<String, dynamic>>[];
    final productsList = catalogState is CatalogLoaded
        ? catalogState.products
        : <Map<String, dynamic>>[];

    // Filter services by Category and Search Query
    final filteredServices = servicesList.where((s) {
      final name = (s['name'] as String? ?? '').toLowerCase();
      final cat = (s['category'] as String? ?? '').toLowerCase();
      final matchesSearch = _searchQuery.isEmpty || name.contains(_searchQuery);
      final matchesCategory =
          _selectedCategory == 'Semua' ||
          cat == _selectedCategory.toLowerCase();
      return matchesSearch && matchesCategory;
    }).toList();

    // Group services by category for display
    final Map<String, List<Map<String, dynamic>>> groupedServices = {};
    for (final s in filteredServices) {
      final cat = s['category'] as String? ?? 'Lainnya';
      groupedServices.putIfAbsent(cat, () => []).add(s);
    }

    final hasCartItems = cart.selectedServiceIds.isNotEmpty;

    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: SafeArea(
        child: FadeTransition(
          opacity: _fadeIn,
          child: SlideTransition(
            position: _slideIn,
            child: Stack(
              children: [
                // Decorative background orb (gold accent glow, top-right)
                Positioned(
                  top: -40,
                  right: -40,
                  child: Container(
                    width: 160,
                    height: 160,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          AppColors.gold500.withValues(alpha: 0.12),
                          AppColors.gold500.withValues(alpha: 0.0),
                        ],
                      ),
                    ),
                  ),
                ),

                // Main layout column
                Column(
                  children: [
                    // ── Header with gold gradient ──────────────────────────────
                    Container(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                      decoration: const BoxDecoration(
                        gradient: LinearGradient(
                          colors: [AppColors.gold50, AppColors.white],
                          begin: Alignment.topCenter,
                          end: Alignment.bottomCenter,
                        ),
                        border: Border(
                          bottom: BorderSide(
                            color: AppColors.gray200,
                            width: 1,
                          ),
                        ),
                      ),
                      child: Column(
                        children: [
                          // Back + Title Row
                          Row(
                            children: [
                              IconButton(
                                icon: const Icon(
                                  LucideIcons.arrowLeft,
                                  color: AppColors.gray900,
                                ),
                                onPressed: () => Navigator.pop(context),
                              ),
                              const SizedBox(width: 4),
                              const Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      'Pilih Layanan CUKON',
                                      style: TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.gray900,
                                      ),
                                    ),
                                    SizedBox(height: 2),
                                    Text(
                                      'Pilih minimal 1 layanan potong rambut',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w500,
                                        color: AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),

                          // Search Input Field
                          TextField(
                            controller: _searchController,
                            decoration: InputDecoration(
                              hintText:
                                  'Cari layanan (mis. Potong, Shaving)...',
                              prefixIcon: const Icon(
                                LucideIcons.search,
                                size: 18,
                                color: AppColors.gray400,
                              ),
                              suffixIcon: _searchQuery.isNotEmpty
                                  ? IconButton(
                                      icon: const Icon(
                                        LucideIcons.x,
                                        size: 16,
                                        color: AppColors.gray400,
                                      ),
                                      onPressed: () =>
                                          _searchController.clear(),
                                    )
                                  : null,
                              filled: true,
                              fillColor: AppColors.white,
                              contentPadding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 10,
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: const BorderSide(
                                  color: AppColors.gray200,
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: const BorderSide(
                                  color: AppColors.gray200,
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: const BorderSide(
                                  color: AppColors.gold500,
                                  width: 1.5,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),

                          // Category Filter Chips
                          SingleChildScrollView(
                            scrollDirection: Axis.horizontal,
                            child: Row(
                              children: _categories.map((c) {
                                final isSelected =
                                    _selectedCategory == c['key'];
                                return Padding(
                                  padding: const EdgeInsets.only(right: 8),
                                  child: GestureDetector(
                                    onTap: () {
                                      setState(() {
                                        _selectedCategory = c['key'] as String;
                                      });
                                    },
                                    child: AnimatedContainer(
                                      duration: const Duration(
                                        milliseconds: 200,
                                      ),
                                      curve: Curves.easeOut,
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 14,
                                        vertical: 8,
                                      ),
                                      decoration: BoxDecoration(
                                        color: isSelected
                                            ? AppColors.gold500
                                            : AppColors.white,
                                        borderRadius: BorderRadius.circular(20),
                                        border: Border.all(
                                          color: isSelected
                                              ? AppColors.gold500
                                              : AppColors.gray200,
                                          width: 1,
                                        ),
                                      ),
                                      child: Row(
                                        children: [
                                          Icon(
                                            c['icon'] as IconData,
                                            size: 14,
                                            color: isSelected
                                                ? AppColors.white
                                                : AppColors.gray500,
                                          ),
                                          const SizedBox(width: 6),
                                          Text(
                                            c['label'] as String,
                                            style: TextStyle(
                                              fontSize: 13,
                                              fontWeight: isSelected
                                                  ? FontWeight.w600
                                                  : FontWeight.w500,
                                              color: isSelected
                                                  ? AppColors.white
                                                  : AppColors.gray900,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                );
                              }).toList(),
                            ),
                          ),
                        ],
                      ),
                    ),

                    // ── Main Service List Body ─────────────────────────────────
                    Expanded(
                      child: catalogState is CatalogLoading
                          ? const Center(
                              child: CircularProgressIndicator(
                                color: AppColors.gold500,
                              ),
                            )
                          : filteredServices.isEmpty
                          ? Center(
                              child: Padding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 24,
                                ),
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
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
                                      style: TextStyle(
                                        fontSize: 13,
                                        color: AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            )
                          : ListView(
                              padding: EdgeInsets.fromLTRB(
                                16,
                                16,
                                16,
                                hasCartItems ? 90 : 24,
                              ),
                              children: [
                                for (final cat in groupedServices.keys) ...[
                                  // Category label
                                  Padding(
                                    padding: const EdgeInsets.only(bottom: 8),
                                    child: Row(
                                      children: [
                                        Container(
                                          width: 3,
                                          height: 14,
                                          decoration: BoxDecoration(
                                            color: AppColors.gold500,
                                            borderRadius: BorderRadius.circular(
                                              2,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        Text(
                                          cat,
                                          style: const TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.w600,
                                            color: AppColors.gold500,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  // Service cards
                                  for (final s in groupedServices[cat]!)
                                    Padding(
                                      padding: const EdgeInsets.only(bottom: 8),
                                      child: ServiceCard(
                                        title: s['name'] as String,
                                        subtitle:
                                            '${s['estimated_duration_minutes']} menit',
                                        priceText: _formatPrice(s['price']),
                                        isSelected: cart.selectedServiceIds
                                            .contains(asInt(s['id'])),
                                        onTap: () {
                                          ref
                                              .read(
                                                bookingCartProvider.notifier,
                                              )
                                              .toggleService(asInt(s['id']));
                                        },
                                      ),
                                    ),
                                  const SizedBox(height: 12),
                                ],

                                // Products section (optional)
                                if (productsList.isNotEmpty) ...[
                                  Padding(
                                    padding: const EdgeInsets.only(bottom: 8),
                                    child: Row(
                                      children: [
                                        Container(
                                          width: 3,
                                          height: 14,
                                          decoration: BoxDecoration(
                                            color: AppColors.gold500,
                                            borderRadius: BorderRadius.circular(
                                              2,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        const Text(
                                          'Tambah Produk (Opsional)',
                                          style: TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.w600,
                                            color: AppColors.gold500,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const Text(
                                    'Produk hanya bisa ditambahkan sebagai pelengkap layanan',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray400,
                                    ),
                                  ),
                                  const SizedBox(height: 12),
                                  for (final p in productsList)
                                    Padding(
                                      padding: const EdgeInsets.only(bottom: 8),
                                      child: ServiceCard(
                                        title: p['name'] as String,
                                        subtitle: 'Stok: ${p['stock']}',
                                        priceText: _formatPrice(p['price']),
                                        isSelected:
                                            (cart.productQuantities[p['id']] ??
                                                0) >
                                            0,
                                        onTap: () {},
                                        trailing: Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            _QuantityButton(
                                              icon: Icons.remove,
                                              onTap: () {
                                                ref
                                                    .read(
                                                      bookingCartProvider
                                                          .notifier,
                                                    )
                                                    .removeProduct(
                                                      asInt(p['id']),
                                                    );
                                              },
                                            ),
                                            Padding(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 8,
                                                  ),
                                              child: Text(
                                                '${cart.productQuantities[p['id']] ?? 0}',
                                                style: const TextStyle(
                                                  fontWeight: FontWeight.w600,
                                                  fontSize: 14,
                                                  color: AppColors.gray900,
                                                ),
                                              ),
                                            ),
                                            _QuantityButton(
                                              icon: Icons.add,
                                              onTap: () {
                                                ref
                                                    .read(
                                                      bookingCartProvider
                                                          .notifier,
                                                    )
                                                    .addProduct(asInt(p['id']));
                                              },
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                ],
                              ],
                            ),
                    ),
                  ],
                ),

                // ── Animated Floating Cart Bar ────────────────────────────────
                Positioned(
                  left: 16,
                  right: 16,
                  bottom: 16,
                  child: AnimatedSlide(
                    duration: const Duration(milliseconds: 250),
                    curve: Curves.easeOutCubic,
                    offset: hasCartItems ? Offset.zero : const Offset(0, 2),
                    child: AnimatedOpacity(
                      duration: const Duration(milliseconds: 250),
                      opacity: hasCartItems ? 1.0 : 0.0,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 12,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.gray900,
                          borderRadius: BorderRadius.circular(16),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.gray900.withValues(alpha: 0.25),
                              blurRadius: 16,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  '${cart.selectedServiceIds.length} Layanan Dipilih',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppColors.gray400,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  _formatPrice(
                                    _calculateTotalPrice(
                                      cart,
                                      servicesList,
                                      productsList,
                                    ),
                                  ),
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.white,
                                  ),
                                ),
                              ],
                            ),
                            SizedBox(
                              width: 140,
                              child: CukonButton(
                                label: 'Lanjutkan',
                                icon: LucideIcons.arrowRight,
                                onPressed: () {
                                  Navigator.pushNamed(
                                    context,
                                    '/booking-location',
                                  );
                                },
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _QuantityButton extends StatefulWidget {
  final IconData icon;
  final VoidCallback onTap;

  const _QuantityButton({required this.icon, required this.onTap});

  @override
  State<_QuantityButton> createState() => _QuantityButtonState();
}

class _QuantityButtonState extends State<_QuantityButton> {
  bool _isPressed = false;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTapDown: (_) => setState(() => _isPressed = true),
      onTapUp: (_) => setState(() => _isPressed = false),
      onTapCancel: () => setState(() => _isPressed = false),
      onTap: widget.onTap,
      child: AnimatedScale(
        scale: _isPressed ? 0.85 : 1.0,
        duration: const Duration(milliseconds: 150),
        curve: Curves.easeOut,
        child: Container(
          width: 28,
          height: 28,
          decoration: BoxDecoration(
            border: Border.all(color: AppColors.gray200),
            borderRadius: BorderRadius.circular(6),
          ),
          child: Icon(widget.icon, size: 16, color: AppColors.gray900),
        ),
      ),
    );
  }
}
