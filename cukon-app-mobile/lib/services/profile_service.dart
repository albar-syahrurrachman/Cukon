import 'dart:convert';

import 'package:dio/dio.dart';

import '../core/constants/api_endpoints.dart';
import '../core/network/dio_client.dart';

class ProfileService {
  final DioClient _client;

  ProfileService(this._client);

  Future<Map<String, dynamic>> getProfile() {
    return _send(getProfileResponse);
  }

  Future<Response<dynamic>> getProfileResponse() {
    return _client.dio.get(
      ApiEndpoints.hubCustomerProfile,
      options: Options(extra: {'invalidateSessionOn401': true}),
    );
  }

  Future<Map<String, dynamic>> getCukonProfile() {
    return _send(() => _client.dio.get(ApiEndpoints.customerProfile));
  }

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String? dateOfBirth,
    required String? gender,
    required String? maritalStatus,
  }) {
    return _send(
      () => _client.dio.put(
        ApiEndpoints.customerHubAuthProfileUpdate,
        data: {
          'name': name,
          'date_of_birth': dateOfBirth,
          'gender': gender,
          'marital_status': maritalStatus,
        },
      ),
      successOnHttpOk: true,
    );
  }

  Future<Map<String, dynamic>> updateProfilePhoto({required String photoPath}) {
    return _send(() async {
      final filename = photoPath.split(RegExp(r'[/\\]')).last;
      final formData = FormData.fromMap({
        '_method': 'PUT',
        'photo': await MultipartFile.fromFile(photoPath, filename: filename),
      });

      return _client.dio.post(
        ApiEndpoints.customerProfile,
        data: formData,
        options: Options(contentType: Headers.multipartFormDataContentType),
      );
    });
  }

  Future<Map<String, dynamic>> requestEmailChange({
    required String email,
    required String password,
  }) {
    return _send(
      () => _client.dio.post(
        ApiEndpoints.customerProfileEmailRequest,
        data: {'email': email, 'password': password},
      ),
    );
  }

  Future<Map<String, dynamic>> confirmEmailChange({
    required String email,
    required String otp,
  }) {
    return _send(
      () => _client.dio.post(
        ApiEndpoints.customerProfileEmailConfirm,
        data: {'email': email, 'otp': otp},
      ),
    );
  }

  Future<Map<String, dynamic>> requestPhoneChange({
    required String email,
    required String currentPassword,
    required String newPhone,
  }) {
    return _send(
      () => _client.dio.post(
        ApiEndpoints.customerProfilePhoneRequest,
        data: {
          'email': email,
          'current_password': currentPassword,
          'new_phone': newPhone,
        },
      ),
    );
  }

  Future<Map<String, dynamic>> confirmPhoneChange({
    required String email,
    required String newPhone,
    required String otp,
  }) {
    return _send(
      () => _client.dio.post(
        ApiEndpoints.customerProfilePhoneConfirm,
        data: {'email': email, 'new_phone': newPhone, 'otp': otp},
      ),
    );
  }

  Future<Map<String, dynamic>> _send(
    Future<Response<dynamic>> Function() request, {
    bool successOnHttpOk = false,
  }) async {
    try {
      final response = await request();
      final result = _asMap(response.data);
      if (successOnHttpOk && !result.containsKey('success')) {
        result['success'] = true;
      }
      return result;
    } on DioException catch (error) {
      final response = error.response?.data;
      if (response != null) return _asMap(response);

      return {
        'success': false,
        'message': error.message ?? 'Permintaan profil gagal.',
      };
    }
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is String) {
      try {
        value = jsonDecode(value);
      } catch (_) {
        return {'success': false, 'message': value};
      }
    }

    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);

    return {'success': false, 'message': 'Format response server tidak valid.'};
  }
}
