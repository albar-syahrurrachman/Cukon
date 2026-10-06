import 'dart:convert';

import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:cukon_mobile/features/customer/domain/catalog_state.dart';
import 'package:cukon_mobile/features/customer/presentation/catalog_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

class _UnauthorizedAdapter implements HttpClientAdapter {
  _UnauthorizedAdapter({this.statusCode = 401});

  final int statusCode;
  RequestOptions? request;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    request = options;
    return ResponseBody.fromString(
      jsonEncode({'message': 'Unauthenticated.'}),
      statusCode,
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
    'Cukon catalog 401 falls back to empty home data without logout',
    () async {
      var unauthorizedCallbackCalled = false;
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://cukon.cgn.my.id/api/v1')),
        storage: const FlutterSecureStorage(),
        onUnauthorized: () async => unauthorizedCallbackCalled = true,
      );
      final adapter = _UnauthorizedAdapter();
      client.dio.httpClientAdapter = adapter;
      final container = ProviderContainer(
        overrides: [dioClientProvider.overrideWithValue(client)],
      );
      addTearDown(container.dispose);

      final notifier = container.read(catalogProvider.notifier);
      await notifier.fetchCatalog();

      final state = container.read(catalogProvider);
      expect(state, isA<CatalogLoaded>());
      final fallback = state as CatalogLoaded;
      expect(fallback.services, isEmpty);
      expect(fallback.products, isEmpty);
      expect(fallback.isFallback, isTrue);
      expect(adapter.request?.headers['Authorization'], 'Bearer active-token');
      expect(unauthorizedCallbackCalled, isFalse);
    },
  );

  test('Cukon catalog server error falls back to empty home data', () async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://cukon.cgn.my.id/api/v1')),
      storage: const FlutterSecureStorage(),
    );
    client.dio.httpClientAdapter = _UnauthorizedAdapter(statusCode: 500);
    final container = ProviderContainer(
      overrides: [dioClientProvider.overrideWithValue(client)],
    );
    addTearDown(container.dispose);

    await container.read(catalogProvider.notifier).fetchCatalog();

    final state = container.read(catalogProvider);
    expect(state, isA<CatalogLoaded>());
    expect((state as CatalogLoaded).services, isEmpty);
    expect(state.products, isEmpty);
    expect(state.isFallback, isTrue);
  });
}
