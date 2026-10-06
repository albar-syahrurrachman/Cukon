import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/type_cast.dart';
import '../../../../shared/widgets/cukon_button.dart';

import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../booking_cart_provider.dart';
import '../catalog_provider.dart';
import '../../domain/catalog_state.dart';
import '../../../membership/presentation/providers/membership_provider.dart';

class CustomerHomeScreen extends ConsumerWidget {
  const CustomerHomeScreen({super.key});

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

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final catalogState = ref.watch(catalogProvider);
    final cart = ref.watch(bookingCartProvider);
    final authState = ref.watch(authProvider);
    final myMembershipState = ref.watch(myMembershipProvider);
    final isVipActive = myMembershipState.isActive;

    final userName = authState is AuthSuccess
        ? (authState.user['name'] as String? ?? '')
        : '';
    final loyaltyPoints = authState is AuthSuccess
        ? (authState.user['customer_profile']?['loyalty_points'] as int? ?? 0)
        : 0;

    if (catalogState is CatalogInitial) {
      Future.microtask(() {
        ref.read(catalogProvider.notifier).fetchCatalog();
      });
    }

    if (catalogState is CatalogLoading) {
      return const Center(
        child: CircularProgressIndicator(color: AppColors.gold500),
      );
    }

    if (catalogState is! CatalogLoaded) {
      return const Center(child: Text('Memuat...'));
    }

    final services = catalogState.services;
    final products = catalogState.products;

    final groupedServices = <String, List<Map<String, dynamic>>>{};
    for (final s in services) {
      final cat = s['category'] as String? ?? 'Lainnya';
      groupedServices.putIfAbsent(cat, () => []).add(s);
    }

    int totalPrice = 0;
    for (final s in services) {
      if (cart.selectedServiceIds.contains(asInt(s['id']))) {
        final pVal = s['price'];
        final pNum = pVal is num
            ? pVal
            : (num.tryParse(pVal?.toString() ?? '') ?? 0);
        totalPrice += pNum.toInt();
      }
    }
    for (final p in products) {
      final qty = cart.productQuantities[asInt(p['id'])] ?? 0;
      if (qty > 0) {
        final pVal = p['price'];
        final pNum = pVal is num
            ? pVal
            : (num.tryParse(pVal?.toString() ?? '') ?? 0);
        totalPrice += (pNum.toInt() * (qty as num)).toInt();
      }
    }

