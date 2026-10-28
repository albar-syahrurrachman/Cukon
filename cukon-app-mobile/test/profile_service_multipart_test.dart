import 'dart:convert';
import 'dart:io';

import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/services/profile_service.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

class _CaptureAdapter implements HttpClientAdapter {
  RequestOptions? capturedOptions;
  List<int>? capturedBody;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    capturedOptions = options;
    capturedBody = <int>[];
    if (requestStream != null) {
      await for (final chunk in requestStream) {
        capturedBody!.addAll(chunk);
      }
    }

    return ResponseBody.fromString(
      jsonEncode({
        'success': true,
        'data': {'photo_url': 'https://example.test/profile/photo.png'},
      }),
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  const storageChannel = MethodChannel(
    'plugins.it_nomads.com/flutter_secure_storage',
  );

  setUp(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, (call) async => null);
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, null);
  });

  test(
    'photo upload sends multipart content type with boundary and photo part',
    () async {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(storageChannel, (call) async {
            if (call.method == 'read' &&
                call.arguments['key'] == 'auth_token') {
              return 'hub-auth-token';
            }
            return null;
          });
      final photoFile = File(
        '${Directory.systemTemp.path}${Platform.pathSeparator}profile-photo-test.jpg',
      );
      await photoFile.writeAsBytes([0xFF, 0xD8, 0xFF, 0xD9]);
      addTearDown(() async {
        if (await photoFile.exists()) await photoFile.delete();
      });

      final client = DioClient(
        dio: Dio(
          BaseOptions(
            baseUrl: 'https://example.test',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
            },
          ),
        ),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      final response = await ProfileService(
        client,
      ).updateProfilePhoto(photoPath: photoFile.path);

      final requestOptions = adapter.capturedOptions!;
      final contentType = requestOptions.headers[Headers.contentTypeHeader]
          .toString();
      final body = latin1.decode(adapter.capturedBody!);

      expect(response['success'], isTrue);
      expect(requestOptions.method, 'POST');
      expect(
        requestOptions.uri.toString(),
        'https://example.test/customer/profile',
      );
      expect(requestOptions.headers['Authorization'], 'Bearer hub-auth-token');
      expect(contentType, startsWith('multipart/form-data;'));
      expect(contentType, contains('boundary='));
      expect(body, contains('name="_method"'));
      expect(body, contains('PUT'));
      expect(body, contains('name="photo"; filename="profile-photo-test.jpg"'));
      expect(body, contains('content-type: image/jpeg'));
    },
  );

  test(
    'profile fetch requests Hub Auth with the stored Bearer token',
    () async {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(storageChannel, (call) async {
            if (call.method == 'read' &&
                call.arguments['key'] == 'auth_token') {
              return 'hub-auth-token';
            }
            return null;
          });
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      final response = await ProfileService(client).getProfile();

      expect(response['success'], isTrue);
      expect(adapter.capturedOptions!.method, 'GET');
      expect(
        adapter.capturedOptions!.uri.toString(),
        'https://example.test/customer/profile',
      );
      expect(
        adapter.capturedOptions!.headers['Authorization'],
        'Bearer hub-auth-token',
      );
    },
  );

  test('Cukon profile fetch remains available for app-specific data', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    final adapter = _CaptureAdapter();
    client.dio.httpClientAdapter = adapter;

    await ProfileService(client).getCukonProfile();

    expect(adapter.capturedOptions!.method, 'GET');
    expect(
      adapter.capturedOptions!.uri.toString(),
      'https://example.test/customer/profile',
    );
  });

  test(
    'connected devices are fetched from the customer devices endpoint',
    () async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      await ProfileService(client).getConnectedDevices();

      expect(adapter.capturedOptions!.method, 'GET');
      expect(
        adapter.capturedOptions!.uri.toString(),
        'https://example.test/customer/devices',
      );
    },
  );

  test(
    'device revocation deletes from the customer devices endpoint',
    () async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      final response = await ProfileService(client).revokeDevice(42);

      expect(response['success'], isTrue);
      expect(adapter.capturedOptions!.method, 'DELETE');
      expect(
        adapter.capturedOptions!.uri.toString(),
        'https://example.test/customer/devices/42',
      );
    },
  );

  test(
    'password change proxy sends credentials and active bearer token',
    () async {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(storageChannel, (call) async {
            if (call.method == 'read' &&
                call.arguments['key'] == 'auth_token') {
              return 'hub-auth-token';
            }
            return null;
          });
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test/api/v1')),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      final response = await ProfileService(client).changePassword(
        email: 'customer@example.test',
        oldPassword: 'current-password',
        newPassword: 'new-password-123',
        newPasswordConfirmation: 'new-password-123',
      );

      expect(response['success'], isTrue);
      expect(adapter.capturedOptions!.method, 'POST');
      expect(
        adapter.capturedOptions!.uri.toString(),
        'https://example.test/api/v1/change-password',
      );
      expect(
        adapter.capturedOptions!.headers['Authorization'],
        'Bearer hub-auth-token',
      );
      expect(jsonDecode(utf8.decode(adapter.capturedBody!)), {
        'email': 'customer@example.test',
        'old_password': 'current-password',
        'new_password': 'new-password-123',
        'new_password_confirmation': 'new-password-123',
      });
    },
  );

  test(
    'profile update uses the authenticated Cukon endpoint as a Hub Auth proxy',
    () async {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(storageChannel, (call) async {
            if (call.method == 'read' &&
                call.arguments['key'] == 'auth_token') {
              return 'cukon-session-token';
            }
            return null;
          });
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _CaptureAdapter();
      client.dio.httpClientAdapter = adapter;

      await ProfileService(client).updateProfile(
        name: 'Test Customer',
        dateOfBirth: '1990-04-12',
        gender: 'female',
        maritalStatus: 'married',
      );

      expect(adapter.capturedOptions!.method, 'PUT');
      expect(
        adapter.capturedOptions!.uri.toString(),
        'https://example.test/customer/profile',
      );
      expect(
        adapter.capturedOptions!.headers['Authorization'],
        'Bearer cukon-session-token',
      );
      expect(jsonDecode(utf8.decode(adapter.capturedBody!)), {
        'name': 'Test Customer',
        'date_of_birth': '1990-04-12',
        'gender': 'female',
        'marital_status': 'married',
      });
    },
  );

  test('phone change request sends bridge credentials and new phone', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    final adapter = _CaptureAdapter();
    client.dio.httpClientAdapter = adapter;

    await ProfileService(client).requestPhoneChange(
      email: 'customer@example.com',
      currentPassword: 'current-secret',
      newPhone: '628123456789',
    );

    expect(adapter.capturedOptions!.method, 'POST');
    expect(adapter.capturedOptions!.path, '/request-phone-change');
    expect(jsonDecode(utf8.decode(adapter.capturedBody!)), {
      'email': 'customer@example.com',
      'current_password': 'current-secret',
      'new_phone': '628123456789',
    });
  });

  test('phone change confirmation sends email, new phone, and OTP', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    final adapter = _CaptureAdapter();
    client.dio.httpClientAdapter = adapter;

    await ProfileService(client).confirmPhoneChange(
      email: 'customer@example.com',
      newPhone: '628123456789',
      otp: '123456',
    );

    expect(adapter.capturedOptions!.method, 'POST');
    expect(adapter.capturedOptions!.path, '/confirm-phone-change');
    expect(jsonDecode(utf8.decode(adapter.capturedBody!)), {
      'email': 'customer@example.com',
      'new_phone': '628123456789',
      'otp': '123456',
    });
  });
}
