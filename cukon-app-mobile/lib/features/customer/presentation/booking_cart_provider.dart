import 'package:flutter_riverpod/flutter_riverpod.dart';

class BookingCartState {
  final Set<int> selectedServiceIds;
  final Map<int, int> productQuantities;

  const BookingCartState({
    this.selectedServiceIds = const {},
    this.productQuantities = const {},
  });

  bool get isEmpty => selectedServiceIds.isEmpty;

  int get serviceCount => selectedServiceIds.length;

  int get productCount => productQuantities.values.fold(0, (sum, q) => sum + q);

  int get totalItemCount => serviceCount + productCount;

  BookingCartState copyWith({
    Set<int>? selectedServiceIds,
    Map<int, int>? productQuantities,
  }) {
    return BookingCartState(
      selectedServiceIds: selectedServiceIds ?? this.selectedServiceIds,
      productQuantities: productQuantities ?? this.productQuantities,
    );
  }
}

class BookingCartNotifier extends Notifier<BookingCartState> {
  @override
  BookingCartState build() {
    return const BookingCartState();
  }

  void toggleService(int serviceId) {
    final ids = Set<int>.from(state.selectedServiceIds);
    if (ids.contains(serviceId)) {
      ids.remove(serviceId);
    } else {
      ids.add(serviceId);
    }
    state = state.copyWith(selectedServiceIds: ids);
  }

  bool isServiceSelected(int serviceId) {
    return state.selectedServiceIds.contains(serviceId);
  }

  void addProduct(int productId) {
    final qty = Map<int, int>.from(state.productQuantities);
    qty[productId] = (qty[productId] ?? 0) + 1;
    state = state.copyWith(productQuantities: qty);
  }

  void removeProduct(int productId) {
    final qty = Map<int, int>.from(state.productQuantities);
    final current = qty[productId] ?? 0;
    if (current <= 1) {
      qty.remove(productId);
    } else {
      qty[productId] = current - 1;
    }
    state = state.copyWith(productQuantities: qty);
  }

  int getProductQty(int productId) {
    return state.productQuantities[productId] ?? 0;
  }

  void clearCart() {
    state = const BookingCartState();
  }
}

final bookingCartProvider =
    NotifierProvider<BookingCartNotifier, BookingCartState>(() {
      return BookingCartNotifier();
    });
