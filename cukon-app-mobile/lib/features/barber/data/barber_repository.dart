import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';
import '../domain/barber_state.dart';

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

  Future<void> rejectOrder(int orderId) async {
    await _client.dio.post('${ApiEndpoints.barberAccept}/$orderId/reject');
  }

  Future<List<IncomingOrder>> getPendingOrders() async {
    final response = await _client.dio.get(
      '${ApiEndpoints.barberAccept}/pending',
    );
    final responseData = response.data;
    if (responseData is! Map) {
      throw DioException(
        requestOptions: response.requestOptions,
        message: 'Respons daftar order pending tidak valid.',
      );
    }

    final data = Map<String, dynamic>.from(responseData);
    if (data['success'] != true) {
      throw DioException(
        requestOptions: response.requestOptions,
        message:
            data['message']?.toString() ?? 'Gagal mengambil order pending.',
      );
    }

    final pendingData = data['data'];
    if (pendingData == null) return [];
    if (pendingData is! List) {
      throw DioException(
        requestOptions: response.requestOptions,
        message: 'Format daftar order pending tidak valid.',
      );
    }

    return pendingData.map((item) {
      if (item is! Map) {
        throw FormatException('Item order pending tidak valid.');
      }
      return IncomingOrder.fromJson(Map<String, dynamic>.from(item));
    }).toList();
  }

  Future<Map<String, dynamic>> toggleAvailability(String status) async {
    final response = await _client.dio.post(
      ApiEndpoints.barberAvailability,
      data: {'status': status},
    );

    final responseData = response.data;
    if (responseData is! Map || responseData['success'] != true) {
      throw DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.barberAvailability),
        message: responseData is Map
            ? responseData['message']?.toString() ?? 'Gagal mengubah status.'
            : 'Respons perubahan status tidak valid.',
      );
    }

    return Map<String, dynamic>.from(responseData);
  }

  Future<String> getCurrentAvailability() async {
    final response = await _client.dio.get(ApiEndpoints.barberProfile);
    final responseData = response.data;
    if (responseData is! Map || responseData['success'] != true) {
      throw DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.barberProfile),
        message: responseData is Map
            ? responseData['message']?.toString() ??
                  'Gagal mengambil status availability.'
            : 'Respons profil barber tidak valid.',
      );
    }

    final data = responseData['data'];
    final profile = data is Map ? data['barber_profile'] : null;
    final status = profile is Map
        ? profile['availability_status']?.toString()
        : null;
    if (status != 'online' && status != 'offline') {
      throw FormatException('Status availability pada profil tidak valid.');
    }

    return status!;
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

  Future<Map<String, dynamic>> updateProfilePhoto({
    required String photoPath,
  }) async {
    final filename = photoPath.split(RegExp(r'[/\\]')).last;
    final formData = FormData.fromMap({
      'photo': await MultipartFile.fromFile(photoPath, filename: filename),
    });

    final response = await _client.dio.post(
      ApiEndpoints.barberProfilePhoto,
      data: formData,
      options: Options(contentType: Headers.multipartFormDataContentType),
    );

    final responseData = response.data;
    if (responseData is! Map || responseData['success'] != true) {
      throw DioException(
        requestOptions: response.requestOptions,
        message: responseData is Map
            ? responseData['message']?.toString() ??
                'Gagal mengunggah foto profil.'
            : 'Respons server tidak valid.',
      );
    }

    return Map<String, dynamic>.from(responseData);
  }
}
