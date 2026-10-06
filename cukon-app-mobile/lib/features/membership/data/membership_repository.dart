import 'package:dio/dio.dart';

import '../../../core/constants/api_endpoints.dart';
import '../../../core/network/dio_client.dart';
import 'models/membership_model.dart';

class MembershipRepository {
  final DioClient _client;

  MembershipRepository(this._client);

  Future<List<Membership>> getMemberships() async {
    final response = await _client.dio.get(ApiEndpoints.memberships);
    final data = response.data;

    dynamic listData;
    if (data is Map) {
      if (data['data'] is List) {
        listData = data['data'];
      } else if (data['data'] is Map &&
          (data['data'] as Map)['memberships'] is List) {
        listData = (data['data'] as Map)['memberships'];
      } else if (data['memberships'] is List) {
        listData = data['memberships'];
      }
    } else if (data is List) {
      listData = data;
    }

    if (listData is List) {
      return listData.map((e) {
        if (e is Map<String, dynamic>) {
          return Membership.fromJson(e);
        }
        return Membership.fromJson((e as Map).cast<String, dynamic>());
      }).toList();
    }

    // Default fallback if server has not populated memberships table yet
    return [
      const Membership(
        id: 1,
        name: 'Silver Club',
        price: 49000,
        durationDays: 30,
        description: 'Paket hemat untuk perawatan rutin bulanan Anda.',
        benefits: [
          'Bebas Biaya Transport Rp 0',
          'Diskon 5% Semua Layanan',
          'Masa Aktif 30 Hari',
        ],
        discountPercentage: 5.0,
        freeTransport: true,
      ),
      const Membership(
        id: 2,
        name: 'Gold VIP Club',
        price: 99000,
        durationDays: 30,
        description:
            'Akses penuh ke semua benefit VIP eksklusif dan prioritas cukur.',
        benefits: [
          'Bebas Biaya Transport Rp 0',
          'Diskon 10% Semua Layanan',
          'Akses Prioritas Booking Barber',
          'Masa Aktif 30 Hari',
        ],
        discountPercentage: 10.0,
        freeTransport: true,
      ),
    ];
  }

  Future<UserMembership?> getMyMembership() async {
    try {
      final response = await _client.dio.get(ApiEndpoints.myMembership);
      final data = response.data;

      if (data is Map) {
        if (data['success'] == true && data['data'] != null) {
          final membershipData = data['data'];
          if (membershipData is Map && membershipData.isEmpty) return null;
          if (membershipData is Map && membershipData.containsKey('active')) {
            final active = membershipData['active'];
            if (active is Map) {
              return UserMembership.fromJson(active.cast<String, dynamic>());
            }
            return null;
          }
          if (membershipData is Map) {
            return UserMembership.fromJson(
              membershipData.cast<String, dynamic>(),
            );
          }
        } else if (data['id'] != null || data['status'] != null) {
          return UserMembership.fromJson(data.cast<String, dynamic>());
        }
      }
      return null;
    } on DioException catch (e) {
      if (e.response?.statusCode == 404 || e.response?.statusCode == 204) {
        return null;
      }
      rethrow;
    }
  }

  Future<UserMembership> subscribe(int membershipId) async {
    try {
      final response = await _client.dio.post(
        ApiEndpoints.subscribeMembership(membershipId),
      );
      final data = response.data;

      if (data is Map) {
        if (data['success'] == true && data['data'] != null) {
          final resData = data['data'];
          if (resData is Map &&
              !(resData.containsKey('active') ||
                  resData.containsKey('history'))) {
            return UserMembership.fromJson(resData.cast<String, dynamic>());
          }
        } else if (data['id'] != null || data['status'] != null) {
          return UserMembership.fromJson(data.cast<String, dynamic>());
        }
      }

      throw Exception(
        'Format respons tidak dikenali saat mengaktifkan keanggotaan VIP.',
      );
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      throw Exception(
        msg ?? e.message ?? 'Gagal mengaktifkan keanggotaan VIP.',
      );
    }
  }
}
