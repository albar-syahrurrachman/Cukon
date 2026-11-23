import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../../../core/constants/api_endpoints.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../domain/cukon_notification.dart';

class NotificationState {
  final List<NotificationItem> notifications;
  final bool isLoading;
  final String? error;

  const NotificationState({
    this.notifications = const [],
    this.isLoading = false,
    this.error,
  });

  int get unreadCount => notifications.where((n) => !n.isRead).length;

  NotificationState copyWith({
    List<NotificationItem>? notifications,
    bool? isLoading,
    String? error,
  }) {
    return NotificationState(
      notifications: notifications ?? this.notifications,
      isLoading: isLoading ?? this.isLoading,
      error: error,
    );
  }
}

class NotificationNotifier extends Notifier<NotificationState> {
  String _getReadIdsKey(String userId) {
    if (userId.isEmpty) return 'cukon_read_notification_ids_guest';
    return 'cukon_read_notification_ids_$userId';
  }

  String _getCurrentUserId() {
    final authState = ref.read(authProvider);
    if (authState is AuthSuccess) {
      return authState.user['id']?.toString() ?? '';
    }
    return '';
  }

  @override
  NotificationState build() {
    // Dengarkan perubahan sesi login/logout/ganti akun
    ref.listen<AuthState>(authProvider, (previous, next) {
      final prevId = previous is AuthSuccess ? previous.user['id']?.toString() : null;
      final nextId = next is AuthSuccess ? next.user['id']?.toString() : null;

      // Jika user berganti akun atau logout, reset state
      if (prevId != nextId) {
        state = const NotificationState();
        if (next is AuthSuccess) {
          Future.microtask(() => fetchNotifications());
        }
      }
    });

    Future.microtask(() => fetchNotifications());
    return const NotificationState();
  }

