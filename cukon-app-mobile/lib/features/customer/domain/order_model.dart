class OrderModel {
  final int id;
  final String status;
  final double totalPrice;
  final double travelFee;
  final bool isReviewed;
  final Map<String, dynamic>? barber;
  final String? createdAt;

  const OrderModel({
    required this.id,
    required this.status,
    required this.totalPrice,
    this.travelFee = 0,
    this.isReviewed = false,
    this.barber,
    this.createdAt,
  });

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    return OrderModel(
      id: json['id'] as int? ?? 0,
      status: json['status'] as String? ?? 'pending',
      totalPrice:
          (json['total_price'] is String
              ? double.tryParse(json['total_price'] as String)
              : (json['total_price'] as num?)?.toDouble()) ??
          0,
      travelFee:
          (json['travel_fee'] is String
              ? double.tryParse(json['travel_fee'] as String)
              : (json['travel_fee'] as num?)?.toDouble()) ??
          0,
      isReviewed:
          json['is_reviewed'] == true ||
          json['is_reviewed'] == 1 ||
          json['is_reviewed'] == 'true' ||
          json['is_reviewed'] == '1',
      barber: json['barber'] as Map<String, dynamic>?,
      createdAt: json['created_at'] as String?,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'status': status,
    'total_price': totalPrice,
    'travel_fee': travelFee,
    'is_reviewed': isReviewed,
    'barber': barber,
    'created_at': createdAt,
  };
}
