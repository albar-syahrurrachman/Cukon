import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../auth/presentation/auth_provider.dart';

class LoyaltyState {
  final bool isLoading;
  final String? error;
  final int balance;
  final List<Map<String, dynamic>> history;

  const LoyaltyState({
    this.isLoading = false,
    this.error,
    this.balance = 0,
    this.history = const [],
  });

  LoyaltyState copyWith({
    bool? isLoading,
    String? error,
    int? balance,
    List<Map<String, dynamic>>? history,
  }) {
    return LoyaltyState(
      isLoading: isLoading ?? this.isLoading,
      error: error,
      balance: balance ?? this.balance,
      history: history ?? this.history,
    );
  }
}

class LoyaltyNotifier extends Notifier<LoyaltyState> {
  @override
  LoyaltyState build() {
    return const LoyaltyState();
  }

  Future<void> fetchLoyalty() async {
    state = state.copyWith(isLoading: true, error: null);
    try {
      final dioClient = ref.read(dioClientProvider);
      final response = await dioClient.dio.get(ApiEndpoints.customerLoyalty);

      final data = response.data['data'] as Map<String, dynamic>;
      final balance = data['balance'] as int? ?? 0;
      final historyList =
          (data['history'] as List?)?.cast<Map<String, dynamic>>() ?? [];

      state = state.copyWith(
        isLoading: false,
        balance: balance,
        history: historyList,
      );
    } catch (e) {
      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }
}

final loyaltyProvider = NotifierProvider<LoyaltyNotifier, LoyaltyState>(() {
  return LoyaltyNotifier();
});
