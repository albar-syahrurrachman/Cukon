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
    final data = options.uri.host == 'hubauth.cgn.my.id'
        ? {
            'success': true,
            'data': {
              'user':
                  hubProfile ??
                  {
                    'id': 7,
                    'name': 'Hub Auth Customer',
                    'email': 'customer@example.com',
                    'tanggal_lahir': '2000-01-02',
                    'jenis_kelamin': 'Perempuan',
                    'status_pernikahan': 'Belum menikah',
                  },
            },
          }
        : {
            'success': true,
            'data': {'loyalty_points': 45},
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
    'profile refresh reads master fields from Hub Auth and Cukon points',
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
      expect(auth.user['name'], 'Hub Auth Customer');
      expect(auth.user['email'], 'customer@example.com');
      expect(auth.user['date_of_birth'], '2000-01-02');
      expect(auth.user['gender'], 'female');
      expect(auth.user['marital_status'], 'single');
      expect(auth.user['customer_profile']['loyalty_points'], 45);
      expect(adapter.requests, hasLength(2));
      expect(
        adapter.requests.first.uri.toString(),
        ApiEndpoints.hubCustomerProfile,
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

  test('profile refresh maps Hub Auth avatar URL into photo_url', () async {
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

  test('profile refresh supports Hub Auth profile_photo_url alias', () async {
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
    'explicit Hub Auth nulls replace cached master profile values',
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
          'avatar': null,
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
