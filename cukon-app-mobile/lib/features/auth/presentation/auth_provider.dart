import 'dart:async';
import 'dart:convert';
import 'dart:io' show Platform;

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/errors/password_change_required_exception.dart';
import '../../../core/network/dio_client.dart';
import '../data/auth_repository_impl.dart';
import '../domain/auth_repository.dart';
import '../domain/auth_state.dart';
import '../../../services/profile_service.dart';
import '../../../services/fcm_service.dart';

final dioClientProvider = Provider<DioClient>(
  (ref) => DioClient(
    onUnauthorized: () => ref.read(authProvider.notifier).handleUnauthorized(),
  ),
);

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepositoryImpl(ref.watch(dioClientProvider));
});

class AuthNotifier extends Notifier<AuthState> {
  AuthRepository get _repository => ref.read(authRepositoryProvider);
  DioClient get _dioClient => ref.read(dioClientProvider);

  bool _isAuthenticating = false;

  @override
  AuthState build() {
    Future.microtask(() => checkAuthStatus());
    return const AuthLoading(
      isInitializing: true,
    ); // Tampilkan SplashScreen sambil cek token
  }

  Future<void> checkAuthStatus() async {
    // Prevent initial microtask from clobbering explicit auth flow (login/register/verifyOtp/etc.)
    if (state is AuthSuccess ||
        state is AuthRequiresPasswordChange ||
        state is AuthRegistrationSuccess ||
        state is AuthOtpRequired ||
        _isAuthenticating) {
      return;
    }

    try {
      final delayFuture = Future<void>.delayed(
        Platform.environment.containsKey('FLUTTER_TEST')
            ? Duration.zero
            : const Duration(milliseconds: 1800),
      );
      final results = await Future.wait<Object?>([
        _dioClient.getToken(),
        _dioClient.getUserData(),
        delayFuture,
      ]).timeout(const Duration(seconds: 5));
      final token = results[0] as String?;
      final user = results[1] as Map<String, dynamic>?;

      // Re-check: login may have completed while we awaited storage reads
      final currentState = state;
      if (_isAuthenticating ||
          currentState is! AuthLoading ||
          !currentState.isInitializing) {
        return;
      }

      if (token != null && user != null) {
        state = AuthSuccess(token: token, user: user);
        unawaited(refreshProfile());
        unawaited(FcmService.instance.initialize());
      } else {
        // Tidak ada sesi aktif — pergi ke login
        state = const AuthInitial();
      }
    } on TimeoutException catch (error, stackTrace) {
      debugPrint('Auth initialization timed out: $error');
      debugPrintStack(stackTrace: stackTrace);
      final currentState = state;
      if (!_isAuthenticating &&
          currentState is AuthLoading &&
          currentState.isInitializing) {
        state = const AuthInitial();
      }
    } catch (error, stackTrace) {
      debugPrint('Auth initialization failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      final currentState = state;
      if (!_isAuthenticating &&
          currentState is AuthLoading &&
          currentState.isInitializing) {
        state = const AuthInitial();
      }
    }
  }

  Future<bool> refreshProfile() async {
    final masterRefreshed = await fetchProfile();
    final currentState = state;
    if (currentState is! AuthSuccess) return false;

    final role = currentState.user['role']?.toString().toLowerCase();
    if (role == 'barber') {
      return masterRefreshed;
    }

    try {
      final profileService = ProfileService(_dioClient);
      final updatedUser = Map<String, dynamic>.from(currentState.user);

      final cukonResponse = await profileService.getCukonProfile(role: role);
      if (state is! AuthSuccess) return false;
      final cukonData = cukonResponse['data'];
      if (cukonResponse['success'] == true && cukonData is Map) {
        final customerProfile = updatedUser['customer_profile'] is Map
            ? Map<String, dynamic>.from(updatedUser['customer_profile'] as Map)
            : <String, dynamic>{};
        if (cukonData['loyalty_points'] != null) {
          customerProfile['loyalty_points'] = cukonData['loyalty_points'];
        }
        if (customerProfile.isNotEmpty) {
          updatedUser['customer_profile'] = customerProfile;
        }
      }

      await _dioClient.saveUserData(updatedUser);
      final latestState = state;
      if (latestState is! AuthSuccess) return false;
      state = AuthSuccess(token: latestState.token, user: updatedUser);
      return masterRefreshed || cukonResponse['success'] == true;
    } catch (error, stackTrace) {
      debugPrint('Optional profile refresh failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      return masterRefreshed;
    }
  }

  Future<bool> fetchProfile() async {
    final currentState = state;
    if (currentState is! AuthSuccess) return false;

    try {
      final role = currentState.user['role']?.toString().toLowerCase();
      final response = await ProfileService(_dioClient).getProfile(role: role);
      final latestState = state;
      if (latestState is! AuthSuccess ||
          latestState.token != currentState.token ||
          response['success'] != true) {
        return false;
      }

      final data = response['data'];
      if (data is! Map) return false;

      final profile = _flattenProfileData(Map<String, dynamic>.from(data));
      final canonicalFields = _canonicalMasterFields(profile);

      // Preserve existing photo_url if the incoming profile photo is null, empty or missing
      final existingPhoto = currentState.user['photo_url']?.toString() ??
          currentState.user['profile_photo_url']?.toString() ??
          currentState.user['avatar_url']?.toString() ??
          currentState.user['avatar']?.toString();
      final incomingPhoto = canonicalFields['photo_url']?.toString() ?? profile['photo_url']?.toString();
      if ((incomingPhoto == null || incomingPhoto.trim().isEmpty || incomingPhoto == 'null') &&
          (existingPhoto != null && existingPhoto.trim().isNotEmpty && existingPhoto != 'null')) {
        canonicalFields['photo_url'] = existingPhoto;
        canonicalFields['profile_photo_url'] = existingPhoto;
        canonicalFields['avatar'] = existingPhoto;
        canonicalFields['avatar_url'] = existingPhoto;
        profile['photo_url'] = existingPhoto;
      }

      final updatedUser = Map<String, dynamic>.from(currentState.user)
        ..addAll(profile)
        ..addAll(canonicalFields);

      await _dioClient.saveUserData(updatedUser);
      final stateAfterSave = state;
      if (stateAfterSave is! AuthSuccess ||
          stateAfterSave.token != currentState.token) {
        return false;
      }
      state = AuthSuccess(token: latestState.token, user: updatedUser);
      return true;
    } on DioException catch (e) {
      if (e.response?.statusCode == 401 || e.response?.statusCode == 404) {
        await handleUnauthorized(
          'Akun Anda telah dihapus atau sesi telah berakhir.',
        );
      }
      return false;
    } catch (error, stackTrace) {
      debugPrint('CUKON profile fetch failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      return false;
    }
  }

  Map<String, dynamic> _flattenProfileData(Map<String, dynamic> profile) {
    final flattened = <String, dynamic>{};
    const nestedKeys = [
      'data',
      'user_data',
      'customer_profile',
      'customerProfile',
      'profile',
      'customer',
      'user',
    ];
    for (final key in nestedKeys) {
      final nested = profile[key];
      if (nested is Map) {
        flattened.addAll(
          _flattenProfileData(Map<String, dynamic>.from(nested)),
        );
      }
    }
    for (final entry in profile.entries) {
      if (!nestedKeys.contains(entry.key)) flattened[entry.key] = entry.value;
    }
    return flattened;
  }

  Map<String, dynamic> _canonicalMasterFields(Map<String, dynamic> profile) {
    final fields = <String, dynamic>{};
    _addCanonicalField(fields, profile, 'date_of_birth', const [
      'date_of_birth',
      'dateOfBirth',
      'birth_date',
      'dob',
      'tanggal_lahir',
    ], _normalizeBirthDate);
    _addCanonicalField(fields, profile, 'gender', const [
      'gender',
      'jenis_kelamin',
    ], _normalizeGender);
    _addCanonicalField(fields, profile, 'marital_status', const [
      'marital_status',
      'maritalStatus',
      'status_pernikahan',
    ], _normalizeMaritalStatus);
    final photoKeys = const [
      'profile_photo_url',
      'avatar',
      'avatar_url',
      'photo_url',
    ];
    for (final key in photoKeys) {
      if (!profile.containsKey(key)) continue;
      final normalized = _normalizePhotoUrl(profile[key]);
      if (normalized != null && normalized.isNotEmpty) {
        fields['photo_url'] = normalized;
        fields['profile_photo_url'] = normalized;
        fields['avatar'] = normalized;
        fields['avatar_url'] = normalized;
        break;
      }
    }
    fields.removeWhere((key, value) => value == null);
    return fields;
  }

  void _addCanonicalField(
    Map<String, dynamic> output,
    Map<String, dynamic> profile,
    String canonicalKey,
    List<String> aliases,
    dynamic Function(dynamic) normalize,
  ) {
    for (final alias in aliases) {
      if (profile.containsKey(alias)) {
        output[canonicalKey] = normalize(profile[alias]);
        return;
      }
    }
  }

  String? _normalizeBirthDate(dynamic value) {
    if (value is DateTime) {
      return '${value.year.toString().padLeft(4, '0')}-'
          '${value.month.toString().padLeft(2, '0')}-'
          '${value.day.toString().padLeft(2, '0')}';
    }
    final text = value?.toString().trim();
    if (text == null || text.isEmpty || text == 'null') return null;
    final date = DateTime.tryParse(text);
    if (date != null) {
      return '${date.year.toString().padLeft(4, '0')}-'
          '${date.month.toString().padLeft(2, '0')}-'
          '${date.day.toString().padLeft(2, '0')}';
    }
    return text;
  }

  String? _normalizeGender(dynamic value) {
    final normalized = _normalizeProfileOption(value);
    return switch (normalized) {
      'female' || 'perempuan' || 'wanita' => 'female',
      'male' || 'lakilaki' || 'laki' || 'pria' => 'male',
      _ => value?.toString(),
    };
  }

  String? _normalizeMaritalStatus(dynamic value) {
    final normalized = _normalizeProfileOption(value);
    return switch (normalized) {
      'single' || 'belummenikah' => 'single',
      'married' || 'menikah' || 'kawin' => 'married',
      'divorced' || 'cerai' || 'bercerai' => 'divorced',
      'widowed' || 'ceraimati' || 'janda' || 'duda' => 'widowed',
      _ => value?.toString(),
    };
  }

  String? _normalizePhotoUrl(dynamic value) {
    final photoUrl = value?.toString().trim();
    if (photoUrl == null || photoUrl.isEmpty || photoUrl == 'null') {
      return null;
    }
    return photoUrl;
  }

  String _normalizeProfileOption(dynamic value) =>
      value?.toString().trim().toLowerCase().replaceAll(
        RegExp(r'[\s_-]+'),
        '',
      ) ??
      '';

  Future<void> updateUser(Map<String, dynamic> user) async {
    final currentState = state;
    if (currentState is! AuthSuccess) return;

    state = AuthSuccess(token: currentState.token, user: user);
    await _dioClient.saveUserData(user);
  }

  Future<bool> refreshSessionAfterEmailChange({
    required String email,
    required String password,
    required Map<String, dynamic> user,
    String? token,
  }) async {
    try {
      if (token != null && token.isNotEmpty) {
        await _dioClient.saveToken(token);
        await _dioClient.saveUserData(user);
        state = AuthSuccess(token: token, user: user);
      unawaited(FcmService.instance.initialize());
        return true;
      }

      final result = await _repository.login(email, password);
      final updatedUser = {...result.user, ...user, 'email': email};
      await _dioClient.saveUserData(updatedUser);
      state = AuthSuccess(token: result.token, user: updatedUser);
      unawaited(FcmService.instance.syncCurrentToken());
      return true;
    } catch (error, stackTrace) {
      debugPrint('Session refresh after email change failed: $error');
      debugPrintStack(stackTrace: stackTrace);

      final currentState = state;
      if (currentState is AuthSuccess) {
        final updatedUser = {...currentState.user, ...user, 'email': email};
        state = AuthSuccess(token: currentState.token, user: updatedUser);
        await _dioClient.saveUserData(updatedUser);
      }
      return false;
    }
  }

  Future<void> handleUnauthorized([String? message]) async {
    await _dioClient.clearToken();
    await _dioClient.clearUserData();
    state = AuthError(
      message ?? 'Akun Anda telah dihapus atau sesi telah berakhir.',
    );
  }

  Future<void> login(String identifier, String password) async {
    _isAuthenticating = true;
    state = const AuthLoading();
    try {
      final result = await _repository.login(identifier, password);
      if (result.mustChangePassword) {
        state = AuthRequiresPasswordChange(identifier);
      } else {
        state = AuthSuccess(token: result.token, user: result.user);
        unawaited(FcmService.instance.initialize());
      }
    } on PasswordChangeRequiredException catch (e) {
      state = AuthRequiresPasswordChange(e.email); // backward compat
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    } finally {
      _isAuthenticating = false;
    }
  }

  Future<void> register(
    String name,
    String phone,
    String email,
    String password,
  ) async {
    _isAuthenticating = true;
    state = const AuthLoading();
    try {
      await _repository.register(name, phone, email, password);
      final identifier = phone.trim().isNotEmpty ? phone.trim() : email.trim();
      state = AuthRegistrationSuccess(identifier);
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    } finally {
      _isAuthenticating = false;
    }
  }

  Future<void> verifyOtp(String phone, String otpCode) async {
    _isAuthenticating = true;
    state = const AuthLoading();
    try {
      final result = await _repository.verifyOtp(phone, otpCode);
      state = AuthSuccess(token: result.token, user: result.user);
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    } finally {
      _isAuthenticating = false;
    }
  }

  Future<void> forgotPassword(String email) async {
    state = const AuthLoading();
    try {
      await _repository.forgotPassword(email);
      state = const PasswordResetSent();
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    }
  }

  Future<void> requestPasswordResetOtp(String phone) async {
    state = const AuthLoading();
    try {
      await _repository.requestPasswordResetOtp(phone);
      state = PasswordResetOtpSent(phone);
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    }
  }

  Future<void> resetPasswordViaPhone(
    String phone,
    String otpCode,
    String newPassword,
  ) async {
    state = const AuthLoading();
    try {
      await _repository.resetPasswordViaPhone(phone, otpCode, newPassword);
      state = const PasswordResetSuccess();
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    }
  }

  Future<void> resetPassword(
    String email,
    String otp,
    String password,
    String passwordConfirmation,
  ) async {
    state = const AuthLoading();
    try {
      await _repository.resetPassword(
        email,
        otp,
        password,
        passwordConfirmation,
      );
      state = const AuthIdle();
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    }
  }

  Future<void> enforceChangePassword(
    String email,
    String currentPassword,
    String newPassword,
    String confirmPassword,
  ) async {
    _isAuthenticating = true;
    state = const AuthLoading();
    try {
      final result = await _repository.enforceChangePassword(
        email,
        currentPassword,
        newPassword,
        confirmPassword,
      );
      state = AuthSuccess(token: result.token, user: result.user);
    } on DioException catch (e) {
      final message = _extractErrorMessage(e);
      state = AuthError(message);
    } catch (e) {
      final msg = e.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
      state = AuthError(msg);
    } finally {
      _isAuthenticating = false;
    }
  }

  Future<void> logout() async {
    try {
      await _repository.logout();
    } catch (_) {
      // ignore logout errors
    }
    state = const AuthInitial();
  }

  Future<void> logoutAll() async {
    try {
      await _repository.logoutAll();
    } catch (_) {
      // ignore logout errors
    }
    state = const AuthInitial();
  }

  Future<String?> createSsoTicket() {
    return _repository.createSsoTicket();
  }

  Future<void> loginViaSso(String ticket) async {
    _isAuthenticating = true;
    state = const AuthLoading();
    try {
      await _repository.loginViaSso(ticket);
      final token = await _dioClient.getToken();
      final user = await _dioClient.getUserData();
      if (token == null || user == null) {
        throw StateError('Data sesi login SSO tidak ditemukan.');
      }
      state = AuthSuccess(token: token, user: user);
      unawaited(FcmService.instance.initialize());
    } on DioException catch (error) {
      state = AuthError(extractErrorMessage(error));
    } catch (error) {
      state = AuthError(
        error.toString().replaceFirst(RegExp(r'^Exception:\s*'), ''),
      );
    } finally {
      _isAuthenticating = false;
    }
  }

  Future<void> updateSessionToken(String token) async {
    await _dioClient.saveToken(token);
    final currentState = state;
    if (currentState is AuthSuccess) {
      state = AuthSuccess(token: token, user: currentState.user);
    }
  }

  void reset() {
    state = const AuthInitial();
  }

  static String extractErrorMessage(DioException e) {
    String friendlyMessage(String msg) {
      final lower = msg.toLowerCase();
      if (lower.contains('email has already been taken') ||
          lower.contains('email sudah terdaftar')) {
        return 'Email sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.';
      }
      if (lower.contains('phone has already been taken') ||
          lower.contains('nomor hp sudah terdaftar') ||
          lower.contains('nomor whatsapp sudah terdaftar')) {
        return 'Nomor WhatsApp sudah terdaftar. Silakan gunakan nomor lain atau masuk ke akun Anda.';
      }
      if (lower.contains('password field must be at least') ||
          lower.contains('kata sandi minimal')) {
        return 'Kata sandi minimal 8 karakter.';
      }
      if (lower.contains('confirmation does not match') ||
          lower.contains('tidak cocok')) {
        return 'Konfirmasi kata sandi tidak cocok.';
      }
      return msg;
    }

    // 1. If response is present, try to extract error details from body
    if (e.response != null) {
      dynamic responseData = e.response!.data;

      // Handle JSON string if not already decoded by Dio
      if (responseData is String) {
        final trimmed = responseData.trim();
        if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
          try {
            responseData = jsonDecode(trimmed);
          } catch (_) {}
        }
      }

      if (responseData is Map) {
        // A. Check Laravel 11 validation errors: "errors": { "field": ["Error 1", "Error 2"] }
        if (responseData.containsKey('errors') &&
            responseData['errors'] != null) {
          final errors = responseData['errors'];
          final messages = <String>[];

          if (errors is Map) {
            for (final value in errors.values) {
              if (value is List) {
                for (final item in value) {
                  if (item != null && item.toString().trim().isNotEmpty) {
                    messages.add(friendlyMessage(item.toString().trim()));
                  }
                }
              } else if (value != null && value.toString().trim().isNotEmpty) {
                messages.add(friendlyMessage(value.toString().trim()));
              }
            }
          } else if (errors is List) {
            for (final item in errors) {
              if (item != null && item.toString().trim().isNotEmpty) {
                messages.add(friendlyMessage(item.toString().trim()));
              }
            }
          } else if (errors is String && errors.trim().isNotEmpty) {
            messages.add(friendlyMessage(errors.trim()));
          }

          if (messages.isNotEmpty) {
            return messages.join('\n');
          }
        }

        // B. Check standard "message" field
        if (responseData.containsKey('message') &&
            responseData['message'] != null &&
            responseData['message'].toString().trim().isNotEmpty) {
          return friendlyMessage(responseData['message'].toString().trim());
        }

        // C. Check "error" field (can be string or map with message)
        if (responseData.containsKey('error') &&
            responseData['error'] != null) {
          final errorObj = responseData['error'];
          if (errorObj is String && errorObj.trim().isNotEmpty) {
            return friendlyMessage(errorObj.trim());
          } else if (errorObj is Map &&
              errorObj['message'] != null &&
              errorObj['message'].toString().trim().isNotEmpty) {
            return friendlyMessage(errorObj['message'].toString().trim());
          }
        }
      } else if (responseData is String && responseData.trim().isNotEmpty) {
        final trimmed = responseData.trim();
        // Do not display HTML error pages (e.g. from 500 or 404 Nginx/Apache)
        if (!trimmed.toLowerCase().startsWith('<!doctype') &&
            !trimmed.toLowerCase().startsWith('<html')) {
          return friendlyMessage(trimmed);
        }
      }

      // Fallback based on HTTP status codes
      switch (e.response?.statusCode) {
        case 400:
          return 'Permintaan tidak valid (400).';
        case 401:
          return 'Kata sandi yang Anda masukkan salah.';
        case 403:
          return 'Akses ditolak. Anda tidak memiliki izin untuk tindakan ini.';
        case 404:
          return 'Email atau nomor HP belum terdaftar. Silakan daftar terlebih dahulu.';
        case 422:
          return 'Data yang dikirimkan tidak valid.';
        case 429:
          return 'Terlalu banyak percobaan. Silakan tunggu beberapa saat lagi.';
        case 500:
          return 'Terjadi kesalahan pada server (500). Silakan coba lagi nanti.';
        case 502:
        case 503:
        case 504:
          return 'Server sedang dalam pemeliharaan atau tidak dapat dijangkau.';
      }
    }

    // 2. Handle network/timeout DioException types
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
        return 'Koneksi ke server timeout. Silakan periksa jaringan internet Anda.';
      case DioExceptionType.receiveTimeout:
        return 'Server tidak merespons. Silakan periksa jaringan internet Anda.';
      case DioExceptionType.connectionError:
        return 'Tidak dapat terhubung ke server. Pastikan koneksi internet aktif.';
      case DioExceptionType.badCertificate:
        return 'Sertifikat keamanan server tidak valid.';
      case DioExceptionType.cancel:
        return 'Permintaan dibatalkan.';
      default:
        break;
    }

    // 3. Last fallback
    if (e.message != null &&
        e.message!.trim().isNotEmpty &&
        !e.message!.contains('status code of') &&
        !e.message!.contains('DioException')) {
      return e.message!.trim();
    }

    return 'Terjadi kesalahan. Silakan coba lagi.';
  }

  String _extractErrorMessage(DioException e) => extractErrorMessage(e);
}

final authProvider = NotifierProvider<AuthNotifier, AuthState>(() {
  return AuthNotifier();
});
