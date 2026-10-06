import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/presentation/auth_provider.dart';
import '../data/catalog_repository.dart';
import '../domain/catalog_state.dart';

final catalogRepositoryProvider = Provider<CatalogRepository>((ref) {
  return CatalogRepository(ref.watch(dioClientProvider));
});

class CatalogNotifier extends Notifier<CatalogState> {
  CatalogRepository get _repository => ref.read(catalogRepositoryProvider);

  @override
  CatalogState build() {
    Future.microtask(() => fetchCatalog());
    return const CatalogInitial();
  }

  Future<void> fetchCatalog() async {
    if (state is CatalogLoading ||
        (state is CatalogLoaded && !(state as CatalogLoaded).isFallback)) {
      return;
    }
    state = const CatalogLoading();
    try {
      final result = await _repository.fetchCatalog();
      state = CatalogLoaded(
        services: result.services,
        products: result.products,
      );
    } on DioException {
      state = const CatalogLoaded(services: [], products: [], isFallback: true);
    } catch (_) {
      state = const CatalogLoaded(services: [], products: [], isFallback: true);
    }
  }
}

final catalogProvider = NotifierProvider<CatalogNotifier, CatalogState>(() {
  return CatalogNotifier();
});
