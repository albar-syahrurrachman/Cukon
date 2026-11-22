import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/customer_support_helper.dart';
import '../../../../core/utils/type_cast.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';

import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../booking_cart_provider.dart';
import '../catalog_provider.dart';
import '../../domain/catalog_state.dart';
import '../../../membership/presentation/providers/membership_provider.dart';
import 'customer_order_history_screen.dart';
import '../../../notifications/presentation/providers/notification_provider.dart';
import '../../../notifications/presentation/screens/notification_screen.dart';

class CustomerHomeScreen extends ConsumerWidget {
  const CustomerHomeScreen({super.key});

  static const List<Map<String, dynamic>> _fallbackServices = [
    {'id': 1, 'name': 'Cukur Reguler (Cukur Biasa)', 'price': 15000},
    {'id': 2, 'name': 'Cukur Anak-Anak', 'price': 12000},
    {'id': 3, 'name': 'Cukur + Cuci Rambut', 'price': 20000},
    {'id': 4, 'name': 'Cukur Jenggot & Kumis', 'price': 8000},
    {'id': 5, 'name': 'Penataan Rambut + Pomade', 'price': 5000},
  ];

  void _showActiveOrdersSheet(BuildContext context, List<dynamic> orders) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (sheetContext) {
        return Container(
          decoration: const BoxDecoration(
            color: AppColors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
          ),
          padding: EdgeInsets.only(
            bottom: MediaQuery.of(sheetContext).padding.bottom + 16,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 12),
              Center(
                child: Container(
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppColors.gray300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: AppColors.gold50,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        LucideIcons.clipboardList,
                        size: 20,
                        color: AppColors.gold500,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Pesanan Aktif (${orders.length})',
                            style: const TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w700,
                              color: AppColors.charcoal950,
                            ),
                          ),
                          const SizedBox(height: 2),
                          const Text(
                            'Pilih pesanan yang ingin Anda pantau',
                            style: TextStyle(
                              fontSize: 12,
                              color: AppColors.gray500,
                            ),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close, size: 20, color: AppColors.gray500),
                      onPressed: () => Navigator.pop(sheetContext),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              const Divider(height: 1, color: AppColors.gray200),
              ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(sheetContext).size.height * 0.55,
                ),
                child: ListView.separated(
                  shrinkWrap: true,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                  itemCount: orders.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (context, index) {
                    final ord = orders[index];
                    if (ord is! Map) return const SizedBox.shrink();
                    final mapOrd = Map<String, dynamic>.from(ord);
                    final id = mapOrd['id']?.toString() ?? '-';
                    final status = mapOrd['status']?.toString().toLowerCase().trim() ?? '';
                    final totalPrice = mapOrd['total_price'];
                    
                    final statusTitle = switch (status) {
                      'searching' || 'pending' || 'created' => 'Menunggu Barber',
                      'accepted' => 'Barber Dikonfirmasi',
                      'on_the_way' => 'Menuju Lokasi',
                      'arrived' => 'Tiba di Lokasi',
                      'in_progress' => 'Sedang Dicukur',
                      _ => 'Sedang Diproses',
                    };

                    final statusColor = switch (status) {
                      'on_the_way' || 'accepted' => const Color(0xFF2563EB),
                      'in_progress' || 'arrived' => AppColors.statusSuccess,
                      _ => AppColors.gold500,
                    };

                    String serviceName = 'Layanan Cukur Cukon';
                    final items = mapOrd['items'];
                    if (items is List && items.isNotEmpty && items.first is Map) {
                      final firstItem = items.first as Map;
                      if (firstItem['service'] is Map && firstItem['service']['name'] != null) {
                        serviceName = firstItem['service']['name'].toString();
                      } else if (firstItem['name'] != null) {
                        serviceName = firstItem['name'].toString();
                      }
                    }

                    return Material(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(14),
                      child: InkWell(
                        onTap: () {
                          Navigator.pop(sheetContext);
                          Navigator.pushNamed(
                            context,
                            '/order-tracking',
                            arguments: {'order_id': id},
                          );
                        },
                        borderRadius: BorderRadius.circular(14),
                        child: Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: AppColors.gold200),
                            color: AppColors.white,
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.charcoal950.withValues(alpha: 0.04),
                                blurRadius: 8,
                                offset: const Offset(0, 2),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  _PulsingStatusDot(color: statusColor),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      'Pesanan #${id.padLeft(7, '0')}',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.charcoal950,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: statusColor.withValues(alpha: 0.12),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      statusTitle,
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w600,
                                        color: statusColor,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const Padding(
                                padding: EdgeInsets.symmetric(vertical: 10),
                                child: Divider(height: 1, color: AppColors.gray100),
                              ),
                              Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          serviceName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontSize: 12,
                                            color: AppColors.gray600,
                                          ),
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          _formatPrice(totalPrice),
                                          style: const TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.w700,
                                            color: AppColors.gold600,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                                    decoration: BoxDecoration(
                                      color: AppColors.gold50,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: AppColors.gold200),
                                    ),
                                    child: const Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Lacak',
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w700,
                                            color: AppColors.gold700,
                                          ),
                                        ),
                                        SizedBox(width: 3),
                                        Icon(
                                          LucideIcons.chevronRight,
                                          size: 14,
                                          color: AppColors.gold700,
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
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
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

  IconData _categoryIcon(String category) {
    final normalizedCategory = category.toLowerCase();
    if (normalizedCategory.contains('shav') ||
        normalizedCategory.contains('jenggot') ||
        normalizedCategory.contains('kumis')) {
      return Icons.face_retouching_natural;
    }
    if (normalizedCategory.contains('styl') ||
        normalizedCategory.contains('penataan') ||
        normalizedCategory.contains('pomade')) {
      return LucideIcons.wind;
    }
    return LucideIcons.scissors;
  }

  Color _categoryColor(int index) {
    const colors = [
      AppColors.gold500,
      AppColors.gold600,
      AppColors.gold700,
      AppColors.gold500,
    ];
    return colors[index % colors.length];
  }

  void _showComingSoonNotification(BuildContext context) {
    CukonNotification.showInfo(
      context,
      message:
          'Fitur Cukon Prioritas sedang dalam tahap persiapan dan akan segera hadir!',
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final catalogState = ref.watch(catalogProvider);
    final cart = ref.watch(bookingCartProvider);
    final authState = ref.watch(authProvider);
    final historyAsync = ref.watch(customerOrderHistoryProvider);
    final activeOrders = historyAsync.maybeWhen(
      data: (orders) => orders.where((order) {
        if (order is! Map) return false;
        final rawStatus =
            order['status']?.toString().toLowerCase().trim() ?? '';
        return rawStatus != 'completed' &&
            rawStatus != 'canceled' &&
            rawStatus != 'cancelled' &&
            rawStatus != 'expired';
      }).toList(),
      orElse: () => const <dynamic>[],
    );
    final activeOrdersCount = activeOrders.length;
    final sortedActiveOrders = [...activeOrders]
      ..sort((a, b) {
        final idA = a is Map ? int.tryParse(a['id']?.toString() ?? '') ?? 0 : 0;
        final idB = b is Map ? int.tryParse(b['id']?.toString() ?? '') ?? 0 : 0;
        return idB.compareTo(idA);
      });
    final latestOrder =
        sortedActiveOrders.isNotEmpty && sortedActiveOrders.first is Map
        ? Map<String, dynamic>.from(sortedActiveOrders.first as Map)
        : null;
    final latestOrderStatus =
        latestOrder?['status']?.toString().toLowerCase().trim() ?? '';
    final myMembershipState = ref.watch(myMembershipProvider);
    final isVipActive = myMembershipState.isActive;

    final userName = authState is AuthSuccess
        ? (authState.user['name'] as String? ?? '')
        : '';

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

    final services = catalogState.services.isEmpty
        ? _fallbackServices
        : catalogState.services;
    final products = catalogState.products;
    final dynamicCategories = services
        .map((s) => s['category']?.toString().trim() ?? '')
        .where((category) => category.isNotEmpty)
        .toSet()
        .toList();
    final categoriesList = dynamicCategories.isNotEmpty
        ? dynamicCategories
        : ['Potong Rambut', 'Cukur Kumis & Jenggot', 'Penataan Rambut'];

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

    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: Stack(
        fit: StackFit.expand,
        children: [
          RefreshIndicator(
            color: AppColors.gold500,
            onRefresh: () async {
              await Future.wait([
                ref.read(catalogProvider.notifier).fetchCatalog(),
                ref.read(authProvider.notifier).fetchProfile(),
                ref.refresh(customerOrderHistoryProvider.future),
              ]);
            },
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: EdgeInsets.zero,
              children: [
                Container(
                  decoration: const BoxDecoration(
                    gradient: AppColors.royalGoldGradient,
                  ),
                  child: SafeArea(
                    bottom: false,
                    child: _buildHomeHeader(context, userName, isVipActive),
                  ),
                ),
                Padding(
                  padding: EdgeInsets.fromLTRB(
                    16,
                    16,
                    16,
                    cart.isEmpty ? 24 : 120,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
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
                                onPressed: () => ref
                                    .read(catalogProvider.notifier)
                                    .fetchCatalog(),
                                child: const Text('Coba lagi'),
                              ),
                            ],
                          ),
                        ),
                      ],

                      // === PROMO BANNER CUKON CLUB VIP ===
                      if (!isVipActive) ...[
                        GestureDetector(
                          onTap: () => _showComingSoonNotification(context),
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
                                  color: AppColors.gold500.withValues(
                                    alpha: 0.2,
                                  ),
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
                                      colors: [
                                        Color(0xFFD4AF37),
                                        AppColors.gold500,
                                      ],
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
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Gabung Cukon Prioritas! 👑',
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

                      if (activeOrdersCount > 0 && latestOrder != null) ...[
                        _ActiveOrderCard(
                          order: latestOrder,
                          activeOrdersCount: activeOrdersCount,
                          onTap: () {
                            if (activeOrdersCount > 1) {
                              _showActiveOrdersSheet(context, sortedActiveOrders);
                            } else {
                              Navigator.pushNamed(
                                context,
                                '/order-tracking',
                                arguments: {
                                  'order_id': latestOrder['id'].toString(),
                                },
                              );
                            }
                          },
                        ),
                        const SizedBox(height: 12),
                      ],

                      // === CTA UTAMA: Pesan Barber ===
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: AppColors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.gray200,
                            width: 1,
                          ),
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
                                Navigator.pushNamed(
                                  context,
                                  '/select-services',
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),

                      // === QUICK STATS: Bantuan CS + Order Aktif ===
                      Row(
                        children: [
                          Expanded(
                            child: GestureDetector(
                              onTap: () {
                                CustomerSupportHelper.openWhatsAppSupport(
                                  context: context,
                                  customerName: userName.isNotEmpty
                                      ? userName
                                      : null,
                                  customTopic:
                                      'bantuan dan pertanyaan seputar layanan Cukon',
                                );
                              },
                              child: Container(
                                padding: const EdgeInsets.all(16),
                                decoration: BoxDecoration(
                                  color: AppColors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppColors.gray200,
                                    width: 1,
                                  ),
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
                                        LucideIcons.headphones,
                                        size: 18,
                                        color: AppColors.gold500,
                                      ),
                                    ),
                                    const SizedBox(height: 10),
                                    const Text(
                                      'Bantuan CS',
                                      style: TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.bold,
                                        color: AppColors.gray900,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    const Text(
                                      'Chat WhatsApp >',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.gold500,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: GestureDetector(
                              onTap: () {
                                if (activeOrdersCount > 1) {
                                  _showActiveOrdersSheet(context, sortedActiveOrders);
                                } else if (activeOrdersCount == 1 && latestOrder != null) {
                                  Navigator.pushNamed(
                                    context,
                                    '/order-tracking',
                                    arguments: {
                                      'order_id': latestOrder['id'].toString(),
                                    },
                                  );
                                } else {
                                  Navigator.pushNamed(
                                    context,
                                    '/select-services',
                                  );
                                }
                              },
                              child: Container(
                                padding: const EdgeInsets.all(16),
                                decoration: BoxDecoration(
                                  color: AppColors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppColors.gray200,
                                    width: 1,
                                  ),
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
                                    Text(
                                      '$activeOrdersCount',
                                      style: TextStyle(
                                        fontSize: 20,
                                        fontWeight: FontWeight.w700,
                                        color: activeOrdersCount > 0
                                            ? AppColors.statusSuccess
                                            : AppColors.gray900,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      activeOrdersCount > 0 &&
                                              latestOrder != null
                                          ? latestOrderStatus == 'on_the_way'
                                                ? 'Lacak Barber >'
                                                : 'Cek Status >'
                                          : 'Pesan Cukur >',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w500,
                                        color: activeOrdersCount > 0
                                            ? AppColors.gold500
                                            : AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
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
                            onTap: () => Navigator.pushNamed(
                              context,
                              '/select-services',
                            ),
                            child: const Text(
                              'Semua Kategori >',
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
                        height: 100,
                        child: SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: [
                              for (
                                var index = 0;
                                index < categoriesList.length;
                                index++
                              ) ...[
                                _CategoryIcon(
                                  icon: _categoryIcon(categoriesList[index]),
                                  label: categoriesList[index],
                                  color: _categoryColor(index),
                                  onTap: () => Navigator.pushNamed(
                                    context,
                                    '/select-services',
                                    arguments: categoriesList[index],
                                  ),
                                ),
                                const SizedBox(width: 12),
                              ],
                              _CategoryIcon(
                                icon: LucideIcons.layoutGrid,
                                label: 'Semua Layanan',
                                color: AppColors.gold500,
                                onTap: () => Navigator.pushNamed(
                                  context,
                                  '/select-services',
                                ),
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
                            onTap: () => Navigator.pushNamed(
                              context,
                              '/select-services',
                            ),
                            child: const Text(
                              'Semua Layanan >',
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
                        onTap: () =>
                            Navigator.pushNamed(context, '/select-services'),
                        child: Container(
                          padding: const EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [Color(0xFFFBF3E3), Color(0xFFFFF8ED)],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(
                              color: AppColors.gold300,
                              width: 1.5,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.gold500.withValues(
                                  alpha: 0.12,
                                ),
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
                                      '${services.length} layanan tersedia',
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

                      // Quick add cards for popular services
                      if (services.isNotEmpty)
                        ...services.take(3).map((s) {
                          final serviceId = asInt(s['id']);
                          final isSelected = cart.selectedServiceIds.contains(
                            serviceId,
                          );
                          final duration = s['estimated_duration_minutes']
                              ?.toString();
                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: AppColors.white,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: AppColors.gray200),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.04),
                                  blurRadius: 8,
                                  offset: const Offset(0, 3),
                                ),
                              ],
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        s['name']?.toString() ?? 'Layanan',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.gray900,
                                        ),
                                      ),
                                      const SizedBox(height: 5),
                                      Text(
                                        duration == null || duration.isEmpty
                                            ? 'Durasi tidak tersedia'
                                            : '$duration Menit',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: AppColors.gray500,
                                        ),
                                      ),
                                      const SizedBox(height: 5),
                                      Text(
                                        _formatPrice(s['price']),
                                        style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.gold700,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 12),
                                OutlinedButton.icon(
                                  onPressed: () => ref
                                      .read(bookingCartProvider.notifier)
                                      .toggleService(serviceId),
                                  icon: Icon(
                                    isSelected
                                        ? LucideIcons.check
                                        : LucideIcons.plus,
                                    size: 16,
                                  ),
                                  label: Text(isSelected ? 'Dipilih' : 'Pilih'),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: isSelected
                                        ? AppColors.statusSuccess
                                        : AppColors.gold700,
                                    side: BorderSide(
                                      color: isSelected
                                          ? AppColors.statusSuccess
                                          : AppColors.gold500,
                                    ),
                                    minimumSize: Size.zero,
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 12,
                                      vertical: 8,
                                    ),
                                    tapTargetSize:
                                        MaterialTapTargetSize.shrinkWrap,
                                    visualDensity: VisualDensity.compact,
                                  ),
                                ),
                              ],
                            ),
                          );
                        }),
                    ],
                  ),
                ),
              ],
            ),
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
                    borderRadius: BorderRadius.vertical(
                      top: Radius.circular(16),
                    ),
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
      ),
    );
  }

