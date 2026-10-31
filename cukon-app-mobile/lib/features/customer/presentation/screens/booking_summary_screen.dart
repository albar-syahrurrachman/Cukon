import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/type_cast.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../booking_cart_provider.dart';
import '../catalog_provider.dart';
import '../../domain/catalog_state.dart';
import '../order_provider.dart';
import '../../domain/order_state.dart';
import '../../../membership/presentation/providers/membership_provider.dart';
import 'customer_order_history_screen.dart';

class BookingSummaryScreen extends ConsumerStatefulWidget {
  const BookingSummaryScreen({super.key});

  @override
  ConsumerState<BookingSummaryScreen> createState() =>
      _BookingSummaryScreenState();
}

class _BookingSummaryScreenState extends ConsumerState<BookingSummaryScreen> {
  bool _isNavigatingToSuccess = false;
  int _pendingOrderTotalPrice = 0;
  String _pendingOrderAddress = '';
  int _pendingOrderServicesCount = 0;

  static const List<Map<String, dynamic>> _fallbackServices = [
    {'id': 1, 'name': 'Cukur Reguler (Cukur Biasa)', 'price': 15000},
    {'id': 2, 'name': 'Cukur Anak-Anak', 'price': 12000},
    {'id': 3, 'name': 'Cukur + Cuci (Hair Wash)', 'price': 20000},
    {'id': 4, 'name': 'Cukur Jenggot & Kumis', 'price': 8000},
    {'id': 5, 'name': 'Hair Styling + Pomade', 'price': 5000},
  ];

