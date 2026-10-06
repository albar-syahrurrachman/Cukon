import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';

class BarberRepository {
  final DioClient _client;

  BarberRepository(this._client);

  Future<Map<String, dynamic>> acceptOrder(int orderId) async {
    final response = await _client.dio.post(
      '${ApiEndpoints.barberAccept}/$orderId/accept',
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.barberAccept),
      message: data['message'] ?? 'Gagal menerima order.',
    );
  }

  Future<Map<String, dynamic>> toggleAvailability(String status) async {
    final response = await _client.dio.post(
      ApiEndpoints.barberAvailability,
      data: {'status': status},
    );

    final data = response.data;
    if (data['success'] != true) {
      throw DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.barberAvailability),
        message: data['message'] ?? 'Gagal mengubah status.',
      );
    }

    return data['data'] ?? {};
  }

  Future<Map<String, dynamic>> updateOrderStatus(
    int orderId,
    String status, {
    bool sopAgreed = false,
  }) async {
    final body = <String, dynamic>{'status': status};
    if (sopAgreed) body['sop_agreed'] = true;

    final response = await _client.dio.patch(
      '${ApiEndpoints.barberUpdateStatus}/$orderId/status',
      data: body,
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(
        path: '${ApiEndpoints.barberUpdateStatus}/$orderId/status',
      ),
      message: data['message'] ?? 'Gagal mengupdate status.',
    );
  }

  Future<void> updateLocation(int orderId, double lat, double lng) async {
    try {
      await _client.dio.post(
        ApiEndpoints.barberOrderLocation(orderId),
        data: {'lat': lat, 'lng': lng},
      );
    } catch (e) {
      // Silently fail for location updates
    }
  }

  Future<Map<String, dynamic>> cancelOrder(int orderId, String reason) async {
    final response = await _client.dio.post(
      '${ApiEndpoints.cancelBarberOrder}/$orderId/cancel',
      data: {'reason': reason},
    );

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(
        path: '${ApiEndpoints.cancelBarberOrder}/$orderId/cancel',
      ),
      message: data['message'] ?? 'Gagal membatalkan pesanan.',
    );
  }

  Future<List<dynamic>> getOrderHistory() async {
    final response = await _client.dio.get(ApiEndpoints.barberUpdateStatus);
    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as List<dynamic>;
    }
    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.barberUpdateStatus),
      message: data['message'] ?? 'Gagal mengambil riwayat pesanan.',
    );
  }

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
