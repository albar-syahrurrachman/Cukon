class IncomingOrder {
  final int orderId;
  final String customerName;
  final String? customerPhotoUrl;
  final String address;
  final double totalPrice;
  final List<Map<String, dynamic>> items;
  final int? barberId;
  final String status;
  final String? createdAt;
  final double? lat;
  final double? lng;

  const IncomingOrder({
    required this.orderId,
    this.customerName = 'Pelanggan Cukon',
    this.customerPhotoUrl,
    required this.address,
    required this.totalPrice,
    required this.items,
    this.barberId,
    this.status = 'searching',
    this.createdAt,
    this.lat,
    this.lng,
  });

  factory IncomingOrder.fromWebSocket(Map<String, dynamic> data) {
    return IncomingOrder.fromJson(data);
  }

  factory IncomingOrder.fromJson(Map<String, dynamic> data) {
    final customerData = data['customer'];
    final rawCustomerName = customerData is Map
        ? customerData['name']?.toString().trim()
        : data['customer_name']?.toString().trim();
    final customerName = rawCustomerName == null || rawCustomerName.isEmpty
        ? 'Pelanggan Cukon'
        : rawCustomerName;
    final rawCustomerPhoto = customerData is Map
        ? (customerData['photo_url'] ??
            customerData['photo'] ??
            customerData['avatar'] ??
            customerData['avatar_url'] ??
            customerData['profile_photo_url'])
        : (data['customer_photo_url'] ??
            data['customer_photo'] ??
            data['customer_avatar']);
    final rawCustomerPhotoStr = rawCustomerPhoto?.toString().trim();
    final customerPhotoUrl = (rawCustomerPhotoStr == null ||
            rawCustomerPhotoStr.isEmpty ||
            rawCustomerPhotoStr == 'null')
        ? null
        : rawCustomerPhotoStr;
    final itemsRaw = data['items'] as List?;
    final itemsList =
        itemsRaw?.map((item) {
          if (item is! Map) return <String, dynamic>{};

          final itemMap = Map<String, dynamic>.from(item);
          final serviceRaw = itemMap['service'];
          final serviceMap = serviceRaw is Map
              ? Map<String, dynamic>.from(serviceRaw)
              : null;

          return <String, dynamic>{
            'service_name':
                itemMap['service_name'] ?? serviceMap?['name'] ?? '',
            'price_at_order': itemMap['price_at_order'],
          };
        }).toList() ??
        <Map<String, dynamic>>[];
    final rawOrderId = data['order_id'] ?? data['id'];
    final rawBarberId = data['barber_id'];
    final rawAddress = data['address_detail'] ?? data['address'];
    final rawTotalPrice = data['total_price'];
    final rawLatitude = data['address_lat'];
    final rawLongitude = data['address_lng'];

    return IncomingOrder(
      orderId: rawOrderId is num
          ? rawOrderId.toInt()
          : int.tryParse(rawOrderId?.toString() ?? '') ?? 0,
      customerName: customerName,
      customerPhotoUrl: customerPhotoUrl,
      address: rawAddress?.toString() ?? 'Alamat tidak tersedia',
      totalPrice:
          (rawTotalPrice is num
              ? rawTotalPrice.toDouble()
              : double.tryParse(rawTotalPrice?.toString() ?? '')) ??
          0,
      items: itemsList,
      barberId: rawBarberId is num
          ? rawBarberId.toInt()
          : int.tryParse(rawBarberId?.toString() ?? ''),
      status: data['status']?.toString() ?? 'searching',
      createdAt: data['created_at']?.toString(),
      lat: rawLatitude is num
          ? rawLatitude.toDouble()
          : double.tryParse(rawLatitude?.toString() ?? ''),
      lng: rawLongitude is num
          ? rawLongitude.toDouble()
          : double.tryParse(rawLongitude?.toString() ?? ''),
    );
  }
}
