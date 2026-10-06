class BarberProfile {
  final int id;
  final String name;
  final String? phone;
  final String? avatarUrl;
  final double ratingAvg;
  final int ratingCount;
  final bool isOnline;

  const BarberProfile({
    required this.id,
    required this.name,
    this.phone,
    this.avatarUrl,
    this.ratingAvg = 5.0,
    this.ratingCount = 0,
    this.isOnline = false,
  });

  factory BarberProfile.fromJson(Map<String, dynamic> json) {
    return BarberProfile(
      id: json['id'] as int? ?? json['user_id'] as int? ?? 0,
      name:
          json['name'] as String? ??
          (json['user'] is Map ? json['user']['name'] as String? : null) ??
          'Pegawai Barber',
      phone:
          json['phone'] as String? ??
          (json['user'] is Map ? json['user']['phone'] as String? : null),
      avatarUrl:
          json['avatar_url'] as String? ??
          json['photo_url'] as String? ??
          (json['user'] is Map
              ? (json['user']['avatar_url'] as String? ??
                    json['user']['photo_url'] as String?)
              : null),
      ratingAvg:
          (json['rating_avg'] is String
              ? double.tryParse(json['rating_avg'] as String)
              : (json['rating_avg'] as num?)?.toDouble()) ??
          5.0,
      ratingCount:
          (json['rating_count'] is String
              ? int.tryParse(json['rating_count'] as String)
              : (json['rating_count'] as int?)) ??
          0,
      isOnline:
          json['is_online'] as bool? ??
          (json['availability_status'] == 'online' ||
              json['availability_status'] == true),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'avatar_url': avatarUrl,
    'rating_avg': ratingAvg,
    'rating_count': ratingCount,
    'is_online': isOnline,
  };
}
