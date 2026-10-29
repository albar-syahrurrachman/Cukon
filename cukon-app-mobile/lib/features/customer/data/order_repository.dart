import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';

class OrderRepository {
  final DioClient _client;

  OrderRepository(this._client);

  /// Get price estimate including travel fee before creating an order.
  Future<Map<String, dynamic>> estimate({
    required List<int> serviceIds,
    List<int>? productIds,
    Map<int, int>? productQuantities,
    required double lat,
    required double lng,
    int pointsRedeemed = 0,
  }) async {
    final body = <String, dynamic>{
      'service_ids': serviceIds,
      'lat': lat,
      'lng': lng,
    };

    if (pointsRedeemed > 0) {
      body['points_redeemed'] = pointsRedeemed;
    }

    if (productIds != null && productIds.isNotEmpty) {
      body['product_ids'] = productIds;
      body['product_quantities'] = productQuantities?.map(
        (key, value) => MapEntry(key.toString(), value),
      );
    }

    final response = await _client.dio.post(
      ApiEndpoints.estimateOrder,
      data: body,
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.estimateOrder),
      message: data['message'] ?? 'Gagal menghitung estimasi harga.',
    );
  }

  Future<Map<String, dynamic>> createOrder({
    required List<int> serviceIds,
    List<int>? productIds,
    Map<int, int>? productQuantities,
    required double lat,
    required double lng,
    required String addressDetail,
    String paymentMethod = 'cash',
    int pointsRedeemed = 0,
  }) async {
    final body = <String, dynamic>{
      'service_ids': serviceIds,
      'lat': lat,
      'lng': lng,
      'address_detail': addressDetail,
      'payment_method': paymentMethod,
    };

    if (pointsRedeemed > 0) {
      body['points_redeemed'] = pointsRedeemed;
    }

    if (productIds != null && productIds.isNotEmpty) {
      body['product_ids'] = productIds;
      body['product_quantities'] = productQuantities?.map(
        (key, value) => MapEntry(key.toString(), value),
      );
    }

    final response = await _client.dio.post(
      ApiEndpoints.createOrder,
      data: body,
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.createOrder),
      message: data['message'] ?? 'Gagal membuat pesanan.',
    );
  }

  Future<Map<String, dynamic>> getOrder(int orderId) async {
    final path = '${ApiEndpoints.createOrder}/$orderId';
    final response = await _client.dio.get(path);
    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: path),
      message: data['message'] ?? 'Gagal mengambil detail pesanan.',
    );
  }

  Future<Map<String, dynamic>> cancelOrder(int orderId, String reason) async {
    final response = await _client.dio.post(
      '${ApiEndpoints.cancelCustomerOrder}/$orderId/cancel',
      data: {'reason': reason},
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(
        path: '${ApiEndpoints.cancelCustomerOrder}/$orderId/cancel',
      ),
      message: data['message'] ?? 'Gagal membatalkan pesanan.',
    );
  }

  Future<List<dynamic>> getOrderHistory() async {
    final response = await _client.dio.get(ApiEndpoints.createOrder);
    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as List<dynamic>;
    }
    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.createOrder),
      message: data['message'] ?? 'Gagal mengambil riwayat pesanan.',
    );
  }

  /// Submit review for a completed order.
  Future<Map<String, dynamic>> submitReview(
    int orderId, {
    required int rating,
    required String comment,
  }) async {
    final response = await _client.dio.post(
      ApiEndpoints.createReview(orderId),
      data: {'rating': rating, 'comment': comment},
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.createReview(orderId)),
      message: data['message'] ?? 'Gagal mengirim ulasan.',
    );
  }

  /// Get list of reviews for a specific barber.
  Future<List<dynamic>> getBarberReviews(int barberId) async {
    final response = await _client.dio.get(
      ApiEndpoints.barberReviews(barberId),
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as List<dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(
        path: ApiEndpoints.barberReviews(barberId),
      ),
      message: data['message'] ?? 'Gagal mengambil ulasan barber.',
    );
  }
}
