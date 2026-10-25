import 'dart:async';
import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../constants/api_endpoints.dart';

class DioClient {
  late final Dio dio;
  final FlutterSecureStorage _storage;
  final Future<void> Function()? onUnauthorized;
  bool _handlingUnauthorized = false;

  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';

  DioClient({Dio? dio, FlutterSecureStorage? storage, this.onUnauthorized})
    : _storage =
          storage ??
          const FlutterSecureStorage(
            // ignore: deprecated_member_use
            aOptions: AndroidOptions(encryptedSharedPreferences: true),
          ) {
    this.dio =
        dio ??
        Dio(
          BaseOptions(
            baseUrl: ApiEndpoints.baseUrl,
            connectTimeout: const Duration(seconds: 15),
            receiveTimeout: const Duration(seconds: 15),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
            },
          ),
        );

    this.dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          String? bearerToken;
          try {
            final token = await getToken();
            bearerToken = token;
          } catch (e) {
            debugPrint('DioClient onRequest interceptor error: $e');
          }
          if (bearerToken != null && bearerToken.isNotEmpty) {
            options.headers['Authorization'] = ['Bearer ', bearerToken].join();
            if (options.uri.host == 'hubauth.cgn.my.id' &&
                options.uri.path.endsWith('/customer/profile')) {
              debugPrint('HUB_AUTH_TOKEN: [REDACTED; available]');
            }
          } else if (options.uri.host == 'hubauth.cgn.my.id' &&
              options.uri.path.endsWith('/customer/profile')) {
            debugPrint('HUB_AUTH_TOKEN: unavailable');
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          final isUnauthorized = error.response?.statusCode == 401;
          final isExcluded =
              error.requestOptions.extra['ignoreUnauthorized'] == true ||
              error.requestOptions.path.contains('/login') ||
              error.requestOptions.path.contains('/register');
          final shouldInvalidateSession = isUnauthorized && !isExcluded;
          if (shouldInvalidateSession && !_handlingUnauthorized) {
            _handlingUnauthorized = true;
            try {
              await clearToken();
              await onUnauthorized?.call();
            } catch (error, stackTrace) {
              debugPrint('DioClient unauthorized handler failed: $error');
              debugPrintStack(stackTrace: stackTrace);
            } finally {
              _handlingUnauthorized = false;
            }
          }
          handler.next(error);
        },
      ),
    );
    this.dio.interceptors.add(
      LogInterceptor(
        request: true,
        requestBody: false,
        responseBody: true,
        error: true,
        logPrint: (obj) => debugPrint(obj.toString()),
      ),
    );
  }

  /// Safely saves auth token to secure storage.
  ///
  /// If a [PlatformException] occurs (e.g. corrupted keystore or AEADBadTagException),
  /// the storage is automatically wiped with [deleteAll] and the write is retried once.
  Future<void> saveToken(String token) async {
    await _safeWrite(_tokenKey, token);
  }

  /// Safely reads the auth token from secure storage.
  ///
  /// If [PlatformException] occurs due to corrupted storage, [deleteAll] is invoked
  /// to reset the corrupted state, and `null` is returned without throwing.
  Future<String?> getToken() async {
    return await _safeRead(_tokenKey);
  }

  /// Safely clears both auth token and stored user data.
  Future<void> clearToken() async {
    await _safeDelete(_tokenKey);
    await clearUserData();
  }

  /// Safely clears stored user data.
  Future<void> clearUserData() async {
    await _safeDelete(_userKey);
  }

  /// Safely serializes and saves user data map to secure storage.
  Future<void> saveUserData(Map<String, dynamic> user) async {
    try {
      final encoded = jsonEncode(user);
      await _safeWrite(_userKey, encoded);
    } catch (e) {
      debugPrint('DioClient saveUserData error: $e');
    }
  }

  /// Safely reads and deserializes user data from secure storage.
  ///
  /// Returns `null` if not found, corrupted, or if parsing fails.
  Future<Map<String, dynamic>?> getUserData() async {
    try {
      final raw = await _safeRead(_userKey);
      if (raw == null || raw.isEmpty) return null;
      final decoded = jsonDecode(raw);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      } else if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
      return null;
    } catch (e) {
      debugPrint('DioClient getUserData parsing error: $e');
      return null;
    }
  }

  /// Completely resets all items in secure storage defensively.
  ///
  /// Swallows exceptions to prevent cascading failures if the underlying
  /// platform channel is missing or completely broken.
  Future<void> deleteAll() async {
    try {
      await _storage.deleteAll();
    } on MissingPluginException catch (e) {
      debugPrint(
        'DioClient secure storage deleteAll MissingPluginException: $e',
      );
    } catch (e) {
      debugPrint('DioClient secure storage deleteAll error: $e');
    }
  }

  Future<String?> _safeRead(String key) async {
    try {
      return await _storage.read(key: key);
    } on MissingPluginException catch (e) {
      debugPrint('DioClient secure storage read MissingPluginException: $e');
      return null;
    } on PlatformException catch (e) {
      debugPrint(
        'DioClient secure storage read PlatformException (corrupted state): $e',
      );
      await deleteAll();
      return null;
    } catch (e) {
      debugPrint('DioClient secure storage read unexpected error: $e');
      await deleteAll();
      return null;
    }
  }

  Future<void> _safeWrite(String key, String value) async {
    try {
      await _storage.write(key: key, value: value);
    } on MissingPluginException catch (e) {
      debugPrint('DioClient secure storage write MissingPluginException: $e');
    } on PlatformException catch (e) {
      debugPrint(
        'DioClient secure storage write PlatformException (corrupted state): $e',
      );
      await deleteAll();
      try {
        await _storage.write(key: key, value: value);
      } catch (retryError) {
        debugPrint('DioClient secure storage write retry failed: $retryError');
      }
    } catch (e) {
      debugPrint('DioClient secure storage write unexpected error: $e');
      await deleteAll();
      try {
        await _storage.write(key: key, value: value);
      } catch (retryError) {
        debugPrint('DioClient secure storage write retry failed: $retryError');
      }
    }
  }

  Future<void> _safeDelete(String key) async {
    try {
      await _storage.delete(key: key);
    } on MissingPluginException catch (e) {
      debugPrint('DioClient secure storage delete MissingPluginException: $e');
    } on PlatformException catch (e) {
      debugPrint('DioClient secure storage delete PlatformException: $e');
      await deleteAll();
    } catch (e) {
      debugPrint('DioClient secure storage delete unexpected error: $e');
      await deleteAll();
    }
  }
}
