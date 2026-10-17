import 'dart:convert';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

class _LoginAdapter implements HttpClientAdapter {
  RequestOptions? requestOptions;
  final authorizationHeaders = <String?>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requestOptions = options;
    authorizationHeaders.add(options.headers['Authorization'] as String?);
    return ResponseBody.fromString(
      jsonEncode({
        'success': true,
        'data': {
          'token': 'new-session-token',
          'user': {'email': 'new@example.test'},
        },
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

class _LoggedInAuthNotifier extends AuthNotifier {
  @override
  AuthState build() => const AuthSuccess(
    token: 'old-session-token',
    user: {'email': 'old@example.test'},
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  const storageChannel = MethodChannel(
    'plugins.it_nomads.com/flutter_secure_storage',
  );
  final writtenValues = <String, String>{};

  setUp(() {
    writtenValues.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, (call) async {
          if (call.method == 'write') {
            writtenValues[call.arguments['key'] as String] =
                call.arguments['value'] as String;
          } else if (call.method == 'read' &&
              call.arguments['key'] == 'auth_token') {
            return writtenValues['auth_token'];
          }
          return null;
        });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, null);
  });

  test(
    'email change re-authenticates with the new email and stores the token',
    () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://example.test'));
      final adapter = _LoginAdapter();
      dio.httpClientAdapter = adapter;
      final client = DioClient(dio: dio);
      final container = ProviderContainer(
        overrides: [
          dioClientProvider.overrideWith((ref) => client),
          authProvider.overrideWith(_LoggedInAuthNotifier.new),
        ],
      );
      addTearDown(container.dispose);

      final refreshed = await container
          .read(authProvider.notifier)
          .refreshSessionAfterEmailChange(
            email: 'new@example.test',
            password: 'same-password',
            user: {'email': 'new@example.test', 'name': 'Customer'},
          );

      expect(refreshed, isTrue);
      expect(
        adapter.requestOptions?.data['email'],
        'new@example.test',
      );
      expect(adapter.requestOptions?.data['password'], 'same-password');
      expect(writtenValues['auth_token'], 'new-session-token');
      expect(jsonDecode(writtenValues['auth_user']!), {
        'email': 'new@example.test',
        'name': 'Customer',
      });
      final state = container.read(authProvider);
      expect(state, isA<AuthSuccess>());
      expect((state as AuthSuccess).token, 'new-session-token');
      expect(state.user['email'], 'new@example.test');

      await client.dio.get('/customer/profile');
      expect(adapter.authorizationHeaders.last, isNotNull);
      expect(adapter.authorizationHeaders.last, isNotEmpty);
    },
  );
}
