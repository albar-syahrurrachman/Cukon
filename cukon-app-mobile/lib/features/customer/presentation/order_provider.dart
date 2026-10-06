import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/presentation/auth_provider.dart';
import '../data/order_repository.dart';
import '../domain/order_state.dart';

final orderRepositoryProvider = Provider<OrderRepository>((ref) {
  return OrderRepository(ref.watch(dioClientProvider));
});

class OrderNotifier extends Notifier<OrderState> {
  OrderRepository get _repository => ref.read(orderRepositoryProvider);

  @override
  OrderState build() {
    return OrderInitial();
  }

  /// Get price estimate including travel fee.
  Future<Map<String, dynamic>> getEstimate({
    required List<int> serviceIds,
    List<int>? productIds,
    Map<int, int>? productQuantities,
    required double lat,
    required double lng,
    int pointsRedeemed = 0,
  }) async {
    try {
      return await _repository.estimate(
        serviceIds: serviceIds,
        productIds: productIds,
        productQuantities: productQuantities,
        lat: lat,
        lng: lng,
        pointsRedeemed: pointsRedeemed,
      );
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      throw Exception(msg ?? e.message ?? 'Gagal menghitung estimasi.');
    }
  }

  Future<void> createOrder({
    required List<int> serviceIds,
    List<int>? productIds,
    Map<int, int>? productQuantities,
    required double lat,
    required double lng,
    required String addressDetail,
    String paymentMethod = 'cash',
    int pointsRedeemed = 0,
  }) async {
    state = OrderCreating();
    try {
      final order = await _repository.createOrder(
        serviceIds: serviceIds,
        productIds: productIds,
        productQuantities: productQuantities,
        lat: lat,
        lng: lng,
        addressDetail: addressDetail,
        paymentMethod: paymentMethod,
        pointsRedeemed: pointsRedeemed,
      );
      state = OrderCreated(order);
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      if (e.response?.statusCode == 409) {
        state = OrderError(
          '409_CONFLICT: ${msg ?? 'Akun dibatasi akibat tunggakan pembatalan sebelumnya.'}',
        );
      } else {
        state = OrderError(msg ?? e.message ?? 'Gagal membuat pesanan.');
      }
    } catch (e) {
      state = OrderError(e.toString());
    }
  }

  void reset() {
    state = OrderInitial();
  }
}

final orderProvider = NotifierProvider<OrderNotifier, OrderState>(() {
  return OrderNotifier();
});
