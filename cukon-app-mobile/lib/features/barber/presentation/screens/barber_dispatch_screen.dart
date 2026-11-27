import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/fcm_service.dart';
import '../../../../services/websocket_provider.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../barber_dispatch_provider.dart';
import '../../domain/barber_state.dart';
import '../providers/location_provider.dart';
import 'barber_order_history_screen.dart';
import '../../../notifications/presentation/providers/notification_provider.dart';
import '../../../notifications/presentation/screens/notification_screen.dart';

class BarberDispatchScreen extends ConsumerStatefulWidget {
  const BarberDispatchScreen({super.key});

  @override
  ConsumerState<BarberDispatchScreen> createState() =>
      _BarberDispatchScreenState();
}

class _BarberDispatchScreenState extends ConsumerState<BarberDispatchScreen> {
  bool _wsConnected = false;
  Timer? _pollingTimer;

  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      unawaited(_connectIfNeeded());
      unawaited(
        ref.read(barberDispatchProvider.notifier).syncCurrentAvailability(),
      );
    });
    _pollingTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (mounted && ref.read(barberDispatchProvider).isOnline) {
        unawaited(
          ref
              .read(barberDispatchProvider.notifier)
              .fetchPendingOrders(silent: true),
        );
      }
    });
  }

  Future<void> _connectIfNeeded() async {
    if (_wsConnected) return;
    final authState = ref.read(authProvider);
    if (authState is AuthSuccess) {
      _wsConnected = true;
      final ws = ref.read(webSocketServiceProvider);
      if (!ws.isConnected) {
        // Host/port are derived from ApiEndpoints.baseUrl inside WebSocketService
        await ws.connect(token: authState.token, appKey: 'reverb-dev-key');
      }
      final userId = (authState.user['id'] is num
          ? (authState.user['id'] as num).toInt()
          : int.tryParse(authState.user['id']?.toString() ?? '') ?? 0);
      await ref.read(barberDispatchProvider.notifier).listenForOrders(userId);
    }
  }

  @override
  void dispose() {
    _pollingTimer?.cancel();
    final authState = ref.read(authProvider);
    if (authState is AuthSuccess) {
      final userId = (authState.user['id'] is num
          ? (authState.user['id'] as num).toInt()
          : int.tryParse(authState.user['id']?.toString() ?? '') ?? 0);
      ref.read(barberDispatchProvider.notifier).stopListening(userId);
    }
    super.dispose();
  }

  String _formatPrice(dynamic priceVal) {
    final num price = priceVal is num
        ? priceVal
        : (num.tryParse(priceVal?.toString() ?? '') ?? 0);
    final chars = price.toInt().toString().split('').reversed.toList();
    final b = StringBuffer('Rp ');
    for (var i = chars.length - 1; i >= 0; i--) {
      b.write(chars[i]);
      if (i > 0 && i % 3 == 0) b.write('.');
    }
    return b.toString();
  }

  Widget _buildIncomingOrderFallback(IncomingOrder order) {
    final orderId = order.orderId.toString().padLeft(7, '0');
    final customerName = order.customerName.trim().isEmpty
        ? 'Pelanggan Cukon'
        : order.customerName.trim();

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gold300),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pesanan #$orderId',
            style: const TextStyle(
              color: AppColors.gray900,
              fontSize: 15,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            customerName,
            style: const TextStyle(
              color: AppColors.gray800,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 6),
          const Text(
            'Detail pesanan tidak dapat ditampilkan sepenuhnya.',
            style: TextStyle(color: AppColors.gray500, fontSize: 12),
          ),
          const SizedBox(height: 8),
          Text(
            _formatPrice(order.totalPrice),
            style: const TextStyle(
              color: AppColors.statusSuccess,
              fontWeight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOngoingOrderCard(
    BuildContext context,
    Map<String, dynamic> order,
  ) {
    final orderId = (order['id'] ?? 0).toString();
    final customer = order['customer'] is Map
        ? order['customer'] as Map
        : const {};
    final rawCustomerName = customer['name']?.toString().trim() ?? '';
    final customerName = rawCustomerName.isEmpty
        ? 'Pelanggan'
        : rawCustomerName;
    final address = order['address_detail']?.toString().trim() ?? '';

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [AppColors.gold50, AppColors.white],
        ),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gold300),
        boxShadow: [
          BoxShadow(
            color: AppColors.gold500.withOpacity(0.18),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const _PulsingBadge(
            label: 'SEDANG BERJALAN',
            color: AppColors.gold700,
          ),
          const SizedBox(height: 12),
          Text(
            'Pesanan #${orderId.toString().padLeft(7, '0')}',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: AppColors.gray900,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            customerName,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: AppColors.gray700,
            ),
          ),
          if (address.isNotEmpty) ...[
            const SizedBox(height: 10),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  LucideIcons.mapPin,
                  size: 16,
                  color: AppColors.gold700,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    address,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.gray600,
                      height: 1.35,
                    ),
                  ),
                ),
              ],
            ),
          ],
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Divider(height: 1, color: AppColors.gold200),
          ),
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Kas tunai yang harus ditagih',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: AppColors.gray600,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                _formatPrice(order['total_price']),
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppColors.gold700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () {
                Navigator.pushNamed(
                  context,
                  '/barber-active-order',
                  arguments: order,
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.gold500,
                foregroundColor: AppColors.white,
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 13,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                elevation: 2,
              ),
              child: const Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(LucideIcons.play, size: 17),
                  SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      'Lanjutkan Eksekusi Pesanan',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    ref.watch(locationProvider);
    final state = ref.watch(barberDispatchProvider);
    final orderHistory = ref.watch(barberOrderHistoryProvider);
    final historyOrders = orderHistory.asData?.value ?? [];
    final now = DateTime.now();
    final todayCompletedOrders = historyOrders.where((order) {
      if (order is! Map) return false;
      if (order['status']?.toString() != 'completed') return false;
      final timeStr =
          order['completed_at']?.toString() ?? order['created_at']?.toString();
      if (timeStr == null) return false;
      final dt = DateTime.tryParse(timeStr);
      if (dt == null) return false;
      final localDt = dt.toLocal();
      return localDt.year == now.year &&
          localDt.month == now.month &&
          localDt.day == now.day;
    }).toList();

    final todayOrderCount = todayCompletedOrders.length;
    final todayCash = todayCompletedOrders.fold<num>(0, (sum, order) {
      final isCash = order['payment_method']?.toString() == 'cash';
      if (isCash) {
        final rawPrice = order['total_price'];
        final num price = (rawPrice is num)
            ? rawPrice
            : (num.tryParse(rawPrice?.toString() ?? '') ?? 0);
        return sum + price;
      }
      return sum;
    });

    Map<String, dynamic>? activeOngoingOrder;
    for (final order in historyOrders) {
      if (order is Map &&
          const {
            'accepted',
            'on_the_way',
            'arrived',
            'in_progress',
          }.contains(order['status']?.toString().toLowerCase().trim())) {
        activeOngoingOrder = Map<String, dynamic>.from(order);
        break;
      }
    }

    ref.listen(authProvider, (prev, next) {
      if (prev is AuthSuccess && next is! AuthSuccess) {
        // Logged out: tear down WS so a later login reconnects with a fresh token.
        ref.read(webSocketServiceProvider).disconnect();
        _wsConnected = false;
      } else if (next is AuthSuccess && !_wsConnected) {
        unawaited(_connectIfNeeded());
        unawaited(
          ref.read(barberDispatchProvider.notifier).syncCurrentAvailability(),
        );
      }
    });

    ref.listen<BarberDispatchState>(barberDispatchProvider, (prev, next) {
      if (next.error != null) {
        CukonNotification.showError(context, message: next.error!);
        ref.read(barberDispatchProvider.notifier).clearError();
      }

      if (next.activeOrderData != null && prev?.activeOrderData == null) {
        Navigator.pushNamed(
          context,
          '/barber-active-order',
          arguments: next.activeOrderData,
        );
      }
    });

    final authState = ref.watch(authProvider);
    final user = authState is AuthSuccess ? authState.user : null;
    final barberProfileMap = user?['barber_profile'] as Map<String, dynamic>?;
    final ratingAvgVal = barberProfileMap?['rating_avg'] ?? user?['rating_avg'];
    final ratingAvg =
        (ratingAvgVal is num
            ? ratingAvgVal.toDouble()
            : double.tryParse(ratingAvgVal?.toString() ?? '')) ??
        5.0;
    final ratingCountVal =
        barberProfileMap?['rating_count'] ?? user?['rating_count'];
    final ratingCount =
        (ratingCountVal is num
            ? ratingCountVal.toInt()
            : int.tryParse(ratingCountVal?.toString() ?? '')) ??
        0;

    final barberName = user?['name']?.toString().trim() ?? '';

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        body: RefreshIndicator(
          color: AppColors.gold500,
          onRefresh: () async {
            ref.invalidate(barberOrderHistoryProvider);
            await Future.wait<void>([
              ref.read(barberDispatchProvider.notifier).fetchPendingOrders(),
              ref.read(barberOrderHistoryProvider.future).then<void>((_) {}),
              ref
                  .read(authProvider.notifier)
                  .refreshProfile()
                  .then<void>((_) {}),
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
                  child: Container(
                    width: double.infinity,
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 22),
                    child: Row(
                      children: [
                        Container(
                          width: 46,
                          height: 46,
                          decoration: BoxDecoration(
                            color: AppColors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: AppColors.gold200,
                              width: 1.5,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.charcoal950.withOpacity(0.12),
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
                                'Halo, ${barberName.isNotEmpty ? barberName : 'Pegawai Barber'}!',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.white,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                              const SizedBox(height: 4),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 3,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.charcoal950.withOpacity(0.4),
                                  borderRadius: BorderRadius.circular(20),
                                  border: Border.all(
                                    color: AppColors.white.withOpacity(0.35),
                                  ),
                                ),
                                child: const Text(
                                  'Pegawai Barber',
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.white,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 10),
                        Consumer(
                          builder: (context, ref, _) {
                            final unreadCount =
                                ref.watch(notificationProvider).unreadCount;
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
                                  color: AppColors.white.withOpacity(0.18),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppColors.white.withOpacity(0.35),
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
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    // === REPUTATION BADGE PEGAWAI ===
                    Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 10,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.gray200),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.charcoal950.withOpacity(0.06),
                            blurRadius: 16,
                            offset: const Offset(0, 5),
                          ),
                        ],
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Row(
                            children: [
                              Icon(
                                LucideIcons.award,
                                size: 18,
                                color: AppColors.gold500,
                              ),
                              SizedBox(width: 8),
                              Text(
                                'Reputasi Pegawai',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray900,
                                ),
                              ),
                            ],
                          ),
                          Flexible(
                            child: Row(
                              children: [
                                const Icon(
                                  LucideIcons.star,
                                  size: 16,
                                  color: AppColors.gold500,
                                ),
                                const SizedBox(width: 4),
                                Text(
                                  ratingAvg.toStringAsFixed(1),
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gray900,
                                  ),
                                ),
                                const SizedBox(width: 4),
                                Flexible(
                                  child: Text(
                                    '($ratingCount ulasan)',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    // === TOGGLE STATUS KERJA CARD ===
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: state.isOnline
                              ? AppColors.statusSuccess
                              : AppColors.gray200,
                          width: 1,
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.charcoal950.withOpacity(0.05),
                            blurRadius: 14,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 48,
                            height: 48,
                            decoration: BoxDecoration(
                              color: state.isOnline
                                  ? AppColors.statusSuccess.withOpacity(0.10)
                                  : AppColors.gray200.withOpacity(0.3),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Icon(
                              state.isOnline
                                  ? LucideIcons.wifi
                                  : LucideIcons.wifiOff,
                              size: 24,
                              color: state.isOnline
                                  ? AppColors.statusSuccess
                                  : AppColors.gray400,
                            ),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    _PulsingDot(
                                      color: state.isOnline
                                          ? AppColors.statusSuccess
                                          : AppColors.gray400,
                                      size: 8,
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      state.isOnline
                                          ? 'Kamu Sedang Online'
                                          : 'Kamu Sedang Offline',
                                      style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.gray900,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  state.isOnline
                                      ? 'Siap menerima order dari pelanggan'
                                      : 'Nyalakan untuk mulai menerima order',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w500,
                                    color: AppColors.gray500,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          state.isToggling
                              ? const SizedBox(
                                  height: 24,
                                  width: 24,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: AppColors.gold500,
                                  ),
                                )
                              : GestureDetector(
                                  onTap: () {
                                    ref
                                        .read(barberDispatchProvider.notifier)
                                        .toggleOnline();
                                  },
                                  child: Opacity(
                                    opacity: 1.0,
                                    child: Container(
                                      width: 52,
                                      height: 28,
                                      decoration: BoxDecoration(
                                        color: state.isOnline
                                            ? AppColors.statusSuccess
                                            : AppColors.gray200,
                                        borderRadius: BorderRadius.circular(14),
                                      ),
                                      padding: const EdgeInsets.all(2),
                                      child: AnimatedAlign(
                                        duration: const Duration(
                                          milliseconds: 200,
                                        ),
                                        alignment: state.isOnline
                                            ? Alignment.centerRight
                                            : Alignment.centerLeft,
                                        child: Container(
                                          width: 24,
                                          height: 24,
                                          decoration: const BoxDecoration(
                                            color: AppColors.white,
                                            shape: BoxShape.circle,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),

                    // === STAT HARIAN ===
                    Row(
                      children: [
                        Expanded(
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
                                    size: 16,
                                    color: AppColors.gold500,
                                  ),
                                ),
                                const SizedBox(height: 10),
                                Text(
                                  '$todayOrderCount',
                                  style: TextStyle(
                                    fontSize: 24,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gray900,
                                  ),
                                ),
                                const Text(
                                  'Order Hari Ini',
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
                        const SizedBox(width: 12),
                        Expanded(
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
                                    LucideIcons.banknote,
                                    size: 16,
                                    color: AppColors.gold500,
                                  ),
                                ),
                                const SizedBox(height: 10),
                                Text(
                                  _formatPrice(todayCash),
                                  style: const TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gray900,
                                  ),
                                ),
                                const Text(
                                  'Kas Tunai Hari Ini',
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
                    const SizedBox(height: 12),

                    if (activeOngoingOrder != null)
                      _buildOngoingOrderCard(context, activeOngoingOrder),

                    // === INCOMING ORDERS ===
                    Row(
                      children: [
                        Container(
                          width: 3,
                          height: 14,
                          decoration: BoxDecoration(
                            color: AppColors.gold500,
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          'Order Masuk (${state.orders.length})',
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray900,
                          ),
                        ),
                        if (state.orders.isNotEmpty) ...[
                          const SizedBox(width: 8),
                          const _PulsingBadge(
                            label: 'BARU',
                            color: AppColors.gold500,
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 12),

                    if (state.orders.isEmpty)
                      Container(
                        padding: const EdgeInsets.all(32),
                        decoration: BoxDecoration(
                          color: AppColors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.gray200,
                            width: 1,
                          ),
                        ),
                        child: Column(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(16),
                              decoration: BoxDecoration(
                                color: AppColors.gold50,
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(
                                LucideIcons.inbox,
                                size: 32,
                                color: AppColors.gold500,
                              ),
                            ),
                            const SizedBox(height: 16),
                            const Text(
                              'Belum Ada Order Masuk',
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray900,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              state.isOnline
                                  ? 'Order akan muncul di sini secara real-time.'
                                  : 'Nyalakan status Online untuk mulai menerima order.',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                                height: 1.4,
                              ),
                            ),
                          ],
                        ),
                      )
                    else
                      ...state.orders.map((order) {
                        try {
                          final rawCustomerName = order.customerName.trim();
                          final customerName = rawCustomerName.isEmpty
                              ? 'Pelanggan Cukon'
                              : rawCustomerName;
                          final itemsText = order.items
                              .map(
                                (item) =>
                                    item['service_name']?.toString().trim() ??
                                    '',
                              )
                              .where((n) => n.isNotEmpty)
                              .join(', ');
                          final displayServices = itemsText.isEmpty
                              ? 'Cukur Reguler (Cukur Biasa)'
                              : itemsText;
                          final displayAddress = order.address.trim().isEmpty
                              ? 'Alamat tidak tersedia'
                              : order.address.trim();
                          final isAccepting =
                              state.acceptingOrderId ==
                              order.orderId.toString();
                          final formattedOrderId =
                              '#${order.orderId.toString().padLeft(7, '0')}';
                          final income = Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Estimasi Pendapatan',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w500,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    _formatPrice(order.totalPrice),
                                    style: const TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                      color: AppColors.statusSuccess,
                                      letterSpacing: -0.3,
                                    ),
                                  ),
                                ],
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.gold50,
                                  borderRadius: BorderRadius.circular(6),
                                  border: Border.all(
                                    color: AppColors.gold200,
                                  ),
                                ),
                                child: const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      LucideIcons.banknote,
                                      size: 13,
                                      color: AppColors.gold600,
                                    ),
                                    SizedBox(width: 4),
                                    Text(
                                      'Tunai',
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.gold700,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          );
                          final actions = Row(
                            children: [
                              Expanded(
                                flex: 3,
                                child: SizedBox(
                                  height: 46,
                                  child: OutlinedButton(
                                    onPressed: isAccepting
                                        ? null
                                        : () async {
                                            unawaited(FcmService.cancelOrderNotification(order.orderId));
                                            final ok = await ref
                                                .read(
                                                  barberDispatchProvider.notifier,
                                                )
                                                .rejectOrder(order.orderId);
                                            if (context.mounted && ok) {
                                              CukonNotification.showSuccess(
                                                context,
                                                message: 'Penugasan pesanan berhasil ditolak.',
                                              );
                                            }
                                          },
                                    style: OutlinedButton.styleFrom(
                                      backgroundColor: AppColors.white,
                                      foregroundColor: AppColors.statusDanger,
                                      side: BorderSide(
                                        color: AppColors.statusDanger
                                            .withOpacity(0.4),
                                        width: 1.2,
                                      ),
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      padding: EdgeInsets.zero,
                                      elevation: 0,
                                    ),
                                    child: const Text(
                                      'Tolak',
                                      style: TextStyle(
                                        fontWeight: FontWeight.w700,
                                        fontSize: 14,
                                        color: AppColors.statusDanger,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                flex: 7,
                                child: SizedBox(
                                  height: 46,
                                  child: DecoratedBox(
                                    decoration: BoxDecoration(
                                      gradient: const LinearGradient(
                                        colors: [
                                          Color(0xFFD4AF37),
                                          Color(0xFFA9782F),
                                        ],
                                        begin: Alignment.topLeft,
                                        end: Alignment.bottomRight,
                                      ),
                                      borderRadius: BorderRadius.circular(12),
                                      boxShadow: [
                                        BoxShadow(
                                          color: const Color(
                                            0xFFA9782F,
                                          ).withOpacity(0.32),
                                          blurRadius: 10,
                                          offset: const Offset(0, 4),
                                        ),
                                      ],
                                    ),
                                    child: ElevatedButton(
                                      onPressed: isAccepting
                                          ? null
                                          : () => ref
                                                .read(
                                                  barberDispatchProvider
                                                      .notifier,
                                                )
                                                .acceptOrder(order.orderId),
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: Colors.transparent,
                                        disabledBackgroundColor:
                                            Colors.transparent,
                                        shadowColor: Colors.transparent,
                                        elevation: 0,
                                        shape: RoundedRectangleBorder(
                                          borderRadius:
                                              BorderRadius.circular(12),
                                        ),
                                        padding: EdgeInsets.zero,
                                      ),
                                      child: isAccepting
                                          ? const SizedBox(
                                              width: 18,
                                              height: 18,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2.2,
                                                color: AppColors.white,
                                              ),
                                            )
                                          : const Row(
                                              mainAxisAlignment:
                                                  MainAxisAlignment.center,
                                              children: [
                                                Icon(
                                                  LucideIcons.check,
                                                  size: 18,
                                                  color: AppColors.white,
                                                ),
                                                SizedBox(width: 8),
                                                Text(
                                                  'Terima Tugas',
                                                  style: TextStyle(
                                                    fontWeight: FontWeight.w700,
                                                    fontSize: 14,
                                                    color: AppColors.white,
                                                    letterSpacing: 0.2,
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

                          return Container(
                            margin: const EdgeInsets.only(bottom: 16),
                            decoration: BoxDecoration(
                              gradient: const LinearGradient(
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                                colors: [AppColors.gold50, AppColors.white],
                              ),
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(
                                color: AppColors.gold300,
                                width: 1.2,
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: AppColors.gold500.withOpacity(0.12),
                                  blurRadius: 16,
                                  offset: const Offset(0, 6),
                                ),
                              ],
                            ),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(15),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  TweenAnimationBuilder<double>(
                                    tween: Tween(begin: 1.0, end: 0.0),
                                    duration: const Duration(seconds: 45),
                                    builder: (context, value, child) {
                                      return LinearProgressIndicator(
                                        value: value,
                                        backgroundColor: AppColors.gold100,
                                        color: value > 0.3
                                            ? AppColors.gold500
                                            : AppColors.statusDanger,
                                        minHeight: 4,
                                      );
                                    },
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.all(16),
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment:
                                              MainAxisAlignment.spaceBetween,
                                          children: [
                                            Expanded(
                                              child: Text(
                                                'Pesanan $formattedOrderId',
                                                style: const TextStyle(
                                                  fontSize: 16,
                                                  fontWeight: FontWeight.w800,
                                                  color: AppColors.gray900,
                                                  letterSpacing: -0.2,
                                                ),
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                            ),
                                            const SizedBox(width: 8),
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 10,
                                                    vertical: 4,
                                                  ),
                                              decoration: BoxDecoration(
                                                color: AppColors.gold100,
                                                borderRadius:
                                                    BorderRadius.circular(20),
                                                border: Border.all(
                                                  color: AppColors.gold300,
                                                ),
                                              ),
                                              child: const Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  Icon(
                                                    LucideIcons.sparkles,
                                                    size: 12,
                                                    color: AppColors.gold600,
                                                  ),
                                                  SizedBox(width: 4),
                                                  Text(
                                                    'TUGAS BARU',
                                                    style: TextStyle(
                                                      fontSize: 11,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                      color: AppColors.gold600,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 12),
                                        Row(
                                          children: [
                                            ClipOval(
                                              child: Container(
                                                width: 38,
                                                height: 38,
                                                decoration: BoxDecoration(
                                                  color: AppColors.gold100,
                                                  shape: BoxShape.circle,
                                                  border: Border.all(
                                                    color: AppColors.gold300,
                                                  ),
                                                ),
                                                alignment: Alignment.center,
                                                child: (order.customerPhotoUrl != null &&
                                                        order.customerPhotoUrl!.trim().isNotEmpty)
                                                    ? CachedNetworkImage(
                                                        imageUrl: order.customerPhotoUrl!.trim(),
                                                        width: 38,
                                                        height: 38,
                                                        fit: BoxFit.cover,
                                                        placeholder: (_, _) => Center(
                                                          child: Text(
                                                            customerName.isNotEmpty
                                                                ? customerName[0]
                                                                      .toUpperCase()
                                                                : 'P',
                                                            style: const TextStyle(
                                                              fontSize: 16,
                                                              fontWeight: FontWeight.w700,
                                                              color: AppColors.gold600,
                                                            ),
                                                          ),
                                                        ),
                                                        errorWidget: (_, _, _) => Center(
                                                          child: Text(
                                                            customerName.isNotEmpty
                                                                ? customerName[0]
                                                                      .toUpperCase()
                                                                : 'P',
                                                            style: const TextStyle(
                                                              fontSize: 16,
                                                              fontWeight: FontWeight.w700,
                                                              color: AppColors.gold600,
                                                            ),
                                                          ),
                                                        ),
                                                      )
                                                    : Text(
                                                        customerName.isNotEmpty
                                                            ? customerName[0]
                                                                  .toUpperCase()
                                                            : 'P',
                                                        style: const TextStyle(
                                                          fontSize: 16,
                                                          fontWeight: FontWeight.w700,
                                                          color: AppColors.gold600,
                                                        ),
                                                      ),
                                              ),
                                            ),
                                            const SizedBox(width: 10),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    customerName,
                                                    style: const TextStyle(
                                                      fontSize: 14,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                      color: AppColors.gray900,
                                                    ),
                                                    maxLines: 1,
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                  ),
                                                  const Text(
                                                    'Pelanggan Cukon',
                                                    style: TextStyle(
                                                      fontSize: 12,
                                                      fontWeight:
                                                          FontWeight.w500,
                                                      color: AppColors.gray500,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 12),
                                        Container(
                                          padding: const EdgeInsets.all(12),
                                          decoration: BoxDecoration(
                                            color: AppColors.white,
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                            border: Border.all(
                                              color: AppColors.gray200,
                                            ),
                                          ),
                                          child: Column(
                                            children: [
                                              Row(
                                                children: [
                                                  const Icon(
                                                    LucideIcons.scissors,
                                                    size: 15,
                                                    color: AppColors.gold600,
                                                  ),
                                                  const SizedBox(width: 8),
                                                  Expanded(
                                                    child: Text(
                                                      displayServices,
                                                      style: const TextStyle(
                                                        fontSize: 13,
                                                        fontWeight:
                                                            FontWeight.w600,
                                                        color:
                                                            AppColors.gray800,
                                                      ),
                                                      maxLines: 2,
                                                      overflow:
                                                          TextOverflow.ellipsis,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                              const Padding(
                                                padding: EdgeInsets.symmetric(
                                                  vertical: 8,
                                                ),
                                                child: Divider(
                                                  height: 1,
                                                  color: AppColors.gray100,
                                                ),
                                              ),
                                              Row(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  const Icon(
                                                    LucideIcons.mapPin,
                                                    size: 15,
                                                    color: AppColors.gray500,
                                                  ),
                                                  const SizedBox(width: 8),
                                                  Expanded(
                                                    child: Text(
                                                      displayAddress,
                                                      style: const TextStyle(
                                                        fontSize: 12,
                                                        fontWeight:
                                                            FontWeight.w500,
                                                        color:
                                                            AppColors.gray600,
                                                        height: 1.3,
                                                      ),
                                                      maxLines: 2,
                                                      overflow:
                                                          TextOverflow.ellipsis,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(height: 14),
                                        income,
                                        const SizedBox(height: 14),
                                        actions,
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        } catch (error, stackTrace) {
                          debugPrint(
                            'Gagal merender kartu order ${order.orderId}: $error',
                          );
                          debugPrintStack(stackTrace: stackTrace);
                          return _buildIncomingOrderFallback(order);
                        }
                      }),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PulsingDot extends StatefulWidget {
  final Color color;
  final double size;

  const _PulsingDot({required this.color, this.size = 10.0});

  @override
  State<_PulsingDot> createState() => _PulsingDotState();
}

class _PulsingDotState extends State<_PulsingDot>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _animation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 300),
    )..repeat(reverse: true);
    _animation = Tween<double>(
      begin: 0.6,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: _animation,
      child: FadeTransition(
        opacity: _animation,
        child: Container(
          width: widget.size,
          height: widget.size,
          decoration: BoxDecoration(
            color: widget.color,
            shape: BoxShape.circle,
            boxShadow: [
              BoxShadow(
                color: widget.color.withOpacity(0.5),
                blurRadius: 6,
                spreadRadius: 1,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PulsingBadge extends StatefulWidget {
  final String label;
  final Color color;

  const _PulsingBadge({required this.label, required this.color});

  @override
  State<_PulsingBadge> createState() => _PulsingBadgeState();
}

class _PulsingBadgeState extends State<_PulsingBadge>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _animation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 300),
    )..repeat(reverse: true);
    _animation = Tween<double>(
      begin: 0.9,
      end: 1.03,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: _animation,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(
          color: widget.color.withOpacity(0.15),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: widget.color, width: 1),
          boxShadow: [
            BoxShadow(color: widget.color.withOpacity(0.2), blurRadius: 4),
          ],
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            _PulsingDot(color: widget.color, size: 6),
            const SizedBox(width: 5),
            Text(
              widget.label,
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w700,
                color: widget.color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
