import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/domain/auth_state.dart';
import '../../auth/presentation/auth_provider.dart';
import '../data/barber_repository.dart';
import '../domain/barber_state.dart';
import '../../../services/fcm_service.dart';
import '../../../services/websocket_service.dart';
import '../../../services/websocket_provider.dart';

final barberRepositoryProvider = Provider<BarberRepository>((ref) {
  return BarberRepository(ref.watch(dioClientProvider));
});

class BarberDispatchState {
  final List<IncomingOrder> orders;
  final bool isOnline;
  final bool isToggling;
  final String? acceptingOrderId;
  final String? error;
  final int? activeOrderId;
  final Map<String, dynamic>? activeOrderData;

  const BarberDispatchState({
    this.orders = const [],
    this.isOnline = false,
    this.isToggling = false,
    this.acceptingOrderId,
    this.error,
    this.activeOrderId,
    this.activeOrderData,
  });

  BarberDispatchState copyWith({
    List<IncomingOrder>? orders,
    bool? isOnline,
    bool? isToggling,
    String? acceptingOrderId,
    String? error,
    bool clearError = false,
    int? activeOrderId,
    bool clearActiveOrder = false,
    Map<String, dynamic>? activeOrderData,
  }) {
    return BarberDispatchState(
      orders: orders ?? this.orders,
      isOnline: isOnline ?? this.isOnline,
      isToggling: isToggling ?? this.isToggling,
      acceptingOrderId: acceptingOrderId ?? this.acceptingOrderId,
      error: clearError ? null : (error ?? this.error),
      activeOrderId: clearActiveOrder
          ? null
          : (activeOrderId ?? this.activeOrderId),
      activeOrderData: clearActiveOrder
          ? null
          : (activeOrderData ?? this.activeOrderData),
    );
  }
}

class BarberDispatchNotifier extends Notifier<BarberDispatchState> {
  BarberRepository get _repository => ref.read(barberRepositoryProvider);
  WebSocketService get _wsService => ref.read(webSocketServiceProvider);
  Future<void>? _pendingOrdersFetch;
  Future<void>? _availabilitySync;
  bool _hasReportedPendingFetchError = false;

  @override
  BarberDispatchState build() {
    final authState = ref.read(authProvider);
    var initialOnline = false;
    if (authState is AuthSuccess) {
      final profile = authState.user['barber_profile'];
      if (profile is Map) {
        initialOnline = profile['availability_status'] == 'online';
      }
    }

    ref.listen<AuthState>(authProvider, (previous, next) {
      if (next is! AuthSuccess) {
        state = const BarberDispatchState();
      }
    });

    return BarberDispatchState(isOnline: initialOnline);
  }

  void connectWebSocket() async {
    // WebSocket auto-connects when set up - listen for orders
  }

  Future<void> listenForOrders(int barberId) async {
    await _wsService.listenBarber(barberId, (data) {
      final order = IncomingOrder.fromWebSocket(data as Map<String, dynamic>);
      state = state.copyWith(
        orders: [
          order,
          ...state.orders.where(
            (existing) => existing.orderId != order.orderId,
          ),
        ],
      );
    });
  }

  void stopListening(int barberId) {
    _wsService.leaveBarber(barberId);
  }

  Future<void> syncCurrentAvailability() async {
    final inFlight = _availabilitySync;
    if (inFlight != null) {
      await inFlight;
      return;
    }

    final request = _loadCurrentAvailability();
    _availabilitySync = request;
    try {
      await request;
    } finally {
      if (identical(_availabilitySync, request)) {
        _availabilitySync = null;
      }
    }
  }

  Future<void> _loadCurrentAvailability() async {
    state = state.copyWith(isToggling: true, clearError: true);
    try {
      final status = await _repository.getCurrentAvailability();
      final isOnline = status == 'online';
      state = state.copyWith(
        isOnline: isOnline,
        isToggling: false,
        orders: isOnline ? null : const [],
      );
      if (isOnline) {
        await fetchPendingOrders();
      }
    } catch (error) {
      state = state.copyWith(isToggling: false, error: error.toString());
    }
  }

  Future<void> fetchPendingOrders({bool silent = false}) async {
    if (!state.isOnline) {
      if (state.orders.isNotEmpty) {
        state = state.copyWith(orders: const []);
      }
      return;
    }

    final inFlight = _pendingOrdersFetch;
    if (inFlight != null) {
      await inFlight;
      return;
    }

    final request = _loadPendingOrders(silent: silent);
    _pendingOrdersFetch = request;
    try {
      await request;
    } finally {
      if (identical(_pendingOrdersFetch, request)) {
        _pendingOrdersFetch = null;
      }
    }
  }

