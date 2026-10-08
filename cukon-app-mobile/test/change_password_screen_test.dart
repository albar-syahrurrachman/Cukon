import 'dart:convert';

import 'package:cukon_mobile/features/customer/presentation/screens/change_password_screen.dart';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

class _SuccessAdapter implements HttpClientAdapter {
  RequestOptions? capturedOptions;
  final Map<String, dynamic> responseBody;

  _SuccessAdapter(this.responseBody);

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    capturedOptions = options;
    return ResponseBody.fromString(
      jsonEncode(responseBody),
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
    token: 'stored-session-token',
    user: {'email': 'customer@example.test'},
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  const storageChannel = MethodChannel(
    'plugins.it_nomads.com/flutter_secure_storage',
  );
  final deletedKeys = <String>[];
  final writtenValues = <String, String>{};

  setUp(() {
    deletedKeys.clear();
    writtenValues.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, (call) async {
          if (call.method == 'delete') {
            deletedKeys.add(call.arguments['key'] as String);
          } else if (call.method == 'write') {
            writtenValues[call.arguments['key'] as String] =
                call.arguments['value'] as String;
          } else if (call.method == 'read' &&
              call.arguments['key'] == 'auth_token') {
            return 'stored-session-token';
          } else if (call.method == 'read' &&
              call.arguments['key'] == 'auth_user') {
            return jsonEncode({'email': 'customer@example.test'});
          }
          return null;
        });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(storageChannel, null);
  });

  testWidgets('shows all password fields and validates confirmation', (
    tester,
  ) async {
    await tester.pumpWidget(
      const ProviderScope(child: MaterialApp(home: ChangePasswordScreen())),
    );

    expect(find.text('Ubah Kata Sandi'), findsOneWidget);
    expect(find.byType(TextFormField), findsNWidgets(3));

    await tester.enterText(find.byType(TextFormField).at(0), 'old-password');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'new-password-123',
    );
    await tester.enterText(find.byType(TextFormField).at(2), 'different-pass');
    await tester.tap(find.text('Simpan Perubahan'));
    await tester.pump();

    expect(find.text('Konfirmasi kata sandi tidak cocok.'), findsOneWidget);
  });

  testWidgets('successful password change keeps session and updates token', (
    tester,
  ) async {
    final dio = Dio(BaseOptions(baseUrl: 'https://example.test'));
    final adapter = _SuccessAdapter({
      'success': true,
      'message': 'Kata sandi berhasil diperbarui.',
      'data': {'token': 'rotated-session-token'},
    });
    dio.httpClientAdapter = adapter;
    final client = DioClient(dio: dio, storage: const FlutterSecureStorage());

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          dioClientProvider.overrideWith((ref) => client),
          authProvider.overrideWith(_LoggedInAuthNotifier.new),
        ],
        child: MaterialApp(
          home: Scaffold(
            body: Builder(
              builder: (context) => Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Text('Profil Saya'),
                    ElevatedButton(
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => const ChangePasswordScreen(),
                        ),
                      ),
                      child: const Text('Buka Ubah Kata Sandi'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
    final container = ProviderScope.containerOf(
      tester.element(find.text('Profil Saya')),
    );
    await tester.tap(find.text('Buka Ubah Kata Sandi'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'old-password');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'new-password-123',
    );
    await tester.enterText(
      find.byType(TextFormField).at(2),
      'new-password-123',
    );
    await tester.tap(find.text('Simpan Perubahan'));
    await tester.pumpAndSettle();

    expect(adapter.capturedOptions!.method, 'POST');
    expect(
      adapter.capturedOptions!.uri.toString(),
      'https://example.test/api/v1/change-password',
    );
    expect(
      adapter.capturedOptions!.headers['Authorization'],
      'Bearer ${'stored-session-token'}',
    );
    expect(find.text('Kata sandi berhasil diperbarui.'), findsOneWidget);
    expect(find.text('Profil Saya'), findsOneWidget);
    expect(find.text('Ubah Kata Sandi'), findsNothing);
    expect(deletedKeys, isEmpty);
    expect(writtenValues['auth_token'], 'rotated-session-token');
    final authState = container.read(authProvider);
    expect(authState, isA<AuthSuccess>());
    expect((authState as AuthSuccess).token, 'rotated-session-token');
  });
}
