import 'dart:async';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:permission_handler/permission_handler.dart';

import '../../../../core/constants/api_endpoints.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../barber_dispatch_provider.dart';

class LocationNotifier extends Notifier<void> {
  StreamSubscription<Position>? _positionStream;
  Timer? _timer;
  Position? _lastPosition;

  @override
  void build() {
    ref.onDispose(_stopTracking);

    ref.listen(barberDispatchProvider, (previous, next) {
      if (next.isOnline || next.activeOrderId != null) {
        _startTracking();
      } else {
        _stopTracking();
      }
    });

    ref.listen(authProvider, (previous, next) {
      if (next is! AuthSuccess) {
        _stopTracking();
      }
    });

    final dispatchState = ref.read(barberDispatchProvider);
    if (dispatchState.isOnline || dispatchState.activeOrderId != null) {
      _startTracking();
    }
  }

  Future<void> _startTracking() async {
    if (_positionStream != null) return;

    var status = await Permission.location.request();
    if (status.isGranted) {
      _positionStream =
          Geolocator.getPositionStream(
            locationSettings: const LocationSettings(
              accuracy: LocationAccuracy.high,
              distanceFilter: 10,
            ),
          ).listen((Position position) {
            _lastPosition = position;
          });

      _timer = Timer.periodic(const Duration(seconds: 10), (timer) {
        if (_lastPosition != null) {
          _sendLocation(_lastPosition!);
        }
      });
    }
  }

  void _stopTracking() {
    _positionStream?.cancel();
    _positionStream = null;
    _timer?.cancel();
    _timer = null;
  }

  Future<void> _sendLocation(Position position) async {
    final dispatchState = ref.read(barberDispatchProvider);
    final dio = ref.read(dioClientProvider).dio;

    try {
      if (dispatchState.activeOrderId != null) {
        await dio.post(
          ApiEndpoints.barberOrderLocation(dispatchState.activeOrderId!),
          data: {'lat': position.latitude, 'lng': position.longitude},
        );
      } else if (dispatchState.isOnline) {
        await dio.post(
          ApiEndpoints.barberLocationSync,
          data: {'lat': position.latitude, 'lng': position.longitude},
        );
      }
    } catch (e) {
      // Ignore errors for silent background tracking
    }
  }
}

final locationProvider = NotifierProvider<LocationNotifier, void>(() {
  return LocationNotifier();
});
