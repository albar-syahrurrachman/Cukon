import 'dart:convert';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../app.dart';
import '../core/constants/api_endpoints.dart';

const FirebaseOptions cukonFirebaseOptions = FirebaseOptions(
  apiKey: 'AIzaSyALt5ZzbmSzOnZxM9FQ94YyKsqD9w5ZamA',
  appId: '1:905166713578:android:c3af20c624817235fc9d93',
  messagingSenderId: '905166713578',
  projectId: 'cukon-b3d18',
  storageBucket: 'cukon-b3d18.firebasestorage.app',
);

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp(options: cukonFirebaseOptions);
    }
    debugPrint('FCM background message: ${message.messageId}');
  } catch (e) {
    debugPrint('FCM background handler error: $e');
  }
}

class FcmService {
  FcmService._();
  static final FcmService instance = FcmService._();

  FirebaseMessaging get _messaging => FirebaseMessaging.instance;
  final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  static final Int64List _vibrationPattern =
      Int64List.fromList([0, 300, 200, 300]);

  static final AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'cukon_notifications',
    'Notifikasi CUKON',
    description: 'Pusat notifikasi resmi aplikasi CUKON',
    importance: Importance.max,
    playSound: true,
    enableVibration: true,
    vibrationPattern: _vibrationPattern,
    showBadge: true,
  );

  static bool hasPendingNotification = false;
  static bool _isNavigating = false;
  static void Function(RemoteMessage message)? onForegroundMessage;

  static void navigateToNotifications() {
    hasPendingNotification = true;
    _attemptPendingNavigation();
  }

  static void triggerPendingNavigation() {
    _attemptPendingNavigation();
  }

  static void _attemptPendingNavigation({int attempt = 0}) {
    if (!hasPendingNotification || _isNavigating) return;

    final nav = CukonApp.navigatorKey.currentState;
    if (nav != null && nav.mounted) {
      _isNavigating = true;
      hasPendingNotification = false;

      // Navigasi ke /notifications dengan menjaga root route agar tombol kembali tetap utuh
      try {
        nav.pushNamedAndRemoveUntil(
          '/notifications',
          (route) => route.isFirst,
        );
      } catch (e) {
        debugPrint('Error navigating to /notifications: $e');
        nav.pushNamed('/notifications');
      } finally {
        Future.delayed(const Duration(milliseconds: 600), () {
          _isNavigating = false;
        });
      }
    } else if (attempt < 15) {
      // Retry setiap 200ms hingga 3 detik agar menangkap cold-boot / splash screen lifecycle
      Future.delayed(const Duration(milliseconds: 200), () {
        _attemptPendingNavigation(attempt: attempt + 1);
      });
    }
  }

  static Future<void> cancelOrderNotification(dynamic orderId) async {
    try {
      if (orderId == null) return;
      final idStr = orderId.toString().replaceAll(RegExp(r'\D'), '');
      final intId = int.tryParse(idStr);
      if (intId != null) {
        final modId = intId % 100000;
        await instance._localNotifications.cancel(id: modId, tag: 'order_$intId');
        await instance._localNotifications.cancel(id: modId);
        await instance._localNotifications.cancel(id: intId, tag: 'order_$intId');
        await instance._localNotifications.cancel(id: intId);
      }
    } catch (e) {
      debugPrint('Error cancelling notification: $e');
    }
  }

  bool _initialized = false;

  Future<void> initialize() async {
    if (_initialized) {
      await syncCurrentToken();
      return;
    }

    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp(options: cukonFirebaseOptions);
      }

      FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

      // Request notification permissions
      final settings = await _messaging.requestPermission(
        alert: true,
        announcement: false,
        badge: true,
        carPlay: false,
        criticalAlert: true,
        provisional: false,
        sound: true,
      );

      debugPrint('FCM permission status: ${settings.authorizationStatus}');

      // Setup Local Notifications for foreground heads-up display
      const initializationSettingsAndroid =
          AndroidInitializationSettings('@mipmap/ic_launcher');
      const initializationSettingsDarwin = DarwinInitializationSettings(
        requestAlertPermission: true,
        requestBadgePermission: true,
        requestSoundPermission: true,
      );
      const initializationSettings = InitializationSettings(
        android: initializationSettingsAndroid,
        iOS: initializationSettingsDarwin,
      );

      await _localNotifications.initialize(
        settings: initializationSettings,
        onDidReceiveNotificationResponse: (response) {
          debugPrint('Notification clicked payload: ${response.payload}');
          navigateToNotifications();
        },
      );

      // Create Android Notification Channel and request Android 13+ permission
      final androidImplementation = _localNotifications
          .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();
      if (androidImplementation != null) {
        await androidImplementation.requestNotificationsPermission();
        await androidImplementation.createNotificationChannel(_channel);
      }

      // Enable foreground notification presentation options for iOS
      await _messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      // Listen for foreground FCM messages
      FirebaseMessaging.onMessage.listen((RemoteMessage message) {
        debugPrint('FCM foreground message received: ${message.notification?.title}');
        try {
          onForegroundMessage?.call(message);
        } catch (e) {
          debugPrint('Error invoking onForegroundMessage callback: $e');
        }
        final notification = message.notification;
        final titleText =
            notification?.title ?? message.data['title']?.toString();
        final bodyText =
            notification?.body ??
            message.data['body']?.toString() ??
            message.data['message']?.toString();
        if (titleText != null || bodyText != null) {
          final safeTitle = titleText ?? 'CUKON';
          final safeBody = bodyText ?? '';

          // Ekstrak order_id atau notification_id untuk replacement tag agar notifikasi tidak dobel/menumpuk
          final orderMatch = RegExp(r'#(\d+)').firstMatch('$safeTitle $safeBody');
          final orderIdStr = message.data['order_id']?.toString() ?? orderMatch?.group(1);
          final orderIdInt = orderIdStr != null ? int.tryParse(orderIdStr) : null;
          final broadcastIdStr = message.data['notification_id']?.toString();
          final broadcastIdInt = broadcastIdStr != null ? int.tryParse(broadcastIdStr) : null;

          final int notifId;
          final String? notifTag;
          if (orderIdInt != null) {
            notifId = orderIdInt % 100000;
            notifTag = 'order_$orderIdInt';
          } else if (broadcastIdInt != null) {
            notifId = 100000 + (broadcastIdInt % 100000);
            notifTag = 'notif_$broadcastIdInt';
          } else {
            notifId = (safeTitle.hashCode ^ safeBody.hashCode) & 0x7FFFFFFF;
            notifTag = 'msg_$notifId';
          }

          final bigTextStyle = BigTextStyleInformation(
            safeBody,
            htmlFormatBigText: true,
            contentTitle: safeTitle,
            htmlFormatContentTitle: true,
            summaryText: 'CUKON',
            htmlFormatSummaryText: true,
          );

          _localNotifications.show(
            id: notifId,
            title: safeTitle,
            body: safeBody,
            notificationDetails: NotificationDetails(
              android: AndroidNotificationDetails(
                _channel.id,
                _channel.name,
                channelDescription: _channel.description,
                importance: Importance.max,
                priority: Priority.max,
                icon: '@mipmap/ic_launcher',
                styleInformation: bigTextStyle,
                tag: notifTag,
                enableVibration: true,
                vibrationPattern: _vibrationPattern,
                playSound: true,
                channelShowBadge: true,
                category: AndroidNotificationCategory.message,
                visibility: NotificationVisibility.public,
                audioAttributesUsage: AudioAttributesUsage.notificationRingtone,
              ),
              iOS: const DarwinNotificationDetails(
                presentAlert: true,
                presentBadge: true,
                presentSound: true,
              ),
            ),
            payload: jsonEncode(message.data),
          );
        }
      });

      // Handle user tapping notification when app is in background
      FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
        debugPrint('FCM onMessageOpenedApp: ${message.messageId}');
        navigateToNotifications();
      });

      // Handle user tapping notification when app was terminated
      final initialMessage = await _messaging.getInitialMessage();
      if (initialMessage != null) {
        debugPrint('FCM getInitialMessage: ${initialMessage.messageId}');
        navigateToNotifications();
      }

      final localLaunchDetails =
          await _localNotifications.getNotificationAppLaunchDetails();
      if (localLaunchDetails?.didNotificationLaunchApp ?? false) {
        debugPrint('LocalNotification didNotificationLaunchApp: true');
        navigateToNotifications();
      }

      // Get FCM Token and sync with backend
      // ignore: deprecated_member_use
      final token = await _messaging.getToken();
      if (token != null) {
        debugPrint('FCM Device Token: $token');
        await syncTokenWithBackend(token);
      }

      // Listen for token refresh
      // ignore: deprecated_member_use
      _messaging.onTokenRefresh.listen((newToken) {
        debugPrint('FCM Token refreshed: $newToken');
        syncTokenWithBackend(newToken);
      });

      _initialized = true;
    } catch (e, st) {
      debugPrint('FcmService initialize error: $e');
      debugPrintStack(stackTrace: st);
    }
  }

  Future<void> syncCurrentToken() async {
    try {
      // ignore: deprecated_member_use
      final token = await _messaging.getToken();
      if (token != null) {
        debugPrint('FCM Device Token (sync): $token');
        await syncTokenWithBackend(token);
      }
    } catch (e) {
      debugPrint('FCM syncCurrentToken error: $e');
    }
  }

  Future<void> syncTokenWithBackend(String token) async {
    try {
      const storage = FlutterSecureStorage(
        // ignore: deprecated_member_use
        aOptions: AndroidOptions(encryptedSharedPreferences: true),
      );
      final authToken = await storage.read(key: 'auth_token');
      if (authToken == null || authToken.isEmpty) {
        debugPrint('FCM token not synced yet (user not logged in)');
        return;
      }

      final endpoint = '${ApiEndpoints.baseUrl}/fcm-token';

      final dio = Dio(BaseOptions(
        headers: {
          'Authorization': 'Bearer $authToken',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
      ));

      final response = await dio.post(endpoint, data: {'fcm_token': token});
      debugPrint('FCM token synced to backend [$endpoint]: ${response.statusCode}');
    } catch (e) {
      debugPrint('FCM token sync error: $e');
    }
  }
}
