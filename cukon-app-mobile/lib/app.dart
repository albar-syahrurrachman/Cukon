import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'shared/widgets/cukon_top_notification.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/domain/auth_state.dart';
import 'features/auth/presentation/auth_provider.dart';
import 'features/auth/presentation/screens/enforce_password_change_screen.dart';
import 'features/auth/presentation/screens/forgot_password_screen.dart';
import 'features/auth/presentation/screens/login_screen.dart';
import 'features/auth/presentation/screens/register_screen.dart';
import 'features/auth/presentation/screens/reset_password_screen.dart';
import 'features/auth/presentation/screens/reset_password_phone_screen.dart';
import 'features/auth/presentation/screens/splash_screen.dart';
import 'features/auth/presentation/screens/terms_conditions_screen.dart';
import 'features/auth/presentation/screens/otp_screen.dart';
import 'features/barber/presentation/screens/barber_active_order_screen.dart';
import 'features/barber/presentation/screens/barber_order_detail_screen.dart';
import 'features/barber/presentation/screens/barber_main_shell.dart';
import 'features/customer/presentation/screens/booking_location_screen.dart';
import 'features/customer/presentation/screens/booking_summary_screen.dart';
import 'features/customer/presentation/screens/customer_main_shell.dart';
import 'features/customer/presentation/screens/customer_order_detail_screen.dart';
import 'features/customer/presentation/screens/order_tracking_screen.dart';
import 'features/customer/presentation/screens/order_success_screen.dart';
import 'features/customer/presentation/screens/customer_loyalty_screen.dart';
import 'features/customer/presentation/screens/barber_detail_screen.dart';
import 'features/customer/presentation/screens/service_selection_screen.dart';
import 'features/membership/presentation/screens/cukon_club_screen.dart';
import 'features/notifications/presentation/screens/notification_screen.dart';
import 'features/notifications/presentation/providers/notification_provider.dart';
import 'services/fcm_service.dart';

class CukonApp extends ConsumerStatefulWidget {
  static final GlobalKey<NavigatorState> navigatorKey =
      GlobalKey<NavigatorState>();

  final GlobalKey<NavigatorState>? customNavigatorKey;

  const CukonApp({super.key, this.customNavigatorKey});

  @override
  ConsumerState<CukonApp> createState() => _CukonAppState();
}

