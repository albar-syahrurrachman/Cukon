import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';

class CatalogRepository {
  final DioClient _client;

  CatalogRepository(this._client);

  Future<
    ({List<Map<String, dynamic>> services, List<Map<String, dynamic>> products})
  >
  fetchCatalog() async {
    final response = await _client.dio.get(ApiEndpoints.catalog);

    final data = response.data;
    if (data['success'] == true) {
      final catalog = data['data'] as Map<String, dynamic>;
      final services = (catalog['services'] as List)
          .cast<Map<String, dynamic>>();
      final products = (catalog['products'] as List)
          .cast<Map<String, dynamic>>();
      return (services: services, products: products);
    }

    throw DioException(
      requestOptions: RequestOptions(path: ApiEndpoints.catalog),
      message: data['message'] ?? 'Gagal memuat katalog.',
    );
  }
}