    return Stack(
      children: [
        ListView(
          padding: EdgeInsets.fromLTRB(16, 0, 16, cart.isEmpty ? 24 : 120),
          children: [
            // === HEADER STRIP ===
            Container(
              padding: const EdgeInsets.fromLTRB(0, 16, 0, 16),
              decoration: const BoxDecoration(
                border: Border(
                  bottom: BorderSide(color: AppColors.gray200, width: 1),
                ),
              ),
              child: Row(
                children: [
                  // Avatar
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: AppColors.gold500,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      userName.isNotEmpty ? userName[0].toUpperCase() : 'C',
                      style: const TextStyle(
                        color: AppColors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Halo, ${userName.isNotEmpty ? userName : 'Customer'}!',
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Wrap(
                          spacing: 8,
                          runSpacing: 4,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 2,
                              ),
                              decoration: BoxDecoration(
                                color: AppColors.gold50,
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: const Text(
                                'Pelanggan',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gold700,
                                ),
                              ),
                            ),
                            GestureDetector(
                              onTap: () =>
                                  Navigator.pushNamed(context, '/cukon-club'),
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 3,
                                ),
                                decoration: BoxDecoration(
                                  gradient: const LinearGradient(
                                    colors: [
                                      Color(0xFFD4AF37),
                                      AppColors.gold500,
                                    ],
                                  ),
                                  borderRadius: BorderRadius.circular(20),
                                  boxShadow: [
                                    BoxShadow(
                                      color: AppColors.gold500.withValues(
                                        alpha: 0.3,
                                      ),
                                      blurRadius: 4,
                                      offset: const Offset(0, 2),
                                    ),
                                  ],
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(
                                      LucideIcons.crown,
                                      size: 12,
                                      color: AppColors.white,
                                    ),
                                    const SizedBox(width: 4),
                                    Text(
                                      isVipActive
                                          ? '👑 CUKON VIP Member'
                                          : '👑 CUKON Club',
                                      style: const TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.white,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  // Strip aksen gold
                  Container(
                    width: 3,
                    height: 24,
                    decoration: BoxDecoration(
                      color: AppColors.gold500,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            if (catalogState.isFallback) ...[
              Container(
                margin: const EdgeInsets.only(bottom: 16),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.gold50,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppColors.gray200),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.info_outline,
                      size: 20,
                      color: AppColors.gold700,
                    ),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Text(
                        'Data layanan sementara belum tersedia.',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray700,
                        ),
                      ),
                    ),
                    TextButton(
                      onPressed: () =>
                          ref.read(catalogProvider.notifier).fetchCatalog(),
                      child: const Text('Coba lagi'),
                    ),
                  ],
                ),
              ),
            ],

            // === PROMO BANNER CUKON CLUB VIP ===
            if (!isVipActive) ...[
              GestureDetector(
                onTap: () => Navigator.pushNamed(context, '/cukon-club'),
                child: Container(
                  margin: const EdgeInsets.only(bottom: 16),
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [
                        Color(0xFF1F1C16),
                        Color(0xFF2B2620),
                        Color(0xFF3B3224),
                      ],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: const Color(0xFFD4AF37),
                      width: 1.5,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.gold500.withValues(alpha: 0.2),
                        blurRadius: 12,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFFD4AF37), AppColors.gold500],
                          ),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(
                          LucideIcons.crown,
                          size: 24,
                          color: AppColors.white,
                        ),
                      ),
                      const SizedBox(width: 14),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Gabung CUKON VIP Club! 👑',
                              style: TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: Color(0xFFE5C875),
                              ),
                            ),
                            SizedBox(height: 4),
                            Text(
                              'Nikmati Bebas Biaya Transport Rp 0 & Diskon 10% Semua Layanan.',
                              style: TextStyle(
                                fontSize: 12,
                                color: Color(0xFFC4B699),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const Icon(
                        LucideIcons.chevronRight,
                        color: Color(0xFFD4AF37),
                        size: 20,
                      ),
                    ],
                  ),
                ),
              ),
            ],

            // === CTA UTAMA: Pesan Barber ===
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.gray200, width: 1),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Pesan Barber Sekarang',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: AppColors.gray900,
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Barber datang ke lokasi Anda dalam hitungan menit',
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: AppColors.gray500,
                    ),
                  ),
                  const SizedBox(height: 16),
                  CukonButton(
                    label: 'Booking Layanan',
                    icon: LucideIcons.scissors,
                    onPressed: () {
                      Navigator.pushNamed(context, '/select-services');
                    },
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // === QUICK STATS: Loyalty + Order Aktif ===
            Row(
              children: [
                Expanded(
                  child: GestureDetector(
                    onTap: () => Navigator.pushNamed(context, '/loyalty'),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.gray200, width: 1),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: AppColors.gold50,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: const Icon(
                              LucideIcons.star,
                              size: 18,
                              color: AppColors.gold500,
                            ),
                          ),
                          const SizedBox(height: 10),
                          Text(
                            '$loyaltyPoints Poin',
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gray900,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            loyaltyPoints > 0
                                ? 'Tukar Poin >'
                                : 'Mulai kumpulkan poin',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                              color: loyaltyPoints > 0
                                  ? AppColors.gold500
                                  : AppColors.gray400,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.gray200, width: 1),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: AppColors.gold50,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: const Icon(
                            LucideIcons.clipboardList,
                            size: 18,
                            color: AppColors.gold500,
                          ),
                        ),
                        const SizedBox(height: 10),
                        const Text(
                          '0',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Order Aktif',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w500,
                            color: AppColors.gray500,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // === KATEGORI LAYANAN ===
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Kategori Layanan',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
                  ),
                ),
                GestureDetector(
                  onTap: () => Navigator.pushNamed(context, '/select-services'),
                  child: const Text(
                    'Halaman Khusus >',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppColors.gold500,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              height: 90,
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _CategoryIcon(
                      icon: LucideIcons.scissors,
                      label: 'Haircut',
                      color: AppColors.gold500,
                      onTap: () {
                        Navigator.pushNamed(
                          context,
                          '/select-services',
                          arguments: 'Haircut',
                        );
                      },
                    ),
                    const SizedBox(width: 12),
                    _CategoryIcon(
                      icon: LucideIcons.eye,
                      label: 'Shaving',
                      color: AppColors.statusProgress,
                      onTap: () {
                        Navigator.pushNamed(
                          context,
                          '/select-services',
                          arguments: 'Shaving',
                        );
                      },
                    ),
                    const SizedBox(width: 12),
                    _CategoryIcon(
                      icon: LucideIcons.wind,
                      label: 'Styling',
                      color: AppColors.statusSearching,
                      onTap: () {
                        Navigator.pushNamed(
                          context,
                          '/select-services',
                          arguments: 'Styling',
                        );
                      },
                    ),
                    const SizedBox(width: 12),
                    _CategoryIcon(
                      icon: LucideIcons.moreHorizontal,
                      label: 'Lainnya',
                      color: AppColors.gray500,
                      onTap: () {
                        Navigator.pushNamed(
                          context,
                          '/select-services',
                          arguments: 'Lainnya',
                        );
                      },
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 20),

            // === MULAI PILIH LAYANAN — Entry Card ===
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Pilih Layanan',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
                  ),
                ),
                GestureDetector(
                  onTap: () => Navigator.pushNamed(context, '/select-services'),
                  child: const Text(
                    'Lihat Semua >',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppColors.gold500,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // Premium Entry Card — Navigates to dedicated ServiceSelectionScreen
            GestureDetector(
              onTap: () => Navigator.pushNamed(context, '/select-services'),
              child: Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFFFBF3E3), Color(0xFFFFF8ED)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.gold300, width: 1.5),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.gold500.withValues(alpha: 0.12),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.gold500,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(
                        LucideIcons.scissors,
                        size: 22,
                        color: AppColors.white,
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Pilih Layanan Potong Rambut',
                            style: TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gray900,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            '${services.length} layanan tersedia — Haircut, Shaving, Styling & lainnya',
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppColors.gray500,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.gold500,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        LucideIcons.arrowRight,
                        size: 14,
                        color: AppColors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),

            // Quick Service Preview Chips (top 3 services)
            if (services.isNotEmpty)
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: services.take(3).map((s) {
                  final isSelected = cart.selectedServiceIds.contains(
                    asInt(s['id']),
                  );
                  return GestureDetector(
                    onTap: () => Navigator.pushNamed(
                      context,
                      '/select-services',
                      arguments: s['category'] as String? ?? 'Semua',
                    ),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 6,
                      ),
                      decoration: BoxDecoration(
                        color: isSelected ? AppColors.gold500 : AppColors.white,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: isSelected
                              ? AppColors.gold500
                              : AppColors.gray200,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (isSelected) ...[
                            const Icon(
                              Icons.check_circle,
                              size: 14,
                              color: AppColors.white,
                            ),
                            const SizedBox(width: 4),
                          ],
                          Text(
                            s['name'] as String,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: isSelected
                                  ? AppColors.white
                                  : AppColors.gray900,
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              ),
          ],
        ),

        // === STICKY BOTTOM BAR ===
        AnimatedPositioned(
          duration: const Duration(milliseconds: 250),
          curve: Curves.easeOut,
          left: 0,
          right: 0,
          bottom: cart.isEmpty ? -120 : 0,
          child: AnimatedOpacity(
            duration: const Duration(milliseconds: 250),
            opacity: cart.isEmpty ? 0 : 1,
            child: IgnorePointer(
              ignoring: cart.isEmpty,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 16),
                decoration: const BoxDecoration(
                  color: AppColors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black12,
                      blurRadius: 10,
                      offset: Offset(0, -2),
                    ),
                  ],
                  border: Border(
                    top: BorderSide(color: AppColors.gray200, width: 1),
                  ),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${cart.totalItemCount} item dipilih',
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.gray500,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            _formatPrice(totalPrice),
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gray900,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: CukonButton(
                        label: 'Lanjut Atur Lokasi',
                        onPressed: cart.isEmpty
                            ? null
                            : () {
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
    );
  }
}

class _CategoryIcon extends StatefulWidget {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _CategoryIcon({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  @override
  State<_CategoryIcon> createState() => _CategoryIconState();
}

class _CategoryIconState extends State<_CategoryIcon> {
  bool _isHovered = false;
  bool _isPressed = false;

  @override
  Widget build(BuildContext context) {
    return MouseRegion(
      onEnter: (_) => setState(() => _isHovered = true),
      onExit: (_) => setState(() => _isHovered = false),
      child: GestureDetector(
        onTapDown: (_) => setState(() => _isPressed = true),
        onTapUp: (_) => setState(() => _isPressed = false),
        onTapCancel: () => setState(() => _isPressed = false),
        onTap: widget.onTap,
        child: AnimatedScale(
          scale: _isPressed ? 0.92 : (_isHovered ? 1.05 : 1.0),
          duration: const Duration(milliseconds: 150),
          curve: Curves.easeOut,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            width: 72,
            padding: const EdgeInsets.symmetric(vertical: 12),
            decoration: BoxDecoration(
              color: _isHovered ? AppColors.gray50 : AppColors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: _isHovered ? widget.color : AppColors.gray200,
                width: _isHovered ? 1.5 : 1,
              ),
              boxShadow: (_isHovered || _isPressed)
                  ? [
                      BoxShadow(
                        color: widget.color.withValues(alpha: 0.15),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ]
                  : null,
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: widget.color.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(widget.icon, size: 20, color: widget.color),
                ),
                const SizedBox(height: 6),
                Text(
                  widget.label,
                  style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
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

class _AnimatedQuantityButton extends StatefulWidget {
  final IconData icon;
  final Color iconColor;
  final Color borderColor;
  final VoidCallback onTap;

  const _AnimatedQuantityButton({
    required this.icon,
    required this.iconColor,
    required this.borderColor,
    required this.onTap,
  });

  @override
  State<_AnimatedQuantityButton> createState() =>
      _AnimatedQuantityButtonState();
}

class _AnimatedQuantityButtonState extends State<_AnimatedQuantityButton> {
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
            border: Border.all(color: widget.borderColor),
            borderRadius: BorderRadius.circular(6),
          ),
          child: Icon(widget.icon, size: 16, color: widget.iconColor),
        ),
      ),
    );
  }
}
