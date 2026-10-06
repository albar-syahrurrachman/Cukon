class Membership {
  final int id;
  final String name;
  final double price;
  final int durationDays;
  final String description;
  final List<String> benefits;
  final double discountPercentage;
  final bool freeTransport;

  const Membership({
    required this.id,
    required this.name,
    required this.price,
    this.durationDays = 30,
    this.description = '',
    this.benefits = const [],
    this.discountPercentage = 10.0,
    this.freeTransport = true,
  });

  factory Membership.fromJson(Map<String, dynamic> json) {
    final priceVal = json['price'];
    final priceNum = priceVal is num
        ? priceVal
        : (num.tryParse(priceVal?.toString() ?? '') ?? 0);

    final durationVal = json['duration_days'] ?? json['duration'];
    final durationNum = durationVal is num
        ? durationVal
        : (num.tryParse(durationVal?.toString() ?? '') ?? 30);

    final discountVal = json['discount_percentage'] ?? json['discount'];
    final discountNum = discountVal is num
        ? discountVal
        : (num.tryParse(discountVal?.toString() ?? '') ?? 10);

    List<String> parsedBenefits = [];
    if (json['benefits'] is List) {
      parsedBenefits = (json['benefits'] as List)
          .map((e) => e.toString())
          .toList();
    } else if (json['benefits'] is String &&
        (json['benefits'] as String).isNotEmpty) {
      parsedBenefits = (json['benefits'] as String)
          .split(',')
          .map((e) => e.trim())
          .toList();
    }
    if (parsedBenefits.isEmpty) {
      if ((json['name']?.toString().toLowerCase() ?? '').contains('silver')) {
        parsedBenefits = [
          'Bebas Biaya Transport Rp 0',
          'Diskon 5% untuk Semua Layanan',
          'Masa Aktif 30 Hari',
        ];
      } else {
        parsedBenefits = [
          'Bebas Biaya Transport Rp 0',
          'Diskon 10% untuk Semua Layanan',
          'Akses Prioritas Booking Barber',
          'Masa Aktif 30 Hari',
        ];
      }
    }

    return Membership(
      id: json['id'] as int? ?? 0,
      name: json['name']?.toString() ?? 'Gold VIP Club',
      price: priceNum.toDouble(),
      durationDays: durationNum.toInt(),
      description:
          json['description']?.toString() ??
          'Akses penuh ke semua benefit VIP eksklusif CUKON Club.',
      benefits: parsedBenefits,
      discountPercentage: discountNum.toDouble(),
      freeTransport:
          json['free_travel_fee'] == true ||
          json['free_travel_fee'] == 1 ||
          json['free_travel_fee'] == 'true',
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'price': price,
    'duration_days': durationDays,
    'description': description,
    'benefits': benefits,
    'discount_percentage': discountPercentage,
    'free_travel_fee': freeTransport,
  };
}

class UserMembership {
  final int id;
  final int? userId;
  final int? membershipId;
  final String status;
  final String? startDate;
  final String? expiresAt;
  final Membership? membership;

  const UserMembership({
    required this.id,
    this.userId,
    this.membershipId,
    required this.status,
    this.startDate,
    this.expiresAt,
    this.membership,
  });

  factory UserMembership.fromJson(Map<String, dynamic> json) {
    Membership? parsedMembership;
    if (json['membership'] is Map<String, dynamic>) {
      parsedMembership = Membership.fromJson(
        json['membership'] as Map<String, dynamic>,
      );
    } else if (json['membership'] is Map) {
      parsedMembership = Membership.fromJson(
        (json['membership'] as Map).cast<String, dynamic>(),
      );
    } else if (json['name'] != null || json['price'] != null) {
      parsedMembership = Membership.fromJson(json);
    }

    return UserMembership(
      id: json['id'] as int? ?? 0,
      userId: json['user_id'] as int? ?? json['customer_id'] as int?,
      membershipId: json['membership_id'] as int? ?? parsedMembership?.id,
      status: json['status']?.toString() ?? 'active',
      startDate:
          json['start_date']?.toString() ?? json['created_at']?.toString(),
      expiresAt:
          json['expires_at']?.toString() ??
          json['end_date']?.toString() ??
          json['expired_at']?.toString(),
      membership: parsedMembership,
    );
  }

  bool get isActive {
    final cleanStatus = status.toLowerCase().trim();
    if (cleanStatus == 'expired' ||
        cleanStatus == 'inactive' ||
        cleanStatus == 'cancelled' ||
        cleanStatus == 'kedaluwarsa' ||
        cleanStatus == 'tidak aktif') {
      return false;
    }
    if (expiresAt != null && expiresAt!.isNotEmpty) {
      try {
        final expiry = DateTime.parse(expiresAt!).toLocal();
        return expiry.isAfter(DateTime.now());
      } catch (_) {}
    }
    return cleanStatus == 'active' || cleanStatus == 'aktif';
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'user_id': userId,
    'membership_id': membershipId,
    'status': status,
    'start_date': startDate,
    'expires_at': expiresAt,
    'membership': membership?.toJson(),
  };
}
