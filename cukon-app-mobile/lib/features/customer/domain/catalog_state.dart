sealed class CatalogState {
  const CatalogState();
}

class CatalogInitial extends CatalogState {
  const CatalogInitial();
}

class CatalogLoading extends CatalogState {
  const CatalogLoading();
}

class CatalogLoaded extends CatalogState {
  final List<Map<String, dynamic>> services;
  final List<Map<String, dynamic>> products;
  final bool isFallback;

  const CatalogLoaded({
    required this.services,
    required this.products,
    this.isFallback = false,
  });
}
