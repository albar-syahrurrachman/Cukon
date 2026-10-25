import 'dart:convert';

import 'package:cukon_mobile/core/constants/api_endpoints.dart';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class MockHttpClientAdapter implements HttpClientAdapter {
  final Future<ResponseBody> Function(RequestOptions options) handler;
  MockHttpClientAdapter(this.handler);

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

class _AuthenticatedAuthNotifier extends AuthNotifier {
  @override
  AuthState build() => const AuthSuccess(
    token: 'expired-token',
    user: {'id': 1, 'role': 'customer'},
  );
}

ResponseBody dummyJsonResponse(dynamic body, int statusCode) {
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

  const channel = MethodChannel('plugins.it_nomads.com/flutter_secure_storage');
  final Map<String, String> inMemoryStorage = {};
  int deleteAllCallCount = 0;
  bool shouldThrowPlatformExceptionOnRead = false;
  bool shouldThrowMissingPluginExceptionOnRead = false;
  bool shouldThrowPlatformExceptionOnWrite = false;
  bool shouldThrowMissingPluginExceptionOnWrite = false;
  bool throwOnceOnWrite = false;
  bool shouldThrowPlatformExceptionOnDelete = false;

  void resetTestState() {
    inMemoryStorage.clear();
    deleteAllCallCount = 0;
    shouldThrowPlatformExceptionOnRead = false;
    shouldThrowMissingPluginExceptionOnRead = false;
    shouldThrowPlatformExceptionOnWrite = false;
    shouldThrowMissingPluginExceptionOnWrite = false;
    throwOnceOnWrite = false;
    shouldThrowPlatformExceptionOnDelete = false;
  }

  setUp(() {
    resetTestState();

    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (MethodCall methodCall) async {
          switch (methodCall.method) {
            case 'read':
              if (shouldThrowPlatformExceptionOnRead) {
                throw PlatformException(
                  code: 'AEADBadTagException',
                  message: 'mac check in GCM failed (corrupted keystore)',
                );
              }
              if (shouldThrowMissingPluginExceptionOnRead) {
                throw MissingPluginException(
                  'No implementation found for method read',
                );
              }
              final key = methodCall.arguments['key'] as String;
              return inMemoryStorage[key];

            case 'write':
              if (shouldThrowMissingPluginExceptionOnWrite) {
                throw MissingPluginException(
                  'No implementation found for method write',
                );
              }
              if (shouldThrowPlatformExceptionOnWrite) {
                if (throwOnceOnWrite) {
                  shouldThrowPlatformExceptionOnWrite =
                      false; // Next write succeeds
                }
                throw PlatformException(
                  code: 'PlatformException',
                  message: 'Failed to write to encrypted preferences',
                );
              }
              final key = methodCall.arguments['key'] as String;
              final value = methodCall.arguments['value'] as String;
              inMemoryStorage[key] = value;
              return null;

            case 'delete':
              if (shouldThrowPlatformExceptionOnDelete) {
                throw PlatformException(
                  code: 'PlatformException',
                  message: 'Failed to delete key',
                );
              }
              final key = methodCall.arguments['key'] as String;
              inMemoryStorage.remove(key);
              return null;

            case 'deleteAll':
              deleteAllCallCount++;
              inMemoryStorage.clear();
              return null;

            default:
              return null;
          }
        });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, null);
  });

  group('DioClient Secure Storage defensive handling tests', () {
    test('getToken returns token when read succeeds', () async {
      inMemoryStorage['auth_token'] = 'valid_saved_token';
      final client = DioClient();

      final token = await client.getToken();
      expect(token, equals('valid_saved_token'));
      expect(deleteAllCallCount, equals(0));
    });

    test(
      'getToken catches PlatformException (mac check failed), calls deleteAll and returns null',
      () async {
        inMemoryStorage['auth_token'] = 'corrupted_token';
        shouldThrowPlatformExceptionOnRead = true;
        final client = DioClient();

        final token = await client.getToken();
        expect(token, isNull);
        expect(deleteAllCallCount, equals(1));
      },
    );

    test(
      'getToken catches MissingPluginException and returns null without crashing or looping deleteAll',
      () async {
        shouldThrowMissingPluginExceptionOnRead = true;
        final client = DioClient();

        final token = await client.getToken();
        expect(token, isNull);
        expect(deleteAllCallCount, equals(0));
      },
    );

    test('saveToken saves token successfully', () async {
      final client = DioClient();
      await client.saveToken('new_user_token');

      expect(inMemoryStorage['auth_token'], equals('new_user_token'));
    });

    test(
      'saveToken catches PlatformException, wipes corrupted storage with deleteAll, and retries write successfully',
      () async {
        shouldThrowPlatformExceptionOnWrite = true;
        throwOnceOnWrite = true; // First attempt fails, retry succeeds
        final client = DioClient();

        await client.saveToken('recovered_token');

        expect(deleteAllCallCount, equals(1));
        expect(inMemoryStorage['auth_token'], equals('recovered_token'));
      },
    );

    test(
      'saveToken handles persistent write failure without throwing exception',
      () async {
        shouldThrowPlatformExceptionOnWrite = true;
        throwOnceOnWrite = false; // Always fails
        final client = DioClient();

        // Must not throw unhandled exception
        await expectLater(client.saveToken('token_cannot_save'), completes);
        expect(deleteAllCallCount, equals(1));
      },
    );

    test('saveToken handles MissingPluginException without throwing', () async {
      shouldThrowMissingPluginExceptionOnWrite = true;
      final client = DioClient();

      await expectLater(client.saveToken('missing_plugin_token'), completes);
      expect(deleteAllCallCount, equals(0));
    });

    test(
      'saveUserData and getUserData handle JSON serialization and deserialization',
      () async {
        final client = DioClient();
        final userData = {'id': 1, 'name': 'John Doe', 'role': 'customer'};

        await client.saveUserData(userData);
        final retrieved = await client.getUserData();

        expect(retrieved, isNotNull);
        expect(retrieved!['id'], equals(1));
        expect(retrieved['name'], equals('John Doe'));
        expect(retrieved['role'], equals('customer'));
      },
    );

    test(
      'getUserData returns null and calls deleteAll when read throws PlatformException',
      () async {
        shouldThrowPlatformExceptionOnRead = true;
        final client = DioClient();

        final retrieved = await client.getUserData();
        expect(retrieved, isNull);
        expect(deleteAllCallCount, equals(1));
      },
    );

    test('getUserData returns null when stored data is invalid JSON', () async {
      inMemoryStorage['auth_user'] = '{not_valid_json: 123}';
      final client = DioClient();

      final retrieved = await client.getUserData();
      expect(retrieved, isNull);
    });

    test('clearToken safely deletes auth_token and auth_user', () async {
      inMemoryStorage['auth_token'] = 'token_to_clear';
      inMemoryStorage['auth_user'] = jsonEncode({'id': 1});
      final client = DioClient();

      await client.clearToken();
      expect(inMemoryStorage.containsKey('auth_token'), isFalse);
      expect(inMemoryStorage.containsKey('auth_user'), isFalse);
    });

    test(
      'clearToken catches PlatformException during delete and calls deleteAll',
      () async {
        shouldThrowPlatformExceptionOnDelete = true;
        final client = DioClient();

        await expectLater(client.clearToken(), completes);
        expect(deleteAllCallCount, greaterThanOrEqualTo(1));
      },
    );

    test('deleteAll defensively resets storage without throwing', () async {
      final client = DioClient();
      await client.deleteAll();
      expect(deleteAllCallCount, equals(1));
    });
  });

  group('DioClient Interceptor with Secure Storage', () {
    test('onRequest attaches Authorization header when token exists', () async {
      inMemoryStorage['auth_token'] = 'valid_token_xyz';
      final client = DioClient();

      RequestOptions? interceptedOptions;
      client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
        interceptedOptions = options;
        return dummyJsonResponse({'status': 'ok'}, 200);
      });

      await client.dio.get(ApiEndpoints.login);

      expect(interceptedOptions, isNotNull);
      expect(
        interceptedOptions!.headers['Authorization'],
        equals(['Bearer ', 'valid_token_xyz'].join()),
      );
    });

    test(
      'onRequest continues without Authorization header when storage throws PlatformException',
      () async {
        shouldThrowPlatformExceptionOnRead = true;
        final client = DioClient();

        RequestOptions? interceptedOptions;
        client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
          interceptedOptions = options;
          return dummyJsonResponse({'status': 'ok'}, 200);
        });

        // Interceptor must NOT crash or prevent the request from proceeding
        final response = await client.dio.get(ApiEndpoints.login);

        expect(response.statusCode, equals(200));
        expect(interceptedOptions, isNotNull);
        expect(interceptedOptions!.headers['Authorization'], isNull);
        expect(deleteAllCallCount, equals(1));
      },
    );

    test(
      'onRequest continues without Authorization header when MissingPluginException is thrown',
      () async {
        shouldThrowMissingPluginExceptionOnRead = true;
        final client = DioClient();

        RequestOptions? interceptedOptions;
        client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
          interceptedOptions = options;
          return dummyJsonResponse({'status': 'ok'}, 200);
        });

        final response = await client.dio.get(ApiEndpoints.login);

        expect(response.statusCode, equals(200));
        expect(interceptedOptions, isNotNull);
        expect(interceptedOptions!.headers['Authorization'], isNull);
      },
    );
  });

  test('401 clears saved session and sets AuthError', () async {
    inMemoryStorage['auth_token'] = 'expired-token';
    inMemoryStorage['auth_user'] = '{"id":1,"role":"customer"}';

    final container = ProviderContainer(
      overrides: [
        authProvider.overrideWith(_AuthenticatedAuthNotifier.new),
        dioClientProvider.overrideWith(
          (ref) => DioClient(
            onUnauthorized: () =>
                ref.read(authProvider.notifier).handleUnauthorized(),
          ),
        ),
      ],
    );
    addTearDown(container.dispose);

    final client = container.read(dioClientProvider);
    client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
      return dummyJsonResponse({'message': 'Unauthenticated.'}, 401);
    });

    await expectLater(
      client.dio.get(
        ApiEndpoints.customerProfile,
        options: Options(extra: {'invalidateSessionOn401': true}),
      ),
      throwsA(isA<DioException>()),
    );

    expect(container.read(authProvider), isA<AuthError>());
    expect(inMemoryStorage.containsKey('auth_token'), isFalse);
    expect(inMemoryStorage.containsKey('auth_user'), isFalse);
  });

  test(
    '401 on other authenticated endpoints invalidates the session',
    () async {
      inMemoryStorage['auth_token'] = 'active-token';
      inMemoryStorage['auth_user'] = '{"id":1,"role":"customer"}';
      var unauthorizedCallbackCalled = false;
      RequestOptions? capturedOptions;
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://cukon.cgn.my.id/api/v1')),
        onUnauthorized: () async => unauthorizedCallbackCalled = true,
      );
      client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
        capturedOptions = options;
        return dummyJsonResponse({'message': 'Unauthenticated.'}, 401);
      });

      await expectLater(
        client.dio.get(ApiEndpoints.customerLoyalty),
        throwsA(isA<DioException>()),
      );

      expect(
        capturedOptions!.headers['Authorization'],
        equals(['Bearer ', 'active-token'].join()),
      );
      expect(unauthorizedCallbackCalled, isTrue);
      expect(inMemoryStorage.containsKey('auth_token'), isFalse);
      expect(inMemoryStorage.containsKey('auth_user'), isFalse);
    },
  );

  test('ignoreUnauthorized preserves the current session on 401', () async {
    inMemoryStorage['auth_token'] = 'active-token';
    inMemoryStorage['auth_user'] = '{"id":1,"role":"customer"}';
    var unauthorizedCallbackCalled = false;
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://cukon.cgn.my.id/api/v1')),
      onUnauthorized: () async => unauthorizedCallbackCalled = true,
    );
    client.dio.httpClientAdapter = MockHttpClientAdapter((options) async {
      return dummyJsonResponse({'message': 'Unauthenticated.'}, 401);
    });

    await expectLater(
      client.dio.get(
        ApiEndpoints.customerLoyalty,
        options: Options(extra: {'ignoreUnauthorized': true}),
      ),
      throwsA(isA<DioException>()),
    );

    expect(unauthorizedCallbackCalled, isFalse);
    expect(inMemoryStorage['auth_token'], 'active-token');
    expect(inMemoryStorage.containsKey('auth_user'), isTrue);
  });

  group('AuthNotifier checkAuthStatus with Secure Storage error', () {
    test(
      'checkAuthStatus transitions to AuthInitial instead of hanging on AuthLoading when storage throws PlatformException',
      () async {
        shouldThrowPlatformExceptionOnRead = true;
        final client = DioClient();

        final container = ProviderContainer(
          overrides: [dioClientProvider.overrideWithValue(client)],
        );

        // AuthNotifier initial state
        expect(container.read(authProvider), isA<AuthLoading>());

        // Await microtask/checkAuthStatus
        await container.read(authProvider.notifier).checkAuthStatus();

        // State should transition cleanly to AuthInitial, NOT stay stuck in AuthLoading
        expect(container.read(authProvider), isA<AuthInitial>());
        expect(deleteAllCallCount, greaterThanOrEqualTo(1));
      },
    );
  });
}