  Widget _buildHomeHeader(
    BuildContext context,
    String userName,
    bool isVipActive,
  ) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 18),
      child: Row(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.gold200, width: 1.5),
              boxShadow: [
                BoxShadow(
                  color: AppColors.charcoal950.withValues(alpha: 0.12),
                  blurRadius: 8,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: Padding(
                padding: const EdgeInsets.all(4),
                child: Image.asset(
                  'assets/images/cukon.png',
                  fit: BoxFit.contain,
                  errorBuilder: (_, _, _) => const Icon(
                    LucideIcons.scissors,
                    color: AppColors.gold500,
                    size: 20,
                  ),
                ),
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
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.white,
                  ),
                ),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.charcoal950.withValues(alpha: 0.4),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: AppColors.white.withValues(alpha: 0.35),
                        ),
                      ),
                      child: const Text(
                        'Pelanggan',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: AppColors.white,
                        ),
                      ),
                    ),
                    GestureDetector(
                      onTap: () => _showComingSoonNotification(context),
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.white.withValues(alpha: 0.95),
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.charcoal950.withValues(
                                alpha: 0.12,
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
                              color: AppColors.gold700,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              isVipActive ? 'VIP Member' : 'Cukon Prioritas',
                              style: const TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gold900,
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
          const SizedBox(width: 10),
          Consumer(
            builder: (context, ref, _) {
              final unreadCount = ref.watch(notificationProvider).unreadCount;
              return InkWell(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => const NotificationScreen(),
                    ),
                  );
                },
                borderRadius: BorderRadius.circular(12),
                child: Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: AppColors.white.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: AppColors.white.withValues(alpha: 0.35),
                      width: 1.2,
                    ),
                  ),
                  child: Stack(
                    alignment: Alignment.center,
                    children: [
                      const Icon(
                        LucideIcons.bell,
                        color: AppColors.white,
                        size: 20,
                      ),
                      if (unreadCount > 0)
                        Positioned(
                          top: 8,
                          right: 8,
                          child: Container(
                            width: 8,
                            height: 8,
                            decoration: BoxDecoration(
                              color: const Color(0xFFEF4444),
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: AppColors.white,
                                width: 1.5,
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              );
            },
          ),
        ],
      ),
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
            width: 98,
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 12),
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
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Text(
                    widget.label,
                    maxLines: 2,
                    textAlign: TextAlign.center,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: AppColors.gray900,
                      height: 1.2,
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

class _ActiveOrderCard extends StatelessWidget {
  const _ActiveOrderCard({
    required this.order,
    required this.activeOrdersCount,
    required this.onTap,
  });

  final Map<String, dynamic> order;
  final int activeOrdersCount;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final orderId = order['id']?.toString() ?? '';
    final status = order['status']?.toString().toLowerCase() ?? '';
    final statusTitle = switch (status) {
      'searching' || 'pending' => 'Menunggu Penugasan Barber',
      'accepted' => 'Barber Dikonfirmasi',
      'on_the_way' => 'Barber Menuju Lokasi Anda',
      'arrived' => 'Barber Sampai di Lokasi',
      'in_progress' => 'Sedang Dicukur',
      _ => 'Pesanan sedang diproses',
    };
    final actionLabel = switch (status) {
      'on_the_way' || 'arrived' => 'Lacak Barber',
      'in_progress' => 'Detail Cukur',
      _ => 'Cek Status',
    };
    final actionIcon = switch (status) {
      'on_the_way' => LucideIcons.navigation,
      'arrived' => LucideIcons.mapPin,
      'in_progress' => LucideIcons.scissors,
      _ => LucideIcons.chevronRight,
    };
    final statusColor = status == 'searching' || status == 'pending'
        ? AppColors.gold500
        : AppColors.statusSuccess;

    return Material(
      color: AppColors.white,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.gold200),
            boxShadow: [
              BoxShadow(
                color: AppColors.charcoal950.withValues(alpha: 0.06),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            children: [
              _PulsingStatusDot(color: statusColor),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pesanan Aktif #${orderId.toString().padLeft(7, '0')}'
                      '${activeOrdersCount > 1 ? ' • total $activeOrdersCount pesanan' : ''}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: AppColors.charcoal950,
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      statusTitle,
                      style: const TextStyle(
                        color: AppColors.gray600,
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    actionLabel,
                    style: const TextStyle(
                      color: AppColors.gold700,
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(width: 3),
                  Icon(actionIcon, size: 16, color: AppColors.gold700),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PulsingStatusDot extends StatefulWidget {
  const _PulsingStatusDot({required this.color});

  final Color color;

  @override
  State<_PulsingStatusDot> createState() => _PulsingStatusDotState();
}

class _PulsingStatusDotState extends State<_PulsingStatusDot>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Container(
          width: 12,
          height: 12,
          decoration: BoxDecoration(
            color: widget.color.withValues(
              alpha: 0.55 + (_controller.value * 0.45),
            ),
            shape: BoxShape.circle,
            boxShadow: [
              BoxShadow(
                color: widget.color.withValues(
                  alpha: 0.15 + (_controller.value * 0.25),
                ),
                blurRadius: 5 + (_controller.value * 4),
                spreadRadius: 1,
              ),
            ],
          ),
        );
      },
    );
  }
}
