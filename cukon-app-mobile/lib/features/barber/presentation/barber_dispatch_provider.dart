import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/presentation/auth_provider.dart';
import '../data/barber_repository.dart';
import '../domain/barber_state.dart';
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

  @override
  BarberDispatchState build() {
    return const BarberDispatchState();
  }

  void connectWebSocket() async {
    // WebSocket auto-connects when set up - listen for orders
  }

  Future<void> listenForOrders(int barberId) async {
    await _wsService.listenBarber(barberId, (data) {
      final order = IncomingOrder.fromWebSocket(data as Map<String, dynamic>);
      state = state.copyWith(orders: [order, ...state.orders]);
    });
  }

  void stopListening(int barberId) {
    _wsService.leaveBarber(barberId);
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

  void removeOrder(int orderId) {
    state = state.copyWith(
      orders: state.orders.where((o) => o.orderId != orderId).toList(),
    );
  }

  Future<void> toggleOnline() async {
    final newStatus = state.isOnline ? 'offline' : 'online';
    state = state.copyWith(isToggling: true, clearError: true);
    try {
      await _repository.toggleAvailability(newStatus);
      state = state.copyWith(isOnline: !state.isOnline, isToggling: false);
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
