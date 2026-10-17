import 'dart:convert';

import 'package:cukon_mobile/core/constants/api_endpoints.dart';
import 'package:cukon_mobile/core/errors/password_change_required_exception.dart';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/data/auth_repository_impl.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';

class MockAdapter implements HttpClientAdapter {
  final Future<ResponseBody> Function(RequestOptions options) handler;
  MockAdapter(this.handler);

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) {
    return handler(options);
  }

  @override
  void close({bool force = false}) {}
}

ResponseBody jsonResponse(dynamic body, int statusCode) {
  final string = body is String ? body : jsonEncode(body);
  return ResponseBody.fromString(
    string,
    statusCode,
    headers: {
      Headers.contentTypeHeader: [Headers.jsonContentType],
    },
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  // Mock FlutterSecureStorage method channel for unit testing
  TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
      .setMockMethodCallHandler(
        const MethodChannel('plugins.it_nomads.com/flutter_secure_storage'),
        (MethodCall methodCall) async {
          return null;
        },
      );

  group('AuthNotifier.extractErrorMessage tests', () {
    test(
      'Laravel 11 ValidationException (422) with message and errors map',
      () {
        final dioException = DioException(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          response: Response(
            requestOptions: RequestOptions(path: ApiEndpoints.login),
            statusCode: 422,
            data: {
              'message': 'The email field is required. (and 1 more error)',
              'errors': {
                'email': ['The email field is required.'],
                'password': ['The password field is required.'],
              },
            },
          ),
        );

        final message = AuthNotifier.extractErrorMessage(dioException);
        expect(
          message,
          equals(
            'The email field is required.\nThe password field is required.',
          ),
        );
      },
    );

    test('Validation error (422) with single field error', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 422,
          data: {
            'message': 'Format data tidak valid',
            'errors': {
              'phone': ['Format nomor telepon tidak valid.'],
            },
          },
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Format nomor telepon tidak valid.'));
    });

    test('422 error with only message (no errors map)', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 422,
          data: {'success': false, 'message': 'Nomor telepon sudah terdaftar.'},
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Nomor telepon sudah terdaftar.'));
    });

    test('422 error with empty body fallback', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 422,
          data: null,
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Data yang dikirimkan tidak valid.'));
    });

    test('401 Unauthorized with backend message', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 401,
          data: {
            'success': false,
            'message': 'Email/Phone atau password salah.',
          },
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Email/Phone atau password salah.'));
    });

    test('401 Unauthorized without body fallback', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 401,
          data: null,
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Email, nomor telepon, atau password salah.'));
    });

    test('403 Forbidden with message', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 403,
          data: {'message': 'Akun Anda telah dinonaktifkan.'},
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Akun Anda telah dinonaktifkan.'));
    });

    test('403 Forbidden without body fallback', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 403,
          data: null,
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(
        message,
        equals('Akses ditolak. Anda tidak memiliki izin untuk tindakan ini.'),
      );
    });

    test('429 Rate limited', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 429,
          data: null,
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(
        message,
        equals('Terlalu banyak percobaan. Silakan tunggu beberapa saat lagi.'),
      );
    });

    test('500 Server error with HTML response suppresses HTML', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 500,
          data:
              '<!DOCTYPE html><html><body><h1>Internal Server Error</h1></body></html>',
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(
        message,
        equals('Terjadi kesalahan pada server (500). Silakan coba lagi nanti.'),
      );
    });

    test('500 Server error with JSON message', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 500,
          data: {'message': 'Database connection failed'},
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Database connection failed'));
    });

    test('Network timeout error', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        type: DioExceptionType.connectionTimeout,
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, contains('timeout'));
    });

    test('Network connection error', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        type: DioExceptionType.connectionError,
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, contains('Tidak dapat terhubung ke server'));
    });

    test('JSON string in response data parsed correctly', () {
      final dioException = DioException(
        requestOptions: RequestOptions(path: ApiEndpoints.login),
        response: Response(
          requestOptions: RequestOptions(path: ApiEndpoints.login),
          statusCode: 422,
          data: jsonEncode({
            'errors': {
              'password': ['Password minimal 8 karakter.'],
            },
          }),
        ),
      );

      final message = AuthNotifier.extractErrorMessage(dioException);
      expect(message, equals('Password minimal 8 karakter.'));
    });
  });

  group('AuthRepositoryImpl tests', () {
    late DioClient client;
    late AuthRepositoryImpl repository;

    setUp(() {
      client = DioClient();
      repository = AuthRepositoryImpl(client);
    });

    test('login success (200) parses token and user correctly', () async {
      RequestOptions? capturedOptions;
      client.dio.httpClientAdapter = MockAdapter((options) async {
        capturedOptions = options;
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'mock_token_123',
            'user': {
              'id': 10,
              'name': 'Budi Barber',
              'email': 'budi@cukon.com',
              'phone': '6281234567890',
              'role': 'barber',
              'must_change_password': false,
            },
          },
          'message': 'Login berhasil.',
        }, 200);
      });

      final result = await repository.login('budi@cukon.com', 'password');
      expect(result.token, equals('mock_token_123'));
      expect(result.user['name'], equals('Budi Barber'));
      expect(result.mustChangePassword, isFalse);
      expect(
        capturedOptions!.uri.toString(),
        equals('${ApiEndpoints.baseUrl}${ApiEndpoints.login}'),
      );
      expect(capturedOptions!.data, {
        'email': 'budi@cukon.com',
        'password': 'password',
      });
      expect((capturedOptions!.data as Map).containsKey('role'), isFalse);
    });

    test('login persists the new session before returning success', () async {
      const storageChannel = MethodChannel(
        'plugins.it_nomads.com/flutter_secure_storage',
      );
      final messenger =
          TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger;
      final persistedStorage = <String, String>{};
      messenger.setMockMethodCallHandler(storageChannel, (call) async {
        final arguments = Map<String, dynamic>.from(call.arguments as Map);
        switch (call.method) {
          case 'write':
            persistedStorage[arguments['key'] as String] =
                arguments['value'] as String;
            return null;
          case 'read':
            return persistedStorage[arguments['key'] as String];
          case 'delete':
            persistedStorage.remove(arguments['key'] as String);
            return null;
          case 'deleteAll':
            persistedStorage.clear();
            return null;
          default:
            return null;
        }
      });
      addTearDown(() {
        messenger.setMockMethodCallHandler(
          storageChannel,
          (call) async => null,
        );
      });

      client.dio.httpClientAdapter = MockAdapter((options) async {
        if (options.method == 'GET') {
          return jsonResponse({
            'success': true,
            'data': {
              'id': 10,
              'photo_url': 'https://example.test/customer.png',
              'date_of_birth': '1990-04-12',
              'gender': 'female',
              'marital_status': 'single',
              'loyalty_points': 25,
              'loyalty_transactions': [],
            },
          }, 200);
        }
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'fresh_cukon_token',
            'user': {'id': 10, 'name': 'Customer', 'role': 'customer'},
          },
        }, 200);
      });

      final result = await repository.login('customer@example.com', 'secret');

      expect(result.token, 'fresh_cukon_token');
      expect(persistedStorage['auth_token'], 'fresh_cukon_token');
      expect(result.user['photo_url'], 'https://example.test/customer.png');
      expect(result.user['date_of_birth'], '1990-04-12');
      expect(result.user['gender'], 'female');
      expect(result.user['marital_status'], 'single');
      expect(result.user['customer_profile']['loyalty_points'], 25);
      expect(jsonDecode(persistedStorage['auth_user']!), {
        'id': 10,
        'name': 'Customer',
        'role': 'customer',
        'photo_url': 'https://example.test/customer.png',
        'date_of_birth': '1990-04-12',
        'gender': 'female',
        'marital_status': 'single',
        'loyalty_points': 25,
        'loyalty_transactions': [],
        'customer_profile': {
          'loyalty_points': 25,
          'loyalty_transactions': [],
        },
      });
    });

    test('login with phone normalizes phone number correctly', () async {
      String? sentIdentifier;
      final requestOptions = <RequestOptions>[];
      client.dio.httpClientAdapter = MockAdapter((options) async {
        requestOptions.add(options);
        final body = options.data as Map;
        sentIdentifier = body['phone'] as String?;
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'phone_token',
            'user': {'id': 1, 'phone': sentIdentifier},
          },
        }, 200);
      });

      await repository.login('0812-3456-7890', 'secret');
      expect(sentIdentifier, equals('6281234567890'));

      await repository.login('081990608817', 'secret');
      expect(sentIdentifier, equals('6281990608817'));

      await repository.login('+62 899-111-222', 'secret');
      expect(sentIdentifier, equals('62899111222'));

      await repository.login('8771234567', 'secret');
      expect(sentIdentifier, equals('628771234567'));
      expect(
        requestOptions.every(
          (request) =>
              request.uri.toString() ==
                  '${ApiEndpoints.baseUrl}${ApiEndpoints.login}' &&
              request.method == 'POST' &&
              (request.data as Map).containsKey('phone') &&
              !(request.data as Map).containsKey('email_or_phone') &&
              !(request.data as Map).containsKey('app_code'),
        ),
        isTrue,
      );
    });

    test('profile fetch failure does not fail customer login', () async {
      client.dio.httpClientAdapter = MockAdapter((options) async {
        if (options.method == 'GET') {
          return jsonResponse({
            'success': false,
            'message': 'Profile temporarily unavailable.',
          }, 500);
        }
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'cukon_token',
            'user': {'id': 2, 'role': 'customer'},
          },
        }, 200);
      });

      final result = await repository.login('customer@example.com', 'secret');

      expect(result.token, 'cukon_token');
      expect(result.user['id'], 2);
      expect(result.user.containsKey('photo_url'), isFalse);
    });

    test(
      'login failure diagnostics redact credentials and log server response',
      () async {
        final originalDebugPrint = debugPrint;
        final capturedLogs = StringBuffer();
        debugPrint = (message, {wrapWidth}) {
          capturedLogs.writeln(message);
        };
        addTearDown(() => debugPrint = originalDebugPrint);

        client.dio.httpClientAdapter = MockAdapter((_) async {
          return jsonResponse({
            'success': false,
            'message': 'Email/Phone atau password salah.',
            'access_token': 'sensitive-token',
          }, 401);
        });

        await expectLater(
          repository.login('private.person@example.com', 'private-password'),
          throwsA(isA<DioException>()),
        );

        final logs = capturedLogs.toString();
        final loginFailureLogs = logs.substring(logs.lastIndexOf('CUKON login failed'));
        expect(loginFailureLogs, contains(ApiEndpoints.login));
        expect(loginFailureLogs, contains('"email":"p***@example.com"'));
        expect(loginFailureLogs, contains('Email/Phone atau password salah.'));
        expect(loginFailureLogs, contains('[REDACTED]'));
        expect(loginFailureLogs, isNot(contains('app_code')));
        expect(loginFailureLogs, isNot(contains('private.person@example.com')));
        expect(loginFailureLogs, isNot(contains('private-password')));
        expect(loginFailureLogs, isNot(contains('sensitive-token')));
      },
    );

    test(
      'login handles missing data field in 200 response without crashing',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({'success': true, 'data': null}, 200);
        });

        expect(
          () => repository.login('test@cukon.com', 'pass'),
          throwsA(
            isA<DioException>().having(
              (e) => e.message,
              'message',
              contains('objek data tidak ditemukan'),
            ),
          ),
        );
      },
    );

    test(
      'login handles missing token in 200 response without crashing',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({
            'success': true,
            'data': {
              'token': null,
              'user': {'id': 1},
            },
          }, 200);
        });

        expect(
          () => repository.login('test@cukon.com', 'pass'),
          throwsA(
            isA<DioException>().having(
              (e) => e.message,
              'message',
              contains('token otentikasi tidak ditemukan'),
            ),
          ),
        );
      },
    );

    test(
      'login handles missing user in 200 response without crashing',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({
            'success': true,
            'data': {'token': 'tok123', 'user': null},
          }, 200);
        });

        expect(
          () => repository.login('test@cukon.com', 'pass'),
          throwsA(
            isA<DioException>().having(
              (e) => e.message,
              'message',
              contains('data pengguna tidak ditemukan'),
            ),
          ),
        );
      },
    );

    test('login handles 200 with must_change_password true in data', () async {
      client.dio.httpClientAdapter = MockAdapter((options) async {
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'token_pw',
            'user': {'id': 2, 'must_change_password': true},
            'must_change_password': true,
          },
        }, 200);
      });

      final result = await repository.login('user@cukon.com', 'password');
      expect(result.mustChangePassword, isTrue);
    });

    test(
      'login handles 403 must_change_password by throwing PasswordChangeRequiredException',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({
            'success': false,
            'data': {
              'must_change_password': true,
              'user': {'id': 15, 'email': 'mustchange@cukon.com'},
            },
            'message': 'Anda harus mengganti password sebelum melanjutkan.',
          }, 403);
        });

        expect(
          () => repository.login('mustchange@cukon.com', 'oldpassword'),
          throwsA(
            isA<PasswordChangeRequiredException>().having(
              (e) => e.email,
              'email',
              equals('mustchange@cukon.com'),
            ),
          ),
        );
      },
    );

    test(
      'login handles 403 standard forbidden by rethrowing DioException',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({
            'success': false,
            'message': 'Akun Anda dinonaktifkan.',
          }, 403);
        });

        expect(
          () => repository.login('disabled@cukon.com', 'password'),
          throwsA(isA<DioException>()),
        );
      },
    );

    test('login handles 401 Unauthorized by rethrowing DioException', () async {
      client.dio.httpClientAdapter = MockAdapter((options) async {
        return jsonResponse({
          'success': false,
          'message': 'Email/Phone atau password salah.',
        }, 401);
      });

      expect(
        () => repository.login('wrong@cukon.com', 'wrongpass'),
        throwsA(isA<DioException>()),
      );
    });

    test(
      'login handles 422 Validation error by rethrowing DioException',
      () async {
        client.dio.httpClientAdapter = MockAdapter((options) async {
          return jsonResponse({
            'message': 'The email field is required.',
            'errors': {
              'email': ['The email field is required.'],
            },
          }, 422);
        });

        expect(
          () => repository.login('', 'pass'),
          throwsA(isA<DioException>()),
        );
      },
    );

    test('verifyOtp parses success and handles errors safely', () async {
      client.dio.httpClientAdapter = MockAdapter((options) async {
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'otp_token_abc',
            'user': {'id': 20, 'name': 'OTP User'},
          },
        }, 200);
      });

      final result = await repository.verifyOtp('08123456789', '1234');
      expect(result.token, equals('otp_token_abc'));
      expect(result.user['name'], equals('OTP User'));
    });

    test('enforceChangePassword parses success safely', () async {
      client.dio.httpClientAdapter = MockAdapter((options) async {
        return jsonResponse({
          'success': true,
          'data': {
            'token': 'new_token_xyz',
            'user': {'id': 21, 'email': 'user@cukon.com'},
          },
        }, 200);
      });

      final result = await repository.enforceChangePassword(
        'user@cukon.com',
        'oldpass',
        'newpass123',
        'newpass123',
      );
      expect(result.token, equals('new_token_xyz'));
      expect(result.user['email'], equals('user@cukon.com'));
    });
  });
}
