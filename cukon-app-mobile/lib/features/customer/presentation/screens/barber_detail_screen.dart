import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/barber_rating_badge.dart';
import '../../../barber/domain/barber_profile.dart';
import '../../../barber/domain/barber_review.dart';
import '../order_provider.dart';

final barberReviewsProvider = FutureProvider.family
    .autoDispose<List<BarberReview>, int>((ref, barberId) async {
      final repo = ref.watch(orderRepositoryProvider);
      final data = await repo.getBarberReviews(barberId);
      return data
          .map((json) => BarberReview.fromJson(json as Map<String, dynamic>))
          .toList();
    });

class BarberDetailScreen extends ConsumerWidget {
  const BarberDetailScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final args =
        ModalRoute.of(context)?.settings.arguments as Map<String, dynamic>? ??
        {};
    final barberProfile = BarberProfile.fromJson(args);
    final reviewsAsync = ref.watch(barberReviewsProvider(barberProfile.id));

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        title: Text(barberProfile.name),
        backgroundColor: AppColors.white,
        elevation: 0,
      ),
      body: RefreshIndicator(
        color: AppColors.gold500,
        onRefresh: () => ref.refresh(barberReviewsProvider(barberProfile.id).future),
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Column(
          children: [
            // Barber Header Profile Card
            Container(
              width: double.infinity,
              color: AppColors.white,
              padding: const EdgeInsets.all(20),
              child: Column(
                children: [
                  ClipOval(
                    child: Container(
                      width: 72,
                      height: 72,
                      color: AppColors.gold50,
                      child: (barberProfile.avatarUrl != null &&
                              barberProfile.avatarUrl!.trim().isNotEmpty)
                          ? CachedNetworkImage(
                              imageUrl: barberProfile.avatarUrl!.trim(),
                              fit: BoxFit.cover,
                              placeholder: (_, _) => Center(
                                child: Text(
                                  barberProfile.name.isNotEmpty
                                      ? barberProfile.name[0].toUpperCase()
                                      : 'B',
                                  style: const TextStyle(
                                    fontSize: 28,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gold700,
                                  ),
                                ),
                              ),
                              errorWidget: (_, _, _) => Center(
                                child: Text(
                                  barberProfile.name.isNotEmpty
                                      ? barberProfile.name[0].toUpperCase()
                                      : 'B',
                                  style: const TextStyle(
                                    fontSize: 28,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gold700,
                                  ),
                                ),
                              ),
                            )
                          : Center(
                              child: Text(
                                barberProfile.name.isNotEmpty
                                    ? barberProfile.name[0].toUpperCase()
                                    : 'B',
                                style: const TextStyle(
                                  fontSize: 28,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gold700,
                                ),
                              ),
                            ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    barberProfile.name,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: AppColors.gray900,
                    ),
                  ),
                  const SizedBox(height: 8),
                  BarberRatingBadge(
                    ratingAvg: barberProfile.ratingAvg,
                    ratingCount: barberProfile.ratingCount,
                    iconSize: 16,
                    fontSize: 14,
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // Reviews List Header
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Ulasan Pelanggan',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                      color: AppColors.gray900,
                    ),
                  ),
                  Text(
                    '${barberProfile.ratingCount} Ulasan',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: AppColors.gray500,
                    ),
                  ),
                ],
              ),
            ),

            reviewsAsync.when(
              data: (reviews) {
                if (reviews.isEmpty) {
                  return Container(
                    margin: const EdgeInsets.all(16),
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Center(
                      child: Text(
                        'Belum ada ulasan untuk pegawai barber ini.',
                        style: TextStyle(
                          fontSize: 13,
                          color: AppColors.gray500,
                        ),
                      ),
                    ),
                  );
                }
                return ListView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: reviews.length,
                  itemBuilder: (context, index) {
                    final review = reviews[index];
                    return Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.gray200),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                review.customerName,
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.gray900,
                                ),
                              ),
                              Row(
                                children: List.generate(
                                  5,
                                  (starIdx) => Icon(
                                    LucideIcons.star,
                                    size: 14,
                                    color: starIdx < review.rating
                                        ? AppColors.gold500
                                        : AppColors.gray200,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          if (review.comment != null &&
                              review.comment!.isNotEmpty) ...[
                            const SizedBox(height: 8),
                            Text(
                              review.comment!,
                              style: const TextStyle(
                                fontSize: 13,
                                color: AppColors.gray900,
                              ),
                            ),
                          ],
                        ],
                      ),
                    );
                  },
                );
              },
              loading: () => const Padding(
                padding: EdgeInsets.all(24),
                child: Center(
                  child: CircularProgressIndicator(color: AppColors.gold500),
                ),
              ),
              error: (err, stack) => Padding(
                padding: const EdgeInsets.all(16),
                child: Text(
                  'Gagal memuat ulasan: $err',
                  style: const TextStyle(
                    color: AppColors.statusDanger,
                    fontSize: 13,
                  ),
                ),
              ),
            ),
          ],
          ),
        ),
      ),
    );
  }
}
