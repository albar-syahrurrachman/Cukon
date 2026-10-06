class BarberReview {
  final int id;
  final int orderId;
  final int rating;
  final String? comment;
  final String customerName;
  final String createdAt;

  const BarberReview({
    required this.id,
    required this.orderId,
    required this.rating,
    this.comment,
    required this.customerName,
    required this.createdAt,
  });

  factory BarberReview.fromJson(Map<String, dynamic> json) {
    return BarberReview(
      id: json['id'] as int? ?? 0,
      orderId: json['order_id'] as int? ?? 0,
      rating:
          (json['rating'] is String
              ? int.tryParse(json['rating'] as String)
              : (json['rating'] as num?)?.toInt()) ??
          5,
      comment: json['comment'] as String?,
      customerName:
          json['customer_name'] as String? ??
          (json['customer'] is Map
              ? json['customer']['name'] as String?
              : null) ??
          'Pelanggan',
      createdAt: json['created_at'] as String? ?? '',
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'order_id': orderId,
    'rating': rating,
    'comment': comment,
    'customer_name': customerName,
    'created_at': createdAt,
  };
}