  final TextEditingController _pointsController = TextEditingController();
  int _pointsRedeemed = 0;
  bool _estimating = true;
  String? _estimateError;
  double _travelFee = 0;
  double _distanceKm = 0;
  bool _isVipApplied = false;
  Map<String, dynamic> _estimateResult = const {};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _fetchEstimate();
    });
  }

  @override
  void dispose() {
    _pointsController.dispose();
    super.dispose();
  }

  void _showTravelFeeDetail(BuildContext context) {
    final ratePerKm = (_travelFee / (_distanceKm > 0 ? _distanceKm : 1))
        .round();
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: AppColors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Row(
          children: [
            Icon(LucideIcons.info, color: AppColors.gold500, size: 20),
            SizedBox(width: 8),
            Text(
              'Biaya Perjalanan',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: AppColors.charcoal950,
              ),
            ),
          ],
        ),
        content: Text(
          'Dihitung berdasarkan jarak tempuh barber ke lokasi Anda:\n\n'
          'Jarak ${_distanceKm.toStringAsFixed(1)} km × ${_formatPrice(ratePerKm)} per km\n\n'
          'Total Biaya Perjalanan: ${_formatPrice(_travelFee.toInt())}',
          style: const TextStyle(
            fontSize: 13,
            color: AppColors.gray700,
            height: 1.4,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text(
              'Mengerti',
              style: TextStyle(
                color: AppColors.gold500,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _fetchEstimate() async {
    final args =
        ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>? ??
        {};
    final lat = args['lat'] as double? ?? 0;
    final lng = args['lng'] as double? ?? 0;
    final cart = ref.read(bookingCartProvider);

    if (cart.selectedServiceIds.isEmpty || lat == 0 || lng == 0) {
      setState(() {
        _estimating = false;
        _estimateError = 'Lokasi tidak valid.';
      });
      return;
    }

    setState(() {
      _estimating = true;
      _estimateError = null;
    });

    try {
      final result = await ref
          .read(orderProvider.notifier)
          .getEstimate(
            serviceIds: cart.selectedServiceIds.toList(),
            productIds: cart.productQuantities.keys.toList(),
            productQuantities: cart.productQuantities,
            lat: lat,
            lng: lng,
            pointsRedeemed: _pointsRedeemed,
          );

      if (mounted) {
        setState(() {
          _estimateResult = result;
          _travelFee = (result['travel_fee'] as num?)?.toDouble() ?? 0;
          _distanceKm = (result['distance_km'] as num?)?.toDouble() ?? 0;
          _isVipApplied =
              result['is_vip'] == true ||
              result['is_vip'] == 1 ||
              result['is_vip'] == 'true' ||
              result['vip_benefit_applied'] == true ||
              result['vip_discount'] != null ||
              (_travelFee == 0 &&
                  _distanceKm > 0 &&
                  ref.read(myMembershipProvider).isActive);
          _estimating = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _estimateError = e.toString();
          _estimating = false;
        });
      }
    }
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

  @override
  Widget build(BuildContext context) {
    final args =
        ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>? ??
        {};
    final address = args['address'] as String? ?? '';
    final landmark =
        (args['landmark'] ?? args['note'])?.toString().trim() ?? '';
    final lat = args['lat'] as double? ?? 0;
    final lng = args['lng'] as double? ?? 0;

    final catalogState = ref.watch(catalogProvider);
    final cart = ref.watch(bookingCartProvider);
    final orderState = ref.watch(orderProvider);
    final authState = ref.watch(authProvider);
    final myMembershipState = ref.watch(myMembershipProvider);
    final showVipBanner = _isVipApplied || myMembershipState.isActive;

    final loyaltyPoints = authState is AuthSuccess
        ? (authState.user['customer_profile']?['loyalty_points'] as int? ?? 0)
        : 0;

    ref.listen<OrderState>(orderProvider, (previous, next) {
      if (next is OrderError) {
        CukonNotification.showError(context, message: next.message);
      } else if (next is OrderCreated) {
        ref.invalidate(customerOrderHistoryProvider);
        if (_isNavigatingToSuccess) return;
        _isNavigatingToSuccess = true;
        ref.read(bookingCartProvider.notifier).clearCart();
        ref.read(orderProvider.notifier).reset();
        Navigator.pushNamedAndRemoveUntil(
          context,
          '/order-success',
          (route) => route.settings.name == '/customer-main' || route.isFirst,
          arguments: {
            'order_id': next.order['id'],
            'total_price': _pendingOrderTotalPrice,
            'address_detail': _pendingOrderAddress,
            'services_count': _pendingOrderServicesCount,
          },
        );
      }
    });

    if (catalogState is! CatalogLoaded) {
      return Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: AppBar(
          backgroundColor: AppColors.gold500,
          foregroundColor: AppColors.white,
          systemOverlayStyle: SystemUiOverlayStyle.light,
          elevation: 0,
          title: const Text(
            'Ringkasan Pesanan',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppColors.white,
            ),
          ),
        ),
        body: const Center(
          child: CircularProgressIndicator(color: AppColors.gold500),
        ),
      );
    }

    final services = catalogState.services.isEmpty
        ? _fallbackServices
        : catalogState.services;
    final products = catalogState.products;

    final selectedServices = services
        .where((s) => cart.selectedServiceIds.contains(asInt(s['id'])))
        .toList();
    final selectedProducts = <Map<String, dynamic>>[];
    int serviceSubtotal = 0;
    int productSubtotal = 0;

    for (final s in selectedServices) {
      final pVal = s['price'];
      final pNum = pVal is num
          ? pVal
          : (num.tryParse(pVal?.toString() ?? '') ?? 0);
      serviceSubtotal += pNum.toInt();
    }
    for (final p in products) {
      final qty = cart.productQuantities[asInt(p['id'])] ?? 0;
      if (qty > 0) {
        selectedProducts.add({...p, 'selected_qty': qty});
        final pVal = p['price'];
        final pNum = pVal is num
            ? pVal
            : (num.tryParse(pVal?.toString() ?? '') ?? 0);
        productSubtotal += (pNum.toInt() * (qty as num)).toInt();
      }
    }

    // Calculate discount from points (server-authoritative loyalty_discount)
    final discountFromPoints =
        (_estimateResult['loyalty_discount'] as num?)?.toInt() ?? 0;
    final effectiveServiceSubtotal = serviceSubtotal - discountFromPoints;
    final totalPrice =
        effectiveServiceSubtotal + productSubtotal + _travelFee.toInt();
    _pendingOrderTotalPrice = totalPrice;
    _pendingOrderAddress = address;
    _pendingOrderServicesCount = selectedServices.length;

    if (selectedServices.isEmpty &&
        !_isNavigatingToSuccess &&
        orderState is! OrderCreated) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && !_isNavigatingToSuccess) {
          Navigator.pop(context);
        }
      });
      return const SizedBox.shrink();
    }

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        systemOverlayStyle: SystemUiOverlayStyle.light,
        elevation: 0,
        title: const Text(
          'Ringkasan Pesanan',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.gray200, width: 1),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: AppColors.gold50,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(
                            LucideIcons.scissors,
                            color: AppColors.gold600,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${selectedServices.length} Layanan Cukur Dipilih',
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.charcoal950,
                                ),
                              ),
                              const SizedBox(height: 3),
                              Text(
                                selectedServices
                                    .map((s) => s['name']?.toString() ?? '')
                                    .join(' • '),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: AppColors.gray500,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        TextButton(
                          onPressed: () {
                            Navigator.popUntil(
                              context,
                              ModalRoute.withName('/select-services'),
                            );
                          },
                          style: TextButton.styleFrom(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 6,
                            ),
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          ),
                          child: const Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                'Ubah',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gold600,
                                ),
                              ),
                              SizedBox(width: 2),
                              Icon(
                                LucideIcons.chevronRight,
                                size: 14,
                                color: AppColors.gold600,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),

                  // === LOYALTY REDEEM SECTION ===
                  if (loyaltyPoints > 0 && serviceSubtotal > 0) ...[
                    const SizedBox(height: 20),
                    const Text(
                      'Gunakan Poin',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.gold500,
                      ),
                    ),
                    const SizedBox(height: 8),
                    AnimatedContainer(
                      duration: const Duration(milliseconds: 300),
                      curve: Curves.easeInOut,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: _pointsRedeemed > 0
                            ? AppColors.gold50.withValues(alpha: 0.25)
                            : AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: _pointsRedeemed > 0
                              ? AppColors.gold500
                              : AppColors.gray200,
                          width: _pointsRedeemed > 0 ? 1.5 : 1,
                        ),
                        boxShadow: _pointsRedeemed > 0
                            ? [
                                BoxShadow(
                                  color: AppColors.gold500.withValues(
                                    alpha: 0.25,
                                  ),
                                  blurRadius: 16,
                                  offset: const Offset(0, 4),
                                ),
                              ]
                            : null,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(6),
                                decoration: BoxDecoration(
                                  color: AppColors.gold50,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: const Icon(
                                  LucideIcons.star,
                                  size: 16,
                                  color: AppColors.gold500,
                                ),
                              ),
                              const SizedBox(width: 10),
                              Text(
                                'Anda punya $loyaltyPoints poin',
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray900,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: _pointsController,
                                  keyboardType: TextInputType.number,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.gray900,
                                  ),
                                  decoration: InputDecoration(
                                    hintText: 'Jumlah poin',
                                    hintStyle: const TextStyle(
                                      fontSize: 13,
                                      color: AppColors.gray400,
                                    ),
                                    border: OutlineInputBorder(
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
                                    contentPadding: const EdgeInsets.symmetric(
                                      horizontal: 12,
                                      vertical: 10,
                                    ),
                                  ),
                                  onChanged: (value) {
                                    final parsed = int.tryParse(value) ?? 0;
                                    final maxAllowed =
                                        loyaltyPoints < (serviceSubtotal ~/ 100)
                                        ? loyaltyPoints
                                        : serviceSubtotal ~/ 100;
                                    setState(() {
                                      _pointsRedeemed = parsed > maxAllowed
                                          ? maxAllowed
                                          : parsed;
                                      if (_pointsRedeemed < 0) {
                                        _pointsRedeemed = 0;
                                      }
                                    });
                                    _fetchEstimate();
                                  },
                                ),
                              ),
                              const SizedBox(width: 8),
                              GestureDetector(
                                onTap: () {
                                  final maxAllowed =
                                      loyaltyPoints < (serviceSubtotal ~/ 100)
                                      ? loyaltyPoints
                                      : serviceSubtotal ~/ 100;
                                  setState(() {
                                    _pointsRedeemed = maxAllowed;
                                    _pointsController.text = maxAllowed
                                        .toString();
                                  });
                                  _fetchEstimate();
                                },
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 10,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.gold50,
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(
                                      color: AppColors.gold300,
                                    ),
                                  ),
                                  child: const Text(
                                    'Semua',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gold700,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          AnimatedSize(
                            duration: const Duration(milliseconds: 250),
                            curve: Curves.easeOut,
                            child: _pointsRedeemed > 0
                                ? Padding(
                                    padding: const EdgeInsets.only(top: 10),
                                    child: AnimatedSwitcher(
                                      duration: const Duration(
                                        milliseconds: 250,
                                      ),
                                      transitionBuilder: (child, animation) =>
                                          FadeTransition(
                                            opacity: animation,
                                            child: SlideTransition(
                                              position: Tween<Offset>(
                                                begin: const Offset(0, -0.2),
                                                end: Offset.zero,
                                              ).animate(animation),
                                              child: child,
                                            ),
                                          ),
                                      child: Row(
                                        key: ValueKey(_pointsRedeemed),
                                        children: [
                                          const Icon(
                                            LucideIcons.tag,
                                            size: 14,
                                            color: AppColors.statusSuccess,
                                          ),
                                          const SizedBox(width: 6),
                                          Text(
                                            'Diskon: -${_formatPrice(discountFromPoints)}',
                                            style: const TextStyle(
                                              fontSize: 13,
                                              fontWeight: FontWeight.w600,
                                              color: AppColors.statusSuccess,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  )
                                : const SizedBox.shrink(),
                          ),
                        ],
                      ),
                    ),
                  ],

                  const SizedBox(height: 20),
                  const Text(
                    'Alamat Lokasi Cukur',
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.charcoal950,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppColors.gray200, width: 1),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          address,
                          style: const TextStyle(
                            fontSize: 14,
                            color: AppColors.gray900,
                          ),
                        ),
                        if (landmark.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Icon(
                                LucideIcons.home,
                                size: 14,
                                color: AppColors.gray500,
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  'Patokan: $landmark',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppColors.gray600,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                        if (_distanceKm > 0) ...[
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              const Icon(
                                LucideIcons.mapPin,
                                size: 14,
                                color: AppColors.gold500,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                'Jarak: ${_distanceKm.toStringAsFixed(1)} km',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray700,
                                ),
                              ),
                              const SizedBox(width: 8),
                              const Text(
                                '•',
                                style: TextStyle(color: AppColors.gray400),
                              ),
                              const SizedBox(width: 8),
                              const Icon(
                                LucideIcons.clock,
                                size: 14,
                                color: AppColors.gold500,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                'Estimasi tiba ± ${(_distanceKm * 4 + 10).round()} mnt',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray700,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  // === VIP BENEFIT BANNER ===
                  AnimatedSize(
                    duration: const Duration(milliseconds: 300),
                    curve: Curves.easeInOut,
                    child: showVipBanner
                        ? Container(
                            margin: const EdgeInsets.only(bottom: 20),
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              gradient: const LinearGradient(
                                colors: [Color(0xFF1F4A2C), Color(0xFF2E6B40)],
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                              ),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: const Color(0xFFD4AF37),
                                width: 1.5,
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: AppColors.statusSuccess.withValues(
                                    alpha: 0.25,
                                  ),
                                  blurRadius: 10,
                                  offset: const Offset(0, 4),
                                ),
                              ],
                            ),
                            child: const Row(
                              children: [
                                Icon(
                                  LucideIcons.crown,
                                  color: Color(0xFFD4AF37),
                                  size: 22,
                                ),
                                SizedBox(width: 12),
                                Expanded(
                                  child: Text(
                                    '👑 Benefit CUKON Club Terpasang: Bebas Biaya Transportasi Rp 0 & Diskon 10%!',
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700,
                                      height: 1.3,
                                      color: AppColors.white,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          )
                        : const SizedBox.shrink(),
                  ),
                  const SizedBox(height: 18),
                  const Text(
                    'Metode Pembayaran',
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.charcoal950,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppColors.gray200, width: 1),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: AppColors.gold50,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: const Icon(
                            LucideIcons.banknote,
                            color: AppColors.gold600,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Tunai (Cash)',
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.charcoal950,
                                ),
                              ),
                              SizedBox(height: 2),
                              Text(
                                'Bayar langsung ke barber saat cukur selesai',
                                style: TextStyle(
                                  fontSize: 11,
                                  color: AppColors.gray500,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.statusSuccess.withValues(
                              alpha: 0.12,
                            ),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: const Text(
                            'Dipilih ✓',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: AppColors.statusSuccess,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  const Text(
                    'Rincian Pembayaran',
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.charcoal950,
                    ),
                  ),
                  const SizedBox(height: 8),
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 300),
                    curve: Curves.easeInOut,
                    padding: const EdgeInsets.symmetric(
                      vertical: 12,
                      horizontal: 16,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.gold50,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: _pointsRedeemed > 0
                            ? AppColors.gold500
                            : AppColors.gold300,
                        width: _pointsRedeemed > 0 ? 1.5 : 1,
                      ),
                      boxShadow: _pointsRedeemed > 0
                          ? [
                              BoxShadow(
                                color: AppColors.gold500.withValues(
                                  alpha: 0.15,
                                ),
                                blurRadius: 12,
                                offset: const Offset(0, 2),
                              ),
                            ]
                          : null,
                    ),
                    child: Column(
                      children: [
                        ...selectedServices.map(
                          (s) => Padding(
                            padding: const EdgeInsets.only(bottom: 6),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    s['name']?.toString() ?? '',
                                    style: const TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w400,
                                      color: AppColors.gray700,
                                    ),
                                  ),
                                ),
                                Text(
                                  _formatPrice(s['price']),
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w500,
                                    color: AppColors.gray800,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (selectedProducts.isNotEmpty) ...[
                          ...selectedProducts.map(
                            (p) => Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Text(
                                      '${p['name']} (x${p['selected_qty']})',
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w400,
                                        color: AppColors.gray700,
                                      ),
                                    ),
                                  ),
                                  Text(
                                    _formatPrice(
                                      (p['price'] is num
                                              ? p['price']
                                              : num.tryParse(
                                                      p['price']?.toString() ??
                                                          '',
                                                    ) ??
                                                    0) *
                                          (p['selected_qty'] as num),
                                    ),
                                    style: const TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray800,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                        const Divider(color: AppColors.gold200, height: 16),
                        // === SUBTOTAL LAYANAN ===
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Subtotal Layanan',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                              ),
                            ),
                            Text(
                              _formatPrice(serviceSubtotal),
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray900,
                              ),
                            ),
                          ],
                        ),
                        if (selectedProducts.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Subtotal Produk',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w500,
                                  color: AppColors.gray500,
                                ),
                              ),
                              Text(
                                _formatPrice(productSubtotal),
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray900,
                                ),
                              ),
                            ],
                          ),
                        ],
                        if (_pointsRedeemed > 0) ...[
                          const SizedBox(height: 6),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Diskon Poin',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w500,
                                  color: AppColors.statusSuccess,
                                ),
                              ),
                              AnimatedSwitcher(
                                duration: const Duration(milliseconds: 200),
                                transitionBuilder: (child, animation) =>
                                    ScaleTransition(
                                      scale: animation,
                                      child: child,
                                    ),
                                child: Text(
                                  '-${_formatPrice(discountFromPoints)}',
                                  key: ValueKey(discountFromPoints),
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.statusSuccess,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                        // === TRAVEL FEE BARIS BARU ===
                        if (_estimating) ...[
                          const SizedBox(height: 6),
                          const Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Biaya Perjalanan',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w500,
                                  color: AppColors.gray500,
                                ),
                              ),
                              SizedBox(
                                height: 14,
                                width: 14,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: AppColors.gold500,
                                ),
                              ),
                            ],
                          ),
                        ] else if (_estimateError != null) ...[
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              const Icon(
                                LucideIcons.alertTriangle,
                                size: 14,
                                color: AppColors.statusDanger,
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  'Gagal hitung biaya perjalanan',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppColors.statusDanger,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ] else ...[
                          const SizedBox(height: 6),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Row(
                                children: [
                                  const Text(
                                    'Biaya Perjalanan',
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  GestureDetector(
                                    onTap: () => _showTravelFeeDetail(context),
                                    child: const Icon(
                                      LucideIcons.info,
                                      size: 15,
                                      color: AppColors.gray400,
                                    ),
                                  ),
                                ],
                              ),
                              Text(
                                _formatPrice(_travelFee.toInt()),
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray900,
                                ),
                              ),
                            ],
                          ),
                        ],
                        const Divider(color: AppColors.gray200, height: 16),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Total',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gray900,
                              ),
                            ),
                            _estimating
                                ? const SizedBox(
                                    height: 18,
                                    width: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: AppColors.gold500,
                                    ),
                                  )
                                : AnimatedSwitcher(
                                    duration: const Duration(milliseconds: 250),
                                    transitionBuilder: (child, animation) =>
                                        ScaleTransition(
                                          scale:
                                              Tween<double>(
                                                begin: 0.85,
                                                end: 1.0,
                                              ).animate(
                                                CurvedAnimation(
                                                  parent: animation,
                                                  curve: Curves.easeOut,
                                                ),
                                              ),
                                          child: FadeTransition(
                                            opacity: animation,
                                            child: child,
                                          ),
                                        ),
                                    child: Text(
                                      _formatPrice(totalPrice),
                                      key: ValueKey(totalPrice),
                                      style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.gold700,
                                      ),
                                    ),
                                  ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.gray100,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Row(
                      children: [
                        Icon(
                          LucideIcons.shieldCheck,
                          color: AppColors.statusSuccess,
                          size: 16,
                        ),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Jaminan Cukon: Peralatan steril, barber terverifikasi & harga transparan.',
                            style: TextStyle(
                              fontSize: 11,
                              color: AppColors.gray600,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Container(
              margin: const EdgeInsets.fromLTRB(16, 8, 16, 12),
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
                    final summary = Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          '${selectedServices.length} Layanan Dipilih',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.gray300,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          _formatPrice(totalPrice),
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
                      label: 'Pesan Sekarang',
                      icon: LucideIcons.arrowRight,
                      iconPosition: CukonIconPosition.trailing,
                      labelFontSize: 12,
                      padding: const EdgeInsets.symmetric(horizontal: 8),
                      isLoading: orderState is OrderCreating,
                      onPressed: _estimateError != null || _estimating
                          ? null
                          : () {
                              final productIds = <int>[];
                              final productQtys = <int, int>{};
                              for (final p in selectedProducts) {
                                final id = asInt(p['id']);
                                productIds.add(id);
                                productQtys[id] = asInt(p['selected_qty']);
                              }
                              ref
                                  .read(orderProvider.notifier)
                                  .createOrder(
                                    serviceIds: selectedServices
                                        .map((s) => asInt(s['id']))
                                        .toList(),
                                    productIds: productIds.isEmpty
                                        ? null
                                        : productIds,
                                    productQuantities: productQtys.isEmpty
                                        ? null
                                        : productQtys,
                                    lat: lat,
                                    lng: lng,
                                    addressDetail: address,
                                    pointsRedeemed: _pointsRedeemed,
                                  );
                            },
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
            ),
          ],
        ),
      ),
    );
  }
}
