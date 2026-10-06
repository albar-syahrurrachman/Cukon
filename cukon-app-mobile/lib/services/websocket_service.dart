import 'dart:developer' as developer;

import 'package:dio/dio.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';

import '../core/constants/api_endpoints.dart';

class WebSocketService {
  PusherChannelsFlutter? _pusher;
  bool _connected = false;
  final Map<String, PusherChannel> _channels = {};

  /// Reflects the live Pusher connection state via [onConnectionStateChange].
  /// NOT set optimistically after [connect()] — only the callback is authoritative.
  bool get isConnected => _connected;

  Future<void> connect({
    required String token,
    String appKey = 'reverb-dev-key',
    String cluster = 'mt1',
    bool useTls = false,
  }) async {
    try {
      _pusher = PusherChannelsFlutter.getInstance();

      // Derive the broadcasting auth URL from ApiEndpoints.baseUrl so both
      // the WS handshake (native layer) and the HTTP auth call resolve to the
      // same server — no more hardcoded IP differences between callers.
      final authUrl =
          '${ApiEndpoints.baseUrl.replaceFirst(RegExp(r'/api/v1$'), '')}/broadcasting/auth';

      await _pusher!.init(
        apiKey: appKey,
        cluster: cluster,
        useTLS: useTls,
        onAuthorizer:
            (String channelName, String socketId, dynamic options) async {
              try {
                developer.log(
                  'WS auth → $authUrl (channel=$channelName socket=$socketId)',
                  name: 'WebSocketService',
                );
                final dio = Dio();
                final response = await dio.post(
                  authUrl,
                  data: {'socket_id': socketId, 'channel_name': channelName},
                  options: Options(
                    headers: {
                      'Authorization': 'Bearer $token',
                      'Accept': 'application/json',
                    },
                  ),
                );
                return response.data;
              } catch (e) {
                developer.log(
                  'WS auth failed for channel=$channelName: $e',
                  name: 'WebSocketService',
                  level: 900,
                );
                throw Exception('WS auth failed: $e');
              }
            },
        onConnectionStateChange: (currentState, previousState) {
          developer.log(
            'WS state: $previousState → $currentState',
            name: 'WebSocketService',
          );
          // Only the callback is authoritative — never set _connected optimistically.
          _connected = currentState == 'CONNECTED';
        },
        onError: (message, code, error) {
          developer.log(
            'WS error: $message (code=$code) $error',
            name: 'WebSocketService',
            level: 900,
          );
        },
        onSubscriptionError: (message, error) {
          developer.log(
            'WS subscription error: $message $error',
            name: 'WebSocketService',
            level: 900,
          );
        },
      );

      await _pusher!.connect();
      // Note: _connected is set by onConnectionStateChange, not here.
    } catch (e) {
      developer.log(
        'WS connect failed: $e',
        name: 'WebSocketService',
        level: 900,
      );
      _connected = false;
    }
  }

  Future<void> listenOrder(int orderId, Function(dynamic) callback) {
    return _subscribeAndListen(
      'private-order.$orderId',
      '.OrderStatusUpdated',
      callback,
    );
  }

  Future<void> listenBarberLocation(int orderId, Function(dynamic) callback) {
    return _subscribeAndListen(
      'private-order.$orderId',
      '.BarberLocationUpdated',
      callback,
    );
  }

  Future<void> listenBarber(int barberId, Function(dynamic) callback) {
    return _subscribeAndListen(
      'private-barber.$barberId',
      '.OrderCreated',
      callback,
    );
  }

  Future<void> _subscribeAndListen(
    String channelName,
    String event,
    Function(dynamic) callback,
  ) async {
    if (_pusher == null) return;

    try {
      final channel = await _pusher!.subscribe(
        channelName: channelName,
        onEvent: (PusherEvent eventData) {
          if (eventData.eventName == event) {
            callback(eventData.data);
          }
        },
      );
      _channels[channelName] = channel;
      developer.log(
        'WS subscribed to $channelName (event=$event)',
        name: 'WebSocketService',
      );
    } catch (e) {
      developer.log(
        'WS subscribe error for $channelName: $e',
        name: 'WebSocketService',
        level: 900,
      );
    }
  }

  void leaveOrder(int orderId) {
    _leaveChannel('private-order.$orderId');
  }

  void leaveBarber(int barberId) {
    _leaveChannel('private-barber.$barberId');
  }

  void _leaveChannel(String channelName) {
    final channel = _channels.remove(channelName);
    channel?.unsubscribe();
  }

  void disconnect() {
    for (final channel in _channels.values) {
      channel.unsubscribe();
    }
    _channels.clear();
    _pusher?.disconnect();
    _pusher = null;
    _connected = false;
  }
}
