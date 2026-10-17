import 'dart:convert';

import 'package:cukon_mobile/core/constants/api_endpoints.dart';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

class _ProfileRefreshNotifier extends AuthNotifier {
  @override
  AuthState build() => const AuthSuccess(
    token: 'active-token',
    user: {
      'id': 7,
      'name': 'Cached Customer',
      'photo_url': 'https://hubauth.test/avatars/stale.png',
      'customer_profile': {'loyalty_points': 3},
    },
  );
}

class _ProfileAdapter implements HttpClientAdapter {
  _ProfileAdapter({this.hubProfile});

  final Map<String, dynamic>? hubProfile;
  final List<RequestOptions> requests = [];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    final data = {
      'success': true,
      'data':
          hubProfile ??
          {
            'id': 7,
            'name': 'CUKON Customer',
            'email': 'customer@example.com',
            'date_of_birth': '2000-01-02',
            'gender': 'female',
            'marital_status': 'single',
            'photo_url': 'https://cukon.test/avatars/customer.png',
            'loyalty_points': 45,
          },
    };

    return ResponseBody.fromString(
      jsonEncode(data),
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
        .setMockMethodCallHandler(storageChannel, (call) async {
          if (call.method == 'read' && call.arguments['key'] == 'auth_token') {
            return 'active-token';
          }
          return null;
        });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, null);
  });

  test(
    'profile refresh reads fields and loyalty points from CUKON',
    () async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: ApiEndpoints.baseUrl)),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _ProfileAdapter();
      client.dio.httpClientAdapter = adapter;
      final container = ProviderContainer(
        overrides: [
          authProvider.overrideWith(_ProfileRefreshNotifier.new),
          dioClientProvider.overrideWithValue(client),
        ],
      );
      addTearDown(container.dispose);

      final refreshed = await container
          .read(authProvider.notifier)
          .refreshProfile();

      expect(refreshed, isTrue);
      final auth = container.read(authProvider) as AuthSuccess;
      expect(auth.user['name'], 'CUKON Customer');
      expect(auth.user['email'], 'customer@example.com');
      expect(auth.user['date_of_birth'], '2000-01-02');
      expect(auth.user['gender'], 'female');
      expect(auth.user['marital_status'], 'single');
      expect(auth.user['customer_profile']['loyalty_points'], 45);
      expect(adapter.requests, hasLength(2));
      expect(
        adapter.requests.first.uri.toString(),
        '${ApiEndpoints.baseUrl}${ApiEndpoints.customerProfile}',
      );
      expect(adapter.requests.first.method, 'GET');
      expect(
        adapter.requests.every(
          (request) =>
              request.headers['Authorization'] == 'Bearer active-token',
        ),
        isTrue,
      );
    },
  );

  test('profile refresh maps an avatar alias into photo_url', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: ApiEndpoints.baseUrl)),
      storage: const FlutterSecureStorage(),
    );
    final adapter = _ProfileAdapter(
      hubProfile: {
        'id': 7,
        'avatar': 'https://hubauth.test/avatars/latest.png',
      },
    );
    client.dio.httpClientAdapter = adapter;
    final container = ProviderContainer(
      overrides: [
        authProvider.overrideWith(_ProfileRefreshNotifier.new),
        dioClientProvider.overrideWithValue(client),
      ],
    );
    addTearDown(container.dispose);

    final refreshed = await container
        .read(authProvider.notifier)
        .refreshProfile();

    expect(refreshed, isTrue);
    final auth = container.read(authProvider) as AuthSuccess;
    expect(auth.user['photo_url'], 'https://hubauth.test/avatars/latest.png');
  });

  test('profile refresh supports profile_photo_url alias', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: ApiEndpoints.baseUrl)),
      storage: const FlutterSecureStorage(),
    );
    final adapter = _ProfileAdapter(
      hubProfile: {
        'id': 7,
        'profile_photo_url': 'https://hubauth.test/avatars/profile.png',
      },
    );
    client.dio.httpClientAdapter = adapter;
    final container = ProviderContainer(
      overrides: [
        authProvider.overrideWith(_ProfileRefreshNotifier.new),
        dioClientProvider.overrideWithValue(client),
      ],
    );
    addTearDown(container.dispose);

    final refreshed = await container
        .read(authProvider.notifier)
        .fetchProfile();

    expect(refreshed, isTrue);
    final auth = container.read(authProvider) as AuthSuccess;
    expect(auth.user['photo_url'], 'https://hubauth.test/avatars/profile.png');
  });

  test(
    'explicit CUKON nulls replace cached profile values',
    () async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: ApiEndpoints.baseUrl)),
        storage: const FlutterSecureStorage(),
      );
      final adapter = _ProfileAdapter(
        hubProfile: {
          'id': 7,
          'date_of_birth': null,
          'gender': null,
          'marital_status': null,
          'photo_url': null,
        },
      );
      client.dio.httpClientAdapter = adapter;
      final container = ProviderContainer(
        overrides: [
          authProvider.overrideWith(_ProfileRefreshNotifier.new),
          dioClientProvider.overrideWithValue(client),
        ],
      );
      addTearDown(container.dispose);

      final refreshed = await container
          .read(authProvider.notifier)
          .fetchProfile();

      expect(refreshed, isTrue);
      final auth = container.read(authProvider) as AuthSuccess;
      expect(auth.user['date_of_birth'], isNull);
      expect(auth.user['gender'], isNull);
      expect(auth.user['marital_status'], isNull);
      expect(auth.user['photo_url'], isNull);
      expect(auth.user['customer_profile']['loyalty_points'], 3);
    },
  );
}
