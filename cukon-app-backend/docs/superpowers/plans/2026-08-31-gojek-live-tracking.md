# Gojek-like Real-Time Tracking & Dispatch Plan

**Goal:** Transform CUKON into a Gojek-style platform with live map tracking, real-time Reverb websockets, and Redis geospatial radius dispatch, without breaking the existing wallet/SOP escrow mechanics.

**Architecture:** 
Backend shifts from global blast dispatch to Redis Geospatial (GEOSEARCH) for radius limits. MySQL bottlenecks during GPS pings are removed in favor of Redis. Mobile drops the dummy mocks and implements actual pusher_channels_flutter for Reverb, and lutter_map with geolocator for live tracking.

## Global Constraints
- Backend: Do not break existing Wallet escrow and Checklist SOP in controllers.
- Mobile: Stick to existing Riverpod structure. 

---

### Task 1: Backend - Redis Geospatial & Idle Tracking
**Files:**
- Modify: pp/Http/Controllers/Api/Barber/BarberLocationController.php (Create this for idle sync)
- Modify: outes/api.php
- Modify: pp/Http/Controllers/Api/Barber/OrderController.php

- [ ] **Step 1:** Create POST /api/barber/location/sync endpoint that takes lat and lng.
- [ ] **Step 2:** In the endpoint, do Redis::geoadd('barbers:locations', , , ).
- [ ] **Step 3:** In OrderController@updateLocation, remove the UPDATE barber_profiles DB query to prevent I/O bottleneck. Keep the BarberLocationUpdated::dispatch broadcast. Add the geoadd update to keep Redis fresh.

### Task 2: Backend - Radius-Based Dispatch Refactor
**Files:**
- Modify: pp/Services/DispatchService.php

- [ ] **Step 1:** Modify getOnlineBarbers() or where dispatchOrder queries Redis. Instead of smembers, use geosearch('barbers:locations', new \Predis\Command\Argument\Geospatial\ByRadius(, , 10, 'km')) (or Laravel Redis facade equivalent Redis::georadius).
- [ ] **Step 2:** Ensure it only blasts OrderCreated to barbers within a 10km radius.

### Task 3: Mobile - Real WebSockets & Dependencies
**Files:**
- Modify: cukon-mobile/pubspec.yaml
- Modify: cukon-mobile/lib/services/websocket_service.dart

- [ ] **Step 1:** Add lutter_map, latlong2, geolocator, permission_handler to pubspec.
- [ ] **Step 2:** Rewrite websocket_service.dart. Remove mock dummy classes. Initialize PusherChannelsFlutter with Reverb credentials.

### Task 4: Mobile - Barber Geolocation Broadcast
**Files:**
- Modify: cukon-mobile/lib/features/barber/presentation/providers/location_provider.dart (or create new)

- [ ] **Step 1:** Request GPS permissions using permission_handler / geolocator.
- [ ] **Step 2:** When online (idle), use Geolocator.getPositionStream() to send lat/lng to /api/barber/location/sync every 10 seconds.
- [ ] **Step 3:** When on active order, send to the existing /api/barber/orders/{id}/location endpoint to broadcast to customer.

### Task 5: Mobile - Customer Live Map Tracking
**Files:**
- Modify: cukon-mobile/lib/features/customer/presentation/screens/order_tracking_screen.dart

- [ ] **Step 1:** Replace text timeline with a FlutterMap.
- [ ] **Step 2:** Listen to private-order.{id} via websocket_service.dart.
- [ ] **Step 3:** Update the Marker position dynamically when BarberLocationUpdated event is received.