  Future<void> _loadPendingOrders({required bool silent}) async {
    try {
      final pending = await _repository.getPendingOrders();
      if (!state.isOnline) {
        if (state.orders.isNotEmpty) {
          state = state.copyWith(orders: const []);
        }
        return;
      }
      final activeOrderId = state.activeOrderId;
      final acceptingOrderId = state.acceptingOrderId;
      final nextOrders = pending
          .where(
            (order) =>
                order.orderId != activeOrderId &&
                order.orderId.toString() != acceptingOrderId,
          )
          .toList();
      if (!_sameOrders(state.orders, nextOrders)) {
        state = state.copyWith(orders: nextOrders, clearError: true);
      }
      _hasReportedPendingFetchError = false;
    } on DioException catch (error) {
      if (silent) {
        debugPrint('Silent pending-order sync failed: ${error.message}');
        return;
      }
      _reportPendingFetchError(
        error.response?.data is Map
            ? (error.response!.data as Map)['message']?.toString() ??
                  error.message ??
                  'Gagal mengambil order pending.'
            : error.message ?? 'Gagal mengambil order pending.',
      );
    } catch (error) {
      if (silent) {
        debugPrint('Silent pending-order sync failed: $error');
        return;
      }
      _reportPendingFetchError('Gagal mengambil order pending: $error');
    }
  }

  bool _sameOrders(List<IncomingOrder> current, List<IncomingOrder> next) {
    if (current.length != next.length) return false;
    for (var index = 0; index < current.length; index++) {
      final oldOrder = current[index];
      final newOrder = next[index];
      if (oldOrder.orderId != newOrder.orderId ||
          oldOrder.status != newOrder.status ||
          oldOrder.barberId != newOrder.barberId ||
          oldOrder.customerName != newOrder.customerName ||
          oldOrder.address != newOrder.address ||
          oldOrder.totalPrice != newOrder.totalPrice ||
          oldOrder.createdAt != newOrder.createdAt ||
          oldOrder.items.length != newOrder.items.length) {
        return false;
      }
      for (var itemIndex = 0; itemIndex < oldOrder.items.length; itemIndex++) {
        if (oldOrder.items[itemIndex]['service_name'] !=
                newOrder.items[itemIndex]['service_name'] ||
            oldOrder.items[itemIndex]['price_at_order'] !=
                newOrder.items[itemIndex]['price_at_order']) {
          return false;
        }
      }
    }
    return true;
  }

  void _reportPendingFetchError(String message) {
    debugPrint(message);
    if (_hasReportedPendingFetchError) return;
    _hasReportedPendingFetchError = true;
    state = state.copyWith(error: message);
  }

  Future<void> acceptOrder(int orderId) async {
    state = state.copyWith(
      acceptingOrderId: orderId.toString(),
      clearError: true,
    );
    try {
      final orderData = await _repository.acceptOrder(orderId);
      state = state.copyWith(
        orders: state.orders.where((o) => o.orderId != orderId).toList(),
        acceptingOrderId: null,
        activeOrderId: orderId,
        activeOrderData: orderData,
      );
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      state = state.copyWith(
        acceptingOrderId: null,
        error: msg ?? e.message ?? 'Gagal menerima order.',
      );
    } catch (e) {
      state = state.copyWith(acceptingOrderId: null, error: e.toString());
    }
  }

  Future<bool> rejectOrder(int orderId) async {
    state = state.copyWith(clearError: true);
    try {
      await _repository.rejectOrder(orderId);
      await FcmService.cancelOrderNotification(orderId);
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      state = state.copyWith(
        error: msg ?? e.message ?? 'Gagal menolak penugasan order.',
      );
      return false;
    } catch (e) {
      state = state.copyWith(error: e.toString());
      return false;
    }

    state = state.copyWith(
      orders: state.orders.where((o) => o.orderId != orderId).toList(),
    );
    return true;
  }

  Future<void> toggleOnline() async {
    final newStatus = state.isOnline ? 'offline' : 'online';
    state = state.copyWith(isToggling: true, clearError: true);
    try {
      final response = await _repository.toggleAvailability(newStatus);
      if (response['success'] != true) {
        throw StateError('API gagal mengubah status availability.');
      }
      final data = response['data'];
      if (data is! Map || data['availability_status'] != newStatus) {
        throw StateError('Respons status availability tidak valid.');
      }
      final isOnline = newStatus == 'online';
      state = state.copyWith(
        isOnline: isOnline,
        isToggling: false,
        orders: isOnline ? null : const [],
      );
      if (isOnline) {
        await fetchPendingOrders();
      }
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      state = state.copyWith(
        isToggling: false,
        error: msg ?? e.message ?? 'Gagal mengubah status.',
      );
    } catch (e) {
      state = state.copyWith(isToggling: false, error: e.toString());
    }
  }

  void clearError() {
    state = state.copyWith(clearError: true);
  }

  void clearActiveOrder() {
    state = state.copyWith(clearActiveOrder: true);
  }
}

final barberDispatchProvider =
    NotifierProvider<BarberDispatchNotifier, BarberDispatchState>(() {
      return BarberDispatchNotifier();
    });
