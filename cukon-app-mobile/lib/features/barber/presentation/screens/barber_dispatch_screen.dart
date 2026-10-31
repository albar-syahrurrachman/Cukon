import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/websocket_provider.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../barber_dispatch_provider.dart';
import '../providers/location_provider.dart';
import 'barber_order_history_screen.dart';

class BarberDispatchScreen extends ConsumerStatefulWidget {
  const BarberDispatchScreen({super.key});

  @override
  ConsumerState<BarberDispatchScreen> createState() =>
      _BarberDispatchScreenState();
}

class _BarberDispatchScreenState extends ConsumerState<BarberDispatchScreen> {
  bool _wsConnected = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(() => _connectIfNeeded());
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

  Widget _buildOngoingOrderCard(
    BuildContext context,
    Map<String, dynamic> order,
  ) {
    final orderId = (order['id'] ?? 0).toString().padLeft(7, '0');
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
            color: AppColors.gold500.withValues(alpha: 0.18),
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
            'Pesanan #$orderId',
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
    Map<String, dynamic>? activeOngoingOrder;
    for (final order in orderHistory.asData?.value ?? const <dynamic>[]) {
      if (order is Map &&
          const {
            'accepted',
            'on_the_way',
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
        _connectIfNeeded();
      }
    });

    ref.listen<BarberDispatchState>(barberDispatchProvider, (prev, next) {
      if (next.error != null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(next.error!),
            backgroundColor: AppColors.statusDanger,
            behavior: SnackBarBehavior.floating,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
            ),
          ),
        );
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

    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: RefreshIndicator(
        color: AppColors.gold500,
        onRefresh: () async {
          ref.invalidate(barberOrderHistoryProvider);
          await Future.wait<void>([
            ref.read(barberOrderHistoryProvider.future).then<void>((_) {}),
            ref.read(authProvider.notifier).refreshProfile().then<void>((_) {}),
          ]);
        },
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          children: [
            // === REPUTATION BADGE PEGAWAI ===
            Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.gray200),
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
              ),
              child: Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      color: state.isOnline
                          ? AppColors.statusSuccess.withValues(alpha: 0.10)
                          : AppColors.gray200.withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(
                      state.isOnline ? LucideIcons.wifi : LucideIcons.wifiOff,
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
                                duration: const Duration(milliseconds: 200),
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
                            size: 16,
                            color: AppColors.gold500,
                          ),
                        ),
                        const SizedBox(height: 10),
                        const Text(
                          '0',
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
                            LucideIcons.banknote,
                            size: 16,
                            color: AppColors.gold500,
                          ),
                        ),
                        const SizedBox(height: 10),
                        Text(
                          _formatPrice(0),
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
                  const _PulsingBadge(label: 'BARU', color: AppColors.gold500),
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
                  border: Border.all(color: AppColors.gray200, width: 1),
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
                final itemsText = order.items
                    .map((i) => i['service_name'] as String? ?? '')
                    .where((n) => n.isNotEmpty)
                    .take(3)
                    .join(', ');
                final isAccepting =
                    state.acceptingOrderId == order.orderId.toString();

                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: isAccepting
                          ? AppColors.gold500
                          : AppColors.gray200,
                      width: isAccepting ? 1.5 : 1,
                    ),
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x05000000),
                        blurRadius: 4,
                        offset: Offset(0, 2),
                      ),
                    ],
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(11),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // === COUNTDOWN TIMER VISUAL ===
                        TweenAnimationBuilder<double>(
                          tween: Tween(begin: 1.0, end: 0.0),
                          duration: const Duration(seconds: 30),
                          builder: (context, value, child) {
                            return LinearProgressIndicator(
                              value: value,
                              backgroundColor: AppColors.gray200,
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
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Row(
                                      children: [
                                        const Icon(
                                          LucideIcons.mapPin,
                                          size: 16,
                                          color: AppColors.gray500,
                                        ),
                                        const SizedBox(width: 4),
                                        Expanded(
                                          child: Text(
                                            order.address,
                                            style: const TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w600,
                                              color: AppColors.gray900,
                                            ),
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  const _PulsingBadge(
                                    label: 'BARU',
                                    color: AppColors.gold500,
                                  ),
                                ],
                              ),
                              if (itemsText.isNotEmpty) ...[
                                const SizedBox(height: 6),
                                Text(
                                  itemsText,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w500,
                                    color: AppColors.gray500,
                                  ),
                                ),
                              ],
                              const SizedBox(height: 12),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Text(
                                        'Estimasi pendapatan',
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w500,
                                          color: AppColors.gray400,
                                        ),
                                      ),
                                      Text(
                                        _formatPrice(order.totalPrice),
                                        style: const TextStyle(
                                          fontSize: 16,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.statusSuccess,
                                        ),
                                      ),
                                    ],
                                  ),
                                  Row(
                                    children: [
                                      SizedBox(
                                        height: 36,
                                        child: OutlinedButton(
                                          onPressed: isAccepting
                                              ? null
                                              : () {
                                                  ref
                                                      .read(
                                                        barberDispatchProvider
                                                            .notifier,
                                                      )
                                                      .removeOrder(
                                                        order.orderId,
                                                      );
                                                },
                                          style: OutlinedButton.styleFrom(
                                            foregroundColor:
                                                AppColors.statusDanger,
                                            side: const BorderSide(
                                              color: AppColors.statusDanger,
                                            ),
                                            shape: RoundedRectangleBorder(
                                              borderRadius:
                                                  BorderRadius.circular(8),
                                            ),
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 16,
                                            ),
                                            minimumSize: const Size(0, 36),
                                          ),
                                          child: const Text(
                                            'Tolak',
                                            style: TextStyle(fontSize: 13),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      SizedBox(
                                        height: 36,
                                        child: ElevatedButton(
                                          onPressed: isAccepting
                                              ? null
                                              : () {
                                                  ref
                                                      .read(
                                                        barberDispatchProvider
                                                            .notifier,
                                                      )
                                                      .acceptOrder(
                                                        order.orderId,
                                                      );
                                                },
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: AppColors.gold500,
                                            foregroundColor: AppColors.white,
                                            shape: RoundedRectangleBorder(
                                              borderRadius:
                                                  BorderRadius.circular(8),
                                            ),
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 20,
                                            ),
                                            minimumSize: const Size(0, 36),
                                          ),
                                          child: isAccepting
                                              ? const SizedBox(
                                                  height: 16,
                                                  width: 16,
                                                  child:
                                                      CircularProgressIndicator(
                                                        strokeWidth: 2,
                                                        color: AppColors.white,
                                                      ),
                                                )
                                              : const Text(
                                                  'Terima',
                                                  style: TextStyle(
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              }),
          ],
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
                color: widget.color.withValues(alpha: 0.5),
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
          color: widget.color.withValues(alpha: 0.15),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: widget.color, width: 1),
          boxShadow: [
            BoxShadow(
              color: widget.color.withValues(alpha: 0.2),
              blurRadius: 4,
            ),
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
