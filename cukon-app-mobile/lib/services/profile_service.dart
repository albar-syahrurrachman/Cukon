import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

import '../core/constants/api_endpoints.dart';
import '../core/network/dio_client.dart';

class ProfileService {
  final DioClient _client;

  ProfileService(this._client);

  Future<Map<String, dynamic>> getProfile({String? role}) {
    return _send(() => getProfileResponse(role: role));
  }

  Future<Response<dynamic>> getProfileResponse({String? role}) async {
    final effectiveRole =
        role ?? (await _client.getUserData())?['role']?.toString();
    final endpoint = effectiveRole == 'barber'
        ? ApiEndpoints.barberProfile
        : ApiEndpoints.customerProfile;
    return _client.dio.get(
      endpoint,
      options: Options(extra: {'invalidateSessionOn401': true}),
    );
  }

  Future<Map<String, dynamic>> getCukonProfile({String? role}) {
    return _send(() async {
      final effectiveRole =
          role ?? (await _client.getUserData())?['role']?.toString();
      final endpoint = effectiveRole == 'barber'
          ? ApiEndpoints.barberProfile
          : ApiEndpoints.customerProfile;
      return _client.dio.get(endpoint);
    });
  }

  Future<Map<String, dynamic>> getConnectedDevices() {
    return _send(() => _client.dio.get(ApiEndpoints.customerDevices));
  }

  Future<Map<String, dynamic>> revokeDevice(int deviceId) {
    return _send(
      () => _client.dio.delete(ApiEndpoints.customerDevice(deviceId)),
      successOnHttpOk: true,
    );
  }

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String? dateOfBirth,
    required String? gender,
    required String? maritalStatus,
  }) {
    return _send(
      () => _client.dio.put(
        ApiEndpoints.customerProfile,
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

  Future<Map<String, dynamic>> deleteAccount(String password) {
    return _send(
      () => _client.dio.post(
        '${ApiEndpoints.customerProfile}/delete-account',
        data: {'password': password},
      ),
      successOnHttpOk: true,
    );
  }

  Future<Map<String, dynamic>> updateProfilePhoto({required String photoPath}) {
    return _send(() async {
      final filename = photoPath.split(RegExp(r'[/\\]')).last;
      final formData = FormData.fromMap({
        'photo': await MultipartFile.fromFile(photoPath, filename: filename),
        '_method': 'PUT',
      });

      return _client.dio.post(
        ApiEndpoints.customerProfile,
        data: formData,
        options: Options(contentType: Headers.multipartFormDataContentType),
      );
    });
  }

  Future<Map<String, dynamic>> changePassword({
    String? email,
    required String oldPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) {
    final payload = <String, dynamic>{
      'old_password': oldPassword,
      'new_password': newPassword,
      'new_password_confirmation': newPasswordConfirmation,
    };
    if (email != null && email.trim().isNotEmpty) {
      payload['email'] = email.trim();
    }

    return _send(() async {
      final requestUrl = Uri.parse(_client.dio.options.baseUrl)
          .replace(
            path: ApiEndpoints.customerChangePassword,
            query: null,
            fragment: null,
          )
          .toString();
      debugPrint('Password change request: POST $requestUrl');
      try {
        final response = await _client.dio.post(
          requestUrl,
          data: payload,
          options: Options(extra: {'invalidateSessionOn401': true}),
        );
        debugPrint(
          'Password change response: ${response.requestOptions.uri} '
          '[${response.statusCode}]',
        );
        return response;
      } on DioException catch (error) {
        debugPrint(
          'Password change response: ${error.requestOptions.uri} '
          '[${error.response?.statusCode ?? 'no response'}]',
        );
        rethrow;
      }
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
