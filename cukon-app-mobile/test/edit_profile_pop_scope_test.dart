import 'dart:convert';

import 'package:cukon_mobile/core/constants/api_endpoints.dart';
import 'package:cukon_mobile/core/network/dio_client.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:cukon_mobile/features/customer/presentation/screens/edit_profile_screen.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';

const _currentUser = <String, dynamic>{
  'id': 12,
  'name': 'Test Customer',
  'email': 'new@example.com',
  'phone': '628987654321',
  'role': 'customer',
};

const _profileUser = <String, dynamic>{
  ..._currentUser,
  'date_of_birth': '2007-11-07',
  'gender': 'female',
  'marital_status': 'single',
};

class _TestAuthNotifier extends AuthNotifier {
  _TestAuthNotifier({required this.user});

  final Map<String, dynamic> user;

  @override
  AuthState build() => AuthSuccess(token: 'test-token', user: user);
}

class _MockAdapter implements HttpClientAdapter {
  final Future<ResponseBody> Function(RequestOptions options) handler;

  _MockAdapter(this.handler);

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

ResponseBody _jsonResponse(Map<String, dynamic> body) {
  return ResponseBody.fromString(
    jsonEncode(body),
    200,
    headers: {
      Headers.contentTypeHeader: [Headers.jsonContentType],
    },
  );
}

Future<
  ({
    GlobalKey<NavigatorState> navigatorKey,
    Future<Map<String, dynamic>?> result,
  })
>
_pumpEditProfile(
  WidgetTester tester, {
  DioClient? client,
  Map<String, dynamic> authUser = _currentUser,
}) async {
  final resolvedClient =
      client ??
      DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
  if (client == null) {
    resolvedClient.dio.httpClientAdapter = _MockAdapter((options) async {
      expect(options.path.endsWith(ApiEndpoints.customerProfile), isTrue);
      return _jsonResponse({'success': true, 'data': _profileUser});
    });
  }

  final navigatorKey = GlobalKey<NavigatorState>();
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        authProvider.overrideWith(() => _TestAuthNotifier(user: authUser)),
        dioClientProvider.overrideWithValue(resolvedClient),
      ],
      child: MaterialApp(
        navigatorKey: navigatorKey,
        home: const Scaffold(body: Text('Customer Profile')),
      ),
    ),
  );

  final result = navigatorKey.currentState!.push<Map<String, dynamic>>(
    MaterialPageRoute(builder: (_) => const EditProfileScreen()),
  );
  await tester.pumpAndSettle();
  return (navigatorKey: navigatorKey, result: result);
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

  testWidgets(
    'system back pops EditProfileScreen and returns the current user map',
    (tester) async {
      final navigation = await _pumpEditProfile(tester);

      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();

      expect(await navigation.result, equals(_profileUser));
      expect(find.text('Customer Profile'), findsOneWidget);
    },
  );

  testWidgets(
    'AppBar back pops EditProfileScreen and returns the current user map',
    (tester) async {
      final navigation = await _pumpEditProfile(tester);

      await tester.tap(find.byIcon(Icons.arrow_back));
      await tester.pumpAndSettle();

      expect(await navigation.result, equals(_profileUser));
      expect(find.text('Customer Profile'), findsOneWidget);
    },
  );

  testWidgets('profile API pre-fills date, gender, and marital status', (
    tester,
  ) async {
    await _pumpEditProfile(tester);

    expect(find.text('07/11/2007'), findsOneWidget);
    expect(find.text('Perempuan'), findsOneWidget);
    expect(find.text('Belum Menikah'), findsOneWidget);
  });

  testWidgets(
    'cached Hub Auth fields remain pre-filled when response omits them',
    (tester) async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      client.dio.httpClientAdapter = _MockAdapter((_) async {
        return _jsonResponse({
          'success': true,
          'data': {'id': 12, 'name': 'Test Customer'},
        });
      });

      await _pumpEditProfile(
        tester,
        client: client,
        authUser: {
          ..._currentUser,
          'date_of_birth': '2007-11-07',
          'gender': 'female',
          'marital_status': 'single',
          'customer_profile': {
            'date_of_birth': '2000-01-19',
            'gender': 'male',
            'marital_status': null,
          },
        },
      );

      expect(find.text('07/11/2007'), findsOneWidget);
      expect(find.text('Perempuan'), findsOneWidget);
      expect(find.text('Belum Menikah'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets('profile API aliases and localized values map to dropdowns', (
    tester,
  ) async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    client.dio.httpClientAdapter = _MockAdapter((_) async {
      return _jsonResponse({
        'success': true,
        'data': {
          ..._currentUser,
          'dob': '07/11/2007',
          'gender': 'Perempuan',
          'marital_status': 'Belum menikah',
        },
      });
    });

    await _pumpEditProfile(tester, client: client);

    expect(find.text('07/11/2007'), findsOneWidget);
    expect(find.text('Perempuan'), findsOneWidget);
    expect(find.text('Belum Menikah'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('nested profile aliases are extracted and pre-filled', (
    tester,
  ) async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    client.dio.httpClientAdapter = _MockAdapter((_) async {
      return _jsonResponse({
        'success': true,
        'data': {
          'user': {
            ..._currentUser,
            'birth_date': '2007-11-07',
            'jenis_kelamin': 'female',
            'status_pernikahan': 'belum_menikah',
          },
        },
      });
    });

    await _pumpEditProfile(tester, client: client);

    expect(find.text('07/11/2007'), findsOneWidget);
    expect(find.text('Perempuan'), findsOneWidget);
    expect(find.text('Belum Menikah'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('null and unsupported demographic values do not crash', (
    tester,
  ) async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    client.dio.httpClientAdapter = _MockAdapter((_) async {
      return _jsonResponse({
        'success': true,
        'data': {
          ..._currentUser,
          'date_of_birth': null,
          'gender': 'unknown',
          'marital_status': null,
        },
      });
    });

    await _pumpEditProfile(tester, client: client);

    expect(find.text('Pilih Tanggal Lahir'), findsOneWidget);
    expect(find.text('Pilih Jenis Kelamin'), findsOneWidget);
    expect(find.text('Pilih Status Pernikahan'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('profile fetch failure shows an error and stays on edit screen', (
    tester,
  ) async {
    final client = DioClient(
      dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
      storage: const FlutterSecureStorage(),
    );
    client.dio.httpClientAdapter = _MockAdapter((_) async {
      return _jsonResponse({
        'success': false,
        'message': 'Profil tidak dapat dimuat.',
      });
    });

    await _pumpEditProfile(tester, client: client);

    expect(find.text('Edit Profil'), findsOneWidget);
    expect(
      find.text(
        'Profil Hub Auth tidak dapat diperbarui. Data tersimpan tetap ditampilkan.',
      ),
      findsOneWidget,
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'successful email request closes its dialog without controller exceptions',
    (tester) async {
      final client = DioClient(
        dio: Dio(BaseOptions(baseUrl: 'https://example.test')),
        storage: const FlutterSecureStorage(),
      );
      client.dio.httpClientAdapter = _MockAdapter((options) async {
        if (options.method == 'GET') {
          expect(options.path.endsWith(ApiEndpoints.customerProfile), isTrue);
          return _jsonResponse({'success': true, 'data': _profileUser});
        }
        expect(
          options.path.endsWith(ApiEndpoints.customerProfileEmailRequest),
          isTrue,
        );
        return _jsonResponse({
          'success': true,
          'message': 'Kode OTP telah dikirim.',
        });
      });

      await _pumpEditProfile(tester, client: client);
      for (var scroll = 0; scroll < 3; scroll++) {
        await tester.drag(find.byType(ListView), const Offset(0, -500));
        await tester.pumpAndSettle();
      }
      await tester.tap(find.widgetWithText(OutlinedButton, 'Ubah Email'));
      await tester.pumpAndSettle();

      await tester.enterText(
        find.widgetWithText(TextFormField, 'Email Baru'),
        'new@example.com',
      );
      await tester.enterText(
        find.widgetWithText(TextFormField, 'Password Saat Ini'),
        'current-password',
      );
      await tester.tap(find.widgetWithText(ElevatedButton, 'Kirim'));
      await tester.pumpAndSettle();

      expect(find.text('Verifikasi Perubahan Kontak'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