  Future<Set<String>> _getReadIds(String userId) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final list = prefs.getStringList(_getReadIdsKey(userId)) ?? [];
      return list.toSet();
    } catch (_) {
      return {};
    }
  }

  Future<void> _saveReadIds(String userId, Set<String> ids) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(_getReadIdsKey(userId), ids.toList());
    } catch (_) {}
  }

  void addNotificationFromPayload({
    required String title,
    required String message,
    String? category,
    String? actionUrl,
  }) {
    final newItem = NotificationItem(
      id: DateTime.now().millisecondsSinceEpoch,
      title: title,
      message: message,
      category: category ?? 'order',
      actionUrl: actionUrl,
      createdAt: DateTime.now(),
      isRead: false,
    );

    final fullText = '$title $message';
    final match = RegExp(r'#(\d+)').firstMatch(fullText);
    final orderNum = match?.group(1);
    final orderId = orderNum != null ? (int.tryParse(orderNum) ?? orderNum) : null;

    final isAssignmentStatus = title.contains('Ditugaskan') ||
        title.contains('Penugasan') ||
        title.contains('Pengganti') ||
        title.contains('Kapster');

    if (orderId != null && isAssignmentStatus) {
      final updatedList = state.notifications.where((n) {
        final nText = '${n.title} ${n.message}';
        final nMatch = RegExp(r'#(\d+)').firstMatch(nText);
        final nOrderNum = nMatch?.group(1);
        final nOrderId = nOrderNum != null ? (int.tryParse(nOrderNum) ?? nOrderNum) : null;

        if (nOrderId == orderId) {
          final nIsAssignment = n.title.contains('Ditugaskan') ||
              n.title.contains('Penugasan') ||
              n.title.contains('Pengganti') ||
              n.title.contains('Kapster');
          return !nIsAssignment;
        }
        return true;
      }).toList();

      state = state.copyWith(notifications: [newItem, ...updatedList]);
      return;
    }

    final exists = state.notifications.any((n) =>
        n.title == title &&
        n.message == message &&
        DateTime.now().difference(n.createdAt).inSeconds.abs() < 10);
    if (!exists) {
      state = state.copyWith(
        notifications: [newItem, ...state.notifications],
      );
    }
  }

  Future<void> fetchNotifications({bool silent = false}) async {
    if (!silent && state.notifications.isEmpty) {
      state = state.copyWith(isLoading: true, error: null);
    }

    try {
      final dioClient = ref.read(dioClientProvider);
      final authState = ref.read(authProvider);

      String role = 'customer';
      String userId = '';
      if (authState is AuthSuccess) {
        role = authState.user['role']?.toString().toLowerCase() ?? 'customer';
        userId = authState.user['id']?.toString() ?? '';
      }

      final endpoint = role == 'barber'
          ? '${ApiEndpoints.baseUrl}/barber/notifications'
          : '${ApiEndpoints.baseUrl}/customer/notifications';

      final response = await dioClient.dio.get(endpoint);
      final localReadIds = await _getReadIds(userId);

      if (response.statusCode == 200 && response.data != null) {
        final List<dynamic> data = response.data['data'] is List ? response.data['data'] : [];
        final items = data.map((json) {
          final notifMap = json is Map ? Map<String, dynamic>.from(json) : <String, dynamic>{};
          final idStr = notifMap['id']?.toString() ?? '0';

          // Status dibaca dari server khusus untuk user ini
          final serverIsRead = notifMap['is_read'] == true ||
              notifMap['is_read'] == 1 ||
              notifMap['is_read'] == '1';

          final isReadLocally = localReadIds.contains(idStr);
          final isRead = serverIsRead || isReadLocally;

          if (isRead) {
            localReadIds.add(idStr);
          }

          return NotificationItem.fromJson(notifMap, isRead: isRead);
        }).toList();

        await _saveReadIds(userId, localReadIds);

        // Smart Deduplication: Saring duplikasi notifikasi penugasan order yang sama agar tampilan bersih & rapi
        final seenOrderStages = <String>{};
        final deduplicatedItems = <NotificationItem>[];

        for (final item in items) {
          final fullText = '${item.title} ${item.message}';
          final match = RegExp(r'#(\d+)').firstMatch(fullText);
          final orderNum = match?.group(1);

          if (orderNum != null) {
            final isAssignmentStatus = item.title.contains('Ditugaskan') ||
                item.title.contains('Penugasan') ||
                item.title.contains('Pengganti') ||
                item.title.contains('Kapster');

            if (isAssignmentStatus) {
              final stageKey = 'order_${int.tryParse(orderNum) ?? orderNum}_assignment';
              if (seenOrderStages.contains(stageKey)) {
                continue; // Lewati status penugasan lama untuk order ini!
              }
              seenOrderStages.add(stageKey);
            }
          }

          deduplicatedItems.add(item);
        }

        state = state.copyWith(
          notifications: deduplicatedItems,
          isLoading: false,
        );
      } else {
        state = state.copyWith(isLoading: false);
      }
    } catch (e) {
      debugPrint('fetchNotifications error: $e');
      if (!silent) {
        state = state.copyWith(isLoading: false, error: e.toString());
      } else {
        state = state.copyWith(isLoading: false);
      }
    }
  }

  Future<void> markAllAsRead() async {
    final userId = _getCurrentUserId();
    final readIds = await _getReadIds(userId);
    for (final n in state.notifications) {
      readIds.add(n.id.toString());
    }
    await _saveReadIds(userId, readIds);

    final updated = state.notifications.map((n) => n.copyWith(isRead: true)).toList();
    state = state.copyWith(notifications: updated);

    // Sync ke server backend untuk user ini
    try {
      final dioClient = ref.read(dioClientProvider);
      await dioClient.dio.post('${ApiEndpoints.baseUrl}/notifications/mark-all-read');
    } catch (e) {
      debugPrint('markAllAsRead server sync error: $e');
    }
  }

  Future<void> markAsRead(int id) async {
    final userId = _getCurrentUserId();
    final readIds = await _getReadIds(userId);
    readIds.add(id.toString());
    await _saveReadIds(userId, readIds);

    final updated = state.notifications.map((n) {
      if (n.id == id) {
        return n.copyWith(isRead: true);
      }
      return n;
    }).toList();
    state = state.copyWith(notifications: updated);

    // Sync ke server backend untuk user ini
    try {
      final dioClient = ref.read(dioClientProvider);
      await dioClient.dio.post('${ApiEndpoints.baseUrl}/notifications/$id/read');
    } catch (e) {
      debugPrint('markAsRead server sync error: $e');
    }
  }
}

final notificationProvider = NotifierProvider<NotificationNotifier, NotificationState>(
  NotificationNotifier.new,
);
