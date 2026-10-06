class IncomingOrder {
  final int orderId;
  final String address;
  final double totalPrice;
  final List<Map<String, dynamic>> items;
  final double? lat;
  final double? lng;

  const IncomingOrder({
    required this.orderId,
    required this.address,
    required this.totalPrice,
    required this.items,
    this.lat,
    this.lng,
  });

  factory IncomingOrder.fromWebSocket(Map<String, dynamic> data) {
    return IncomingOrder(
      orderId: data['order_id'] as int? ?? 0,
      address: data['address_detail'] as String? ?? 'Alamat tidak tersedia',
      totalPrice:
          (data['total_price'] is num
              ? (data['total_price'] as num).toDouble()
              : double.tryParse(data['total_price']?.toString() ?? '')) ??
          0,
      items: (data['items'] as List?)?.cast<Map<String, dynamic>>() ?? [],
      lat: (data['address_lat'] is num
          ? (data['address_lat'] as num).toDouble()
          : double.tryParse(data['address_lat']?.toString() ?? '')),
      lng: (data['address_lng'] is num
          ? (data['address_lng'] as num).toDouble()
          : double.tryParse(data['address_lng']?.toString() ?? '')),
    );
  }
}