class _CukonAppState extends ConsumerState<CukonApp>
    with WidgetsBindingObserver {
  GlobalKey<NavigatorState> get _navKey =>
      widget.customNavigatorKey ?? CukonApp.navigatorKey;

  Timer? _sessionHeartbeatTimer;

  void _updateHeartbeat(AuthState authState) {
    if (authState is AuthSuccess) {
      _sessionHeartbeatTimer ??= Timer.periodic(const Duration(seconds: 5), (
        _,
      ) {
        unawaited(ref.read(authProvider.notifier).fetchProfile());
      });
    } else {
      _sessionHeartbeatTimer?.cancel();
      _sessionHeartbeatTimer = null;
    }
  }

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    FcmService.onForegroundMessage = (message) {
      final title = message.notification?.title ?? message.data['title'] ?? 'Notifikasi CUKON';
      final body = message.notification?.body ?? message.data['body'] ?? '';
      final category = message.data['category'] ?? message.data['type'] ?? 'order';
      final orderId = message.data['order_id'];
      final actionUrl = message.data['action_url'] ?? (orderId != null ? '/orders/$orderId' : null);

      ref.read(notificationProvider.notifier).addNotificationFromPayload(
        title: title,
        message: body,
        category: category,
        actionUrl: actionUrl,
      );
      unawaited(ref.read(notificationProvider.notifier).fetchNotifications(silent: true));
    };

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (FcmService.hasPendingNotification) {
        FcmService.triggerPendingNavigation();
      }
    });
  }

  @override
  void dispose() {
    _sessionHeartbeatTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      final authState = ref.read(authProvider);
      if (authState is AuthSuccess) {
        unawaited(ref.read(authProvider.notifier).fetchProfile());
        unawaited(ref.read(notificationProvider.notifier).fetchNotifications(silent: true));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    _updateHeartbeat(authState);

    ref.listen<AuthState>(authProvider, (previous, next) {
      final enteredAuthenticatedState =
          next is AuthSuccess && previous is! AuthSuccess;
      final enteredPasswordChangeState =
          next is AuthRequiresPasswordChange &&
          previous is! AuthRequiresPasswordChange;

      if (enteredAuthenticatedState || enteredPasswordChangeState) {
        _navKey.currentState?.popUntil((route) => route.isFirst);
        if (FcmService.hasPendingNotification) {
          Future.delayed(const Duration(milliseconds: 500), () {
            FcmService.triggerPendingNavigation();
          });
        }
      } else if (previous is AuthSuccess && next is! AuthSuccess) {
        _navKey.currentState?.popUntil((route) => route.isFirst);
        if (next is AuthError && _navKey.currentContext != null) {
          CukonNotification.showError(
            _navKey.currentContext!,
            message: next.message,
          );
        }
      }
    });

    return MaterialApp(
      navigatorKey: _navKey,
      title: 'CUKON',
      debugShowCheckedModeBanner: false,
      builder: (context, child) {
        final mediaQuery = MediaQuery.of(context);
        return MediaQuery(
          data: mediaQuery.copyWith(
            textScaler: mediaQuery.textScaler.clamp(
              minScaleFactor: 0.85,
              maxScaleFactor: 1.25,
            ),
          ),
          child: child ?? const SizedBox.shrink(),
        );
      },
      theme: AppTheme.light,
      home: _buildHome(authState, ref),
      routes: {
        '/login': (_) => const LoginScreen(),
        '/register': (_) => const RegisterScreen(),
        '/terms': (_) => const TermsAndConditionsScreen(),
        '/otp': (context) => OtpScreen(
          phone: (ModalRoute.of(context)?.settings.arguments as String?) ?? '',
        ),
        '/forgot-password': (_) => const ForgotPasswordScreen(),
        '/reset-password': (context) => ResetPasswordScreen(
          email: (ModalRoute.of(context)?.settings.arguments as String?) ?? '',
        ),
        '/reset-password-phone-otp': (context) => ResetPasswordPhoneScreen(
          phone: (ModalRoute.of(context)?.settings.arguments as String?) ?? '',
        ),
        '/enforce-password': (_) => const EnforcePasswordChangeScreen(),
        '/select-services': (context) {
          final cat = ModalRoute.of(context)?.settings.arguments as String?;
          return ServiceSelectionScreen(initialCategory: cat);
        },
        '/booking-location': (_) => const BookingLocationScreen(),
        '/booking-summary': (_) => const BookingSummaryScreen(),
        '/order-success': (_) => const OrderSuccessScreen(),
        '/order-tracking': (_) => const OrderTrackingScreen(),
        '/barber-active-order': (_) => const BarberActiveOrderScreen(),
        '/barber-order-detail': (context) {
          final args =
              ModalRoute.of(context)?.settings.arguments
                  as Map<String, dynamic>? ??
              {};
          return BarberOrderDetailScreen(order: args);
        },
        '/customer-order-detail': (context) {
          final args =
              ModalRoute.of(context)?.settings.arguments
                  as Map<String, dynamic>? ??
              {};
          return CustomerOrderDetailScreen(order: args);
        },
        '/loyalty': (_) => const CustomerLoyaltyScreen(),
        '/barber-detail': (_) => const BarberDetailScreen(),
        '/cukon-club': (_) => const CukonClubScreen(),
        '/notifications': (_) => const NotificationScreen(),
      },
    );
  }

  Widget _buildHome(AuthState state, WidgetRef ref) {
    final Widget target = switch (state) {
      AuthLoading(isInitializing: true) => const SplashScreen(
        key: ValueKey('splash-screen'),
      ),
      AuthRequiresPasswordChange(email: final email) =>
        EnforcePasswordChangeScreen(
          key: const ValueKey('enforce-password-change-screen'),
          email: email,
        ),
      AuthSuccess(:final user) =>
        user['role'] == 'barber'
            ? const BarberMainShell(key: ValueKey('barber-main-shell'))
            : const CustomerMainShell(key: ValueKey('customer-main-shell')),
      _ => const LoginScreen(key: ValueKey('login-screen')),
    };

    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 500),
      switchInCurve: Curves.easeOut,
      switchOutCurve: Curves.easeIn,
      transitionBuilder: (child, animation) =>
          FadeTransition(opacity: animation, child: child),
      child: target,
    );
  }
}
