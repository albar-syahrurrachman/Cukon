import 'dart:convert';

import 'package:device_info_plus/device_info_plus.dart';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/errors/password_change_required_exception.dart';
import '../../../core/network/dio_client.dart';
import '../domain/auth_repository.dart';

class AuthRepositoryImpl implements AuthRepository {
  final DioClient _client;

  AuthRepositoryImpl(this._client);

  @override
  Future<({String token, Map<String, dynamic> user, bool mustChangePassword})>
  login(String identifier, String password) async {
    final trimmedIdentifier = identifier.trim();
    final isEmail = trimmedIdentifier.contains('@');
    final requestBody = <String, dynamic>{
      if (isEmail)
        'email': trimmedIdentifier
      else
        'phone': _normalizePhone(trimmedIdentifier),
      'password': password,
      'device_name': await _getDeviceName(),
    };
    try {
      final response = await _client.dio.post(
        ApiEndpoints.login,
        data: requestBody,
      );

      dynamic data = response.data;
      if (data is String) {
        try {
          data = jsonDecode(data);
        } catch (_) {}
      }

      // Handle 200 success response
      if (data is Map && data['success'] == true) {
        final dataField = data['data'];
        if (dataField is! Map) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: objek data tidak ditemukan.',
          );
        }

        final token =
            dataField['token']?.toString() ??
            dataField['access_token']?.toString() ??
            dataField['accessToken']?.toString();
        if (token == null || token.isEmpty) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: token otentikasi tidak ditemukan.',
          );
        }

        final rawUser = dataField.containsKey('user')
            ? dataField['user']
            : dataField.containsKey('profile')
            ? dataField['profile']
            : dataField;
        if (rawUser is! Map) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: data pengguna tidak ditemukan.',
          );
        }
        final user = Map<String, dynamic>.from(rawUser)
          ..remove('token')
          ..remove('access_token');

        final mustChangePassword =
            (dataField['must_change_password'] == true) ||
            (dataField['must_change_password'] == 1) ||
            (dataField['must_change_password'] == '1') ||
            (user['must_change_password'] == true) ||
            (user['must_change_password'] == 1) ||
            (user['must_change_password'] == '1');

        await _client.saveToken(token);
        if (user['role']?.toString().toLowerCase() == 'customer') {
          await _enrichCustomerProfile(user);
        } else if (user['role']?.toString().toLowerCase() == 'barber') {
          await _enrichBarberProfile(user);
        }
        await _client.saveUserData(user);
        return (
          token: token,
          user: user,
          mustChangePassword: mustChangePassword,
        );
      }

      // Handle responses where HTTP status is 200 but success is false
      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Login gagal.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    } on DioException catch (e) {
      // Check for 403 must_change_password response
      if (e.response?.statusCode == 403) {
        dynamic responseData = e.response?.data;
        if (responseData is String) {
          try {
            responseData = jsonDecode(responseData);
          } catch (_) {}
        }
        if (responseData is Map) {
          final inner = responseData['data'];
          final isMustChange =
              (responseData['must_change_password'] == true) ||
              (responseData['must_change_password'] == 1) ||
              (inner is Map &&
                  (inner['must_change_password'] == true ||
                      inner['must_change_password'] == 1));

          if (isMustChange) {
            Map? userMap;
            if (inner is Map && inner['user'] is Map) {
              userMap = inner['user'] as Map;
            } else if (responseData['user'] is Map) {
              userMap = responseData['user'] as Map;
            }
            final userEmail = userMap?['email']?.toString();
            final userPhone = userMap?['phone']?.toString();
            final userIdentifier =
                (userEmail != null &&
                    userEmail.isNotEmpty &&
                    userEmail != 'null')
                ? userEmail
                : ((userPhone != null &&
                          userPhone.isNotEmpty &&
                          userPhone != 'null')
                      ? userPhone
                      : trimmedIdentifier);
            throw PasswordChangeRequiredException(userIdentifier);
          }
        }
      }
      _logLoginFailure(ApiEndpoints.login, requestBody, e);
      rethrow;
    }
  }

  Future<String> _getDeviceName() async {
    try {
      final info = await DeviceInfoPlugin().deviceInfo;
      String name;
      String operatingSystem;

      if (info is AndroidDeviceInfo) {
        name = [info.brand, info.model]
            .map((part) => part.trim())
            .where((part) => part.isNotEmpty)
            .join(' ')
            .toUpperCase();
        operatingSystem = 'Android ${info.version.release}';
      } else if (info is IosDeviceInfo) {
        name = info.utsname.machine;
        operatingSystem = '${info.systemName} ${info.systemVersion}';
      } else {
        final deviceName = info.data['name']?.toString().trim();
        name = deviceName?.isNotEmpty == true
            ? deviceName!
            : 'Perangkat Mobile';
        operatingSystem = info.data['systemName']?.toString() ?? 'Mobile';
      }

      if (name.isEmpty) return 'Perangkat Mobile';
      return '$name ($operatingSystem)';
    } catch (error, stackTrace) {
      debugPrint('Unable to read device name for login: $error');
      debugPrintStack(stackTrace: stackTrace);
      return 'Perangkat Mobile';
    }
  }

  Future<void> _enrichCustomerProfile(Map<String, dynamic> user) async {
    try {
      final response = await _client.dio.get(ApiEndpoints.customerProfile);
      dynamic responseData = response.data;
      if (responseData is String) {
        responseData = jsonDecode(responseData);
      }
      if (responseData is! Map ||
          responseData['success'] != true ||
          responseData['data'] is! Map) {
        return;
      }

      final profile = Map<String, dynamic>.from(responseData['data'] as Map);
      user.addAll(profile);

      final customerProfile = user['customer_profile'] is Map
          ? Map<String, dynamic>.from(user['customer_profile'] as Map)
          : <String, dynamic>{};
      for (final key in const ['loyalty_points', 'loyalty_transactions']) {
        if (profile.containsKey(key)) customerProfile[key] = profile[key];
      }
      if (customerProfile.isNotEmpty) {
        user['customer_profile'] = customerProfile;
      }
    } on DioException catch (error) {
      debugPrint('Optional CUKON profile fetch after login failed: $error');
    } on FormatException catch (error) {
      debugPrint('Optional CUKON profile response was invalid: $error');
    }
  }

  Future<void> _enrichBarberProfile(Map<String, dynamic> user) async {
    try {
      final response = await _client.dio.get(ApiEndpoints.barberProfile);
      dynamic responseData = response.data;
      if (responseData is String) {
        responseData = jsonDecode(responseData);
      }
      if (responseData is! Map ||
          responseData['success'] != true ||
          responseData['data'] is! Map) {
        return;
      }

      final profile = Map<String, dynamic>.from(responseData['data'] as Map);
      user.addAll(profile);

      final photoUrl = profile['photo_url'] ??
          responseData['photo_url'] ??
          profile['avatar'] ??
          profile['avatar_url'] ??
          profile['profile_photo_url'];
      if (photoUrl != null && photoUrl.toString().trim().isNotEmpty) {
        final cleanPhoto = photoUrl.toString().trim();
        user['photo_url'] = cleanPhoto;
        user['profile_photo_url'] = cleanPhoto;
        user['avatar'] = cleanPhoto;
        user['avatar_url'] = cleanPhoto;
      }
    } on DioException catch (error) {
      debugPrint('Optional CUKON barber profile fetch after login failed: $error');
    } on FormatException catch (error) {
      debugPrint('Optional CUKON barber profile response was invalid: $error');
    } catch (error) {
      debugPrint('Optional CUKON barber profile enrichment failed: $error');
    }
  }

  void _logLoginFailure(
    String endpoint,
    Map<String, dynamic> requestBody,
    DioException error,
  ) {
    if (!kDebugMode) return;
    final safeRequest = Map<String, dynamic>.from(requestBody);
    for (final key in const ['email', 'phone']) {
      if (safeRequest.containsKey(key)) {
        safeRequest[key] = _maskIdentifier(requestBody[key]?.toString() ?? '');
      }
    }
    safeRequest['password'] = '[REDACTED]';

    debugPrint('CUKON login failed');
    debugPrint('Endpoint: $endpoint');
    debugPrint('Request body: ${jsonEncode(safeRequest)}');
    debugPrint('HTTP status: ${error.response?.statusCode ?? 'unavailable'}');
    debugPrint(
      'Response body: ${jsonEncode(_sanitizeLogValue(error.response?.data))}',
    );
    var safeMessage = error.message ?? error.toString();
    final password = requestBody['password']?.toString() ?? '';
    final identifier =
        requestBody['email']?.toString() ??
        requestBody['phone']?.toString() ??
        '';
    if (password.isNotEmpty) {
      safeMessage = safeMessage.replaceAll(password, '[REDACTED]');
    }
    if (identifier.isNotEmpty) {
      safeMessage = safeMessage.replaceAll(
        identifier,
        _maskIdentifier(identifier),
      );
    }
    debugPrint('CUKON login error: $safeMessage');
  }

  dynamic _sanitizeLogValue(dynamic value, {String? key}) {
    final normalizedKey = key?.toLowerCase().replaceAll(RegExp(r'[_-]'), '');
    if (normalizedKey != null &&
        const {
          'password',
          'token',
          'accesstoken',
          'refreshtoken',
          'authorization',
          'email',
          'phone',
          'emailorphone',
          'identifier',
        }.contains(normalizedKey)) {
      return '[REDACTED]';
    }
    if (value is Map) {
      return value.map(
        (entryKey, entryValue) => MapEntry(
          entryKey.toString(),
          _sanitizeLogValue(entryValue, key: entryKey.toString()),
        ),
      );
    }
    if (value is List) {
      return value.map(_sanitizeLogValue).toList();
    }
    if (value is String) {
      try {
        final decoded = jsonDecode(value);
        if (decoded is Map || decoded is List) {
          return _sanitizeLogValue(decoded);
        }
      } on FormatException {
        // Keep non-JSON response text for diagnostics.
      }
      if (value.length > 1000) {
        return '${value.substring(0, 1000)}...[truncated]';
      }
    }
    return value;
  }

  String _maskIdentifier(String identifier) {
    if (identifier.contains('@')) {
      final parts = identifier.split('@');
      if (parts.length != 2) return '[REDACTED]';
      final local = parts.first;
      return '${local.isEmpty ? '' : '${local[0]}***'}@${parts.last}';
    }
    final digits = identifier.replaceAll(RegExp(r'\D'), '');
    if (digits.length <= 4) return '[REDACTED]';
    return '***${digits.substring(digits.length - 4)}';
  }

  @override
  Future<void> register(
    String name,
    String phone,
    String email,
    String password,
  ) async {
    try {
      final normalizedPhone = _normalizePhone(phone);
      final response = await _client.dio.post(
        ApiEndpoints.registerPhone,
        data: {
          'name': name.trim(),
          'phone': normalizedPhone,
          'email': email.trim(),
          'password': password,
        },
      );

      dynamic data = response.data;
      if (data is String) {
        try {
          data = jsonDecode(data);
        } catch (_) {}
      }

      if (data is Map && data['success'] == true) {
        return;
      }

      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Registrasi gagal.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    } on DioException {
      rethrow;
    }
  }

  @override
  Future<({String token, Map<String, dynamic> user})> verifyOtp(
    String phone,
    String otpCode,
  ) async {
    try {
      final response = await _client.dio.post(
        ApiEndpoints.verifyOtp,
        data: {'phone': _normalizePhone(phone), 'otp_code': otpCode.trim()},
      );

      dynamic data = response.data;
      if (data is String) {
        try {
          data = jsonDecode(data);
        } catch (_) {}
      }

      if (data is Map && data['success'] == true) {
        final dataField = data['data'];
        if (dataField is! Map) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: objek data tidak ditemukan.',
          );
        }
        final token = dataField['token']?.toString();
        if (token == null || token.isEmpty) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: token otentikasi tidak ditemukan.',
          );
        }
        final rawUser = dataField['user'];
        if (rawUser is! Map) {
          throw DioException(
            requestOptions: response.requestOptions,
            response: response,
            message:
                'Format respon server tidak valid: data pengguna tidak ditemukan.',
          );
        }
        final user = Map<String, dynamic>.from(rawUser);
        await _client.saveToken(token);
        await _client.saveUserData(user);
        return (token: token, user: user);
      }

      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Verifikasi OTP gagal.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    } on DioException {
      rethrow;
    }
  }

  @override
  Future<void> logout() async {
    try {
      await _client.dio.post(ApiEndpoints.logout);
    } catch (_) {
      // ignore network errors on logout
    } finally {
      await _client.clearToken();
    }
  }

  @override
  Future<void> logoutAll() async {
    try {
      await _client.dio.post(ApiEndpoints.logoutAll);
    } catch (_) {
      // ignore network errors on logout
    } finally {
      await _client.clearToken();
    }
  }

  @override
  Future<String?> createSsoTicket() async {
    final response = await _client.dio.post(ApiEndpoints.ssoCreateTicket);
    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {
        throw DioException(
          requestOptions: response.requestOptions,
          response: response,
          message: 'Format response tiket SSO tidak valid.',
        );
      }
    }

    if (data is! Map || data['success'] != true) {
      final message = data is Map && data['message'] != null
          ? data['message'].toString()
          : 'Gagal membuat tiket SSO.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    }

    final ticket = data['ticket']?.toString();
    return ticket == null || ticket.isEmpty ? null : ticket;
  }

  @override
  Future<void> loginViaSso(String ticket) async {
    final response = await _client.dio.post(
      ApiEndpoints.ssoExchange,
      data: {'ticket': ticket},
    );
    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {
        data = null;
      }
    }

    if (data is Map && data['success'] == true && data['data'] is Map) {
      final responseData = data['data'] as Map;
      final token = responseData['token']?.toString();
      final rawUser = responseData['user'];
      if (token != null && token.isNotEmpty && rawUser is Map) {
        final user = Map<String, dynamic>.from(rawUser);
        await _client.saveToken(token);
        if (user['role']?.toString().toLowerCase() == 'customer') {
          await _enrichCustomerProfile(user);
        } else if (user['role']?.toString().toLowerCase() == 'barber') {
          await _enrichBarberProfile(user);
        }
        await _client.saveUserData(user);
        return;
      }
    }

    final message = data is Map && data['message'] != null
        ? data['message'].toString()
        : 'Format response login SSO tidak valid.';
    throw DioException(
      requestOptions: response.requestOptions,
      response: response,
      message: message,
    );
  }

  @override
  Future<void> forgotPassword(String email) async {
    final response = await _client.dio.post(
      ApiEndpoints.forgotPassword,
      data: {'email': email.trim()},
    );

    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {}
    }

    if (data is! Map || data['success'] != true) {
      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Gagal mengirim link reset password.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    }
  }

  @override
  Future<void> requestPasswordResetOtp(String phone) async {
    final response = await _client.dio.post(
      ApiEndpoints.forgotPasswordPhone,
      data: {'phone': _normalizePhone(phone)},
    );

    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {}
    }

    if (data is! Map || data['success'] != true) {
      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Gagal mengirim kode OTP.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    }
  }

  @override
  Future<void> resetPasswordViaPhone(
    String phone,
    String otpCode,
    String newPassword,
  ) async {
    final response = await _client.dio.post(
      ApiEndpoints.resetPasswordPhone,
      data: {
        'phone': _normalizePhone(phone),
        'otp_code': otpCode.trim(),
        'password': newPassword,
        'password_confirmation': newPassword,
      },
    );

    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {}
    }

    if (data is! Map || data['success'] != true) {
      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Gagal mereset password.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    }
  }

  @override
  Future<void> resetPassword(
    String email,
    String otp,
    String password,
    String passwordConfirmation,
  ) async {
    final response = await _client.dio.post(
      ApiEndpoints.resetPassword,
      data: {
        'email': email.trim(),
        'otp': otp.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );

    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {}
    }

    if (data is! Map || data['success'] != true) {
      final message = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Gagal mereset password.';
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: message,
      );
    }
  }

  @override
  Future<({String token, Map<String, dynamic> user})> enforceChangePassword(
    String email,
    String currentPassword,
    String newPassword,
    String confirmPassword,
  ) async {
    final trimmedIdentifier = email.trim();
    final isEmail = trimmedIdentifier.contains('@');
    final response = await _client.dio.post(
      ApiEndpoints.enforceChangePassword,
      data: {
        'identifier': trimmedIdentifier,
        'email': isEmail ? trimmedIdentifier : null,
        'phone': !isEmail ? _normalizePhone(trimmedIdentifier) : null,
        'current_password': currentPassword,
        'password': newPassword,
        'password_confirmation': confirmPassword,
      },
    );

    dynamic data = response.data;
    if (data is String) {
      try {
        data = jsonDecode(data);
      } catch (_) {}
    }

    if (data is Map && data['success'] == true) {
      final dataField = data['data'];
      if (dataField is Map) {
        final token = dataField['token']?.toString();
        final rawUser = dataField['user'];
        if (token != null && token.isNotEmpty && rawUser is Map) {
          final user = Map<String, dynamic>.from(rawUser);
          await _client.saveToken(token);
          await _client.saveUserData(user);
          return (token: token, user: user);
        }
      }
      throw DioException(
        requestOptions: response.requestOptions,
        response: response,
        message: 'Format respon server tidak valid: data tidak lengkap.',
      );
    }

    final message = (data is Map && data['message'] != null)
        ? data['message'].toString()
        : 'Gagal mengganti password.';
    throw DioException(
      requestOptions: response.requestOptions,
      response: response,
      message: message,
    );
  }

  String _normalizePhone(String phone) {
    var cleaned = phone.trim().replaceAll(RegExp(r'[\s\-\+\(\)]'), '');
    if (cleaned.startsWith('08')) {
      cleaned = '62${cleaned.substring(1)}';
    } else if (cleaned.startsWith('8')) {
      cleaned = '62$cleaned';
    }
    return cleaned;
  }
}
