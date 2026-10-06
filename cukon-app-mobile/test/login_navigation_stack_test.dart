import 'package:cukon_mobile/app.dart';
import 'package:cukon_mobile/features/auth/domain/auth_state.dart';
import 'package:cukon_mobile/features/auth/presentation/auth_provider.dart';
import 'package:cukon_mobile/features/auth/presentation/screens/login_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class TestAuthNotifier extends AuthNotifier {
  final AuthState _initial;
  TestAuthNotifier([this._initial = const AuthInitial()]);

  @override
  AuthState build() => _initial;

  void emit(AuthState newState) {
    state = newState;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('LoginScreen navigation stack tests', () {
    testWidgets('LoginScreen pops pushed route when AuthSuccess is emitted', (
      tester,
    ) async {
      final notifier = TestAuthNotifier(const AuthInitial());

      await tester.pumpWidget(
        ProviderScope(
          overrides: [authProvider.overrideWith(() => notifier)],
          child: MaterialApp(
            home: const Scaffold(body: Text('RootHomeScreen')),
            routes: {'/login': (_) => const LoginScreen()},
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('RootHomeScreen'), findsOneWidget);
      expect(find.text('Masuk ke akun Anda'), findsNothing);

      // Push /login onto the navigator stack
      final navContext = tester.element(find.text('RootHomeScreen'));
      Navigator.of(navContext).pushNamed('/login');
      await tester.pumpAndSettle();

      // Verify LoginScreen is now on top
      expect(find.text('Masuk ke akun Anda'), findsOneWidget);

      // Emit AuthSuccess
      notifier.emit(
        const AuthSuccess(
          token: 'test-token',
          user: {'id': 1, 'name': 'John Doe', 'role': 'customer'},
        ),
      );
      await tester.pumpAndSettle();

      // Verify the pushed /login screen was popped and RootHomeScreen is visible again
      expect(find.text('Masuk ke akun Anda'), findsNothing);
      expect(find.text('RootHomeScreen'), findsOneWidget);
    });

    testWidgets(
      'LoginScreen pops pushed route when AuthRequiresPasswordChange is emitted',
      (tester) async {
        final notifier = TestAuthNotifier(const AuthInitial());

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: MaterialApp(
              home: const Scaffold(body: Text('RootHomeScreen')),
              routes: {'/login': (_) => const LoginScreen()},
            ),
          ),
        );
        await tester.pumpAndSettle();

        // Push /login onto stack
        final navContext = tester.element(find.text('RootHomeScreen'));
        Navigator.of(navContext).pushNamed('/login');
        await tester.pumpAndSettle();

        expect(find.text('Masuk ke akun Anda'), findsOneWidget);

        // Emit AuthRequiresPasswordChange
        notifier.emit(const AuthRequiresPasswordChange('user@cukon.com'));
        await tester.pumpAndSettle();

        // Verify pushed /login was popped
        expect(find.text('Masuk ke akun Anda'), findsNothing);
        expect(find.text('RootHomeScreen'), findsOneWidget);
      },
    );

    testWidgets(
      'LoginScreen does not error when AuthSuccess is emitted while at root',
      (tester) async {
        final notifier = TestAuthNotifier(const AuthInitial());

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: const MaterialApp(home: LoginScreen()),
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Masuk ke akun Anda'), findsOneWidget);

        // Emit AuthSuccess while LoginScreen is the only route
        notifier.emit(
          const AuthSuccess(
            token: 'test-token',
            user: {'id': 1, 'name': 'John Doe', 'role': 'customer'},
          ),
        );
        await tester.pumpAndSettle();

        // Should not crash and route is still intact (or handled by root builder)
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'LoginScreen shows error dialog on AuthError and stays on screen',
      (tester) async {
        final notifier = TestAuthNotifier(const AuthInitial());

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: const MaterialApp(home: LoginScreen()),
          ),
        );
        await tester.pumpAndSettle();

        notifier.emit(const AuthError('Password salah!'));
        await tester.pumpAndSettle();

        expect(find.text('Login Gagal'), findsOneWidget);
        expect(find.text('Password salah!'), findsOneWidget);

        // Dismiss dialog
        await tester.tap(find.text('OK'));
        await tester.pumpAndSettle();

        expect(find.text('Login Gagal'), findsNothing);
        expect(find.text('Masuk ke akun Anda'), findsOneWidget);
      },
    );
  });

  group('CukonApp root navigator stack clearing tests', () {
    testWidgets('CukonApp always opens customer shell regardless of API role', (
      tester,
    ) async {
      final notifier = TestAuthNotifier(
        const AuthSuccess(
          token: 'employee-token',
          user: {'id': 7, 'name': 'Employee', 'role': 'barber'},
        ),
      );
      final navKey = GlobalKey<NavigatorState>();

      await tester.pumpWidget(
        ProviderScope(
          overrides: [authProvider.overrideWith(() => notifier)],
          child: CukonApp(customNavigatorKey: navKey),
        ),
      );
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 500));

      expect(find.text('Beranda'), findsOneWidget);
      expect(find.text('Riwayat'), findsOneWidget);
      expect(find.text('Profil'), findsOneWidget);
      expect(find.text('Dispatch'), findsNothing);
      expect(tester.takeException(), isNull);
    });

    testWidgets(
      'CukonApp keeps pushed routes when an authenticated user profile is updated',
      (tester) async {
        final notifier = TestAuthNotifier(
          const AuthSuccess(
            token: 'token-xyz',
            user: {'id': 1, 'name': 'Pelanggan', 'role': 'customer'},
          ),
        );
        final navKey = GlobalKey<NavigatorState>();

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: CukonApp(customNavigatorKey: navKey),
          ),
        );
        await tester.pump();

        navKey.currentState!.push(
          MaterialPageRoute<void>(
            builder: (_) =>
                const Scaffold(body: Text('Edit Profile Test Route')),
          ),
        );
        await tester.pumpAndSettle();
        expect(find.text('Edit Profile Test Route'), findsOneWidget);

        notifier.emit(
          const AuthSuccess(
            token: 'token-xyz',
            user: {
              'id': 1,
              'name': 'Pelanggan Diperbarui',
              'role': 'customer',
              'date_of_birth': '2007-11-07',
              'gender': 'female',
              'marital_status': 'single',
            },
          ),
        );
        await tester.pumpAndSettle();
        expect(find.text('Edit Profile Test Route'), findsOneWidget);
      },
    );

    testWidgets(
      'CukonApp pops pushed routes to roleShell when AuthSuccess is emitted',
      (tester) async {
        final notifier = TestAuthNotifier(const AuthInitial());
        final navKey = GlobalKey<NavigatorState>();

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: CukonApp(customNavigatorKey: navKey),
          ),
        );
        await tester.pumpAndSettle();

        // Initially at LoginScreen (home)
        expect(find.text('Masuk ke akun Anda'), findsOneWidget);

        // Push a sub-route on top (e.g. /forgot-password)
        navKey.currentState!.pushNamed('/forgot-password');
        await tester.pumpAndSettle();

        expect(find.text('Lupa Password'), findsOneWidget);

        // User auth succeeds (customer)
        notifier.emit(
          const AuthSuccess(
            token: 'test-token-abc',
            user: {'id': 10, 'name': 'Pelanggan', 'role': 'customer'},
          ),
        );
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));

        // Pushed /forgot-password route is popped, root shell is displayed
        expect(find.text('Lupa Password'), findsNothing);
        expect(find.text('Beranda'), findsOneWidget);
        expect(find.text('Profil'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'CukonApp pops pushed routes to EnforcePasswordChangeScreen when AuthRequiresPasswordChange emitted',
      (tester) async {
        final notifier = TestAuthNotifier(const AuthInitial());
        final navKey = GlobalKey<NavigatorState>();

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: CukonApp(customNavigatorKey: navKey),
          ),
        );
        await tester.pumpAndSettle();

        // Push /forgot-password
        navKey.currentState!.pushNamed('/forgot-password');
        await tester.pumpAndSettle();

        expect(find.text('Lupa Password'), findsOneWidget);

        // Auth requires password change
        notifier.emit(const AuthRequiresPasswordChange('barber@cukon.com'));
        await tester.pumpAndSettle();

        // Pushed route should be popped and EnforcePasswordChangeScreen visible
        expect(find.text('Lupa Password'), findsNothing);
        expect(find.text('Ganti Password Wajib'), findsWidgets);
      },
    );

    testWidgets(
      'CukonApp pops pushed routes when user logs out (AuthSuccess -> AuthInitial)',
      (tester) async {
        final notifier = TestAuthNotifier(
          const AuthSuccess(
            token: 'token-xyz',
            user: {'id': 1, 'name': 'Pelanggan', 'role': 'customer'},
          ),
        );
        final navKey = GlobalKey<NavigatorState>();

        await tester.pumpWidget(
          ProviderScope(
            overrides: [authProvider.overrideWith(() => notifier)],
            child: CukonApp(customNavigatorKey: navKey),
          ),
        );
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));

        // Customer shell is active, push another route (e.g. /forgot-password)
        navKey.currentState!.pushNamed('/forgot-password');
        await tester.pumpAndSettle();

        expect(find.text('Lupa Password'), findsOneWidget);

        // Logout
        notifier.emit(const AuthInitial());
        await tester.pumpAndSettle();

        // Pushed route is cleared, LoginScreen is now visible at root
        expect(find.text('Lupa Password'), findsNothing);
        expect(find.text('Masuk ke akun Anda'), findsOneWidget);
      },
    );
  });
}
