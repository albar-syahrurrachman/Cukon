import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';

class WalletRepository {
  final DioClient _client;

  WalletRepository(this._client);

  Future<Map<String, dynamic>> getWallet() async {
    final response = await _client.dio.get(ApiEndpoints.barberWallet);

    final data = response.data;
    if (data['success'] == true) {
      return data['data'] as Map<String, dynamic>;
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.barberWallet),
      message: data['message'] ?? 'Gagal memuat data dompet.',
    );
  }
}
