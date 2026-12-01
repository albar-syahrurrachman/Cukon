import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/presentation/auth_provider.dart';
import '../data/wallet_repository.dart';

final walletRepositoryProvider = Provider<WalletRepository>((ref) {
  return WalletRepository(ref.watch(dioClientProvider));
});

class WalletState {
  final bool isLoading;
  final Map<String, dynamic>? walletData;
  final String? error;

  const WalletState({this.isLoading = false, this.walletData, this.error});
}

class WalletInitial extends WalletState {
  const WalletInitial() : super();
}

class WalletNotifier extends Notifier<WalletState> {
  WalletRepository get _repository => ref.read(walletRepositoryProvider);

  @override
  WalletState build() {
    Future.microtask(() => fetchWallet());
    return const WalletInitial();
  }

  Future<void> fetchWallet({bool silent = false}) async {
    final hasExistingData = state.walletData != null;
    if (!silent && !hasExistingData) {
      state = const WalletState(isLoading: true);
    }
    try {
      final data = await _repository.getWallet();
      state = WalletState(walletData: data);
    } on DioException catch (e) {
      if (silent && hasExistingData) return;
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      state = WalletState(error: msg ?? e.message ?? 'Gagal memuat dompet.');
    } catch (e) {
      if (silent && hasExistingData) return;
      state = WalletState(error: e.toString());
    }
  }
}

final walletProvider = NotifierProvider<WalletNotifier, WalletState>(() {
  return WalletNotifier();
});
