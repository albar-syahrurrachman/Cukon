import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/constants/app_colors.dart';
import '../../features/customer/presentation/order_provider.dart';
import 'cukon_button.dart';
import 'cukon_top_notification.dart';

class ReviewBottomSheet extends ConsumerStatefulWidget {
  final int orderId;
  final String? barberName;

  const ReviewBottomSheet({super.key, required this.orderId, this.barberName});

  static Future<bool?> show(
    BuildContext context, {
    required int orderId,
    String? barberName,
  }) {
    return showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) =>
          ReviewBottomSheet(orderId: orderId, barberName: barberName),
    );
  }

  @override
  ConsumerState<ReviewBottomSheet> createState() => _ReviewBottomSheetState();
}

class _ReviewBottomSheetState extends ConsumerState<ReviewBottomSheet> {
  int _rating = 0;
  final TextEditingController _commentController = TextEditingController();
  bool _isSubmitting = false;
  String? _error;

  @override
  void dispose() {
    _commentController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_rating == 0) {
      CukonNotification.showError(
        context,
        message: 'Silakan pilih rating bintang terlebih dahulu.',
      );
      return;
    }

    setState(() {
      _isSubmitting = true;
      _error = null;
    });

    try {
      final repo = ref.read(orderRepositoryProvider);
      await repo.submitReview(
        widget.orderId,
        rating: _rating,
        comment: _commentController.text.trim(),
      );

      if (mounted) {
        CukonNotification.showSuccess(
          context,
          message: 'Ulasan berhasil dikirim! Terima kasih.',
        );
        Navigator.pop(context, true);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
          _error = e.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Container(
      decoration: const BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      padding: EdgeInsets.fromLTRB(20, 20, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: AppColors.gray200,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 20),
            const Text(
              'Beri Ulasan Layanan',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              widget.barberName != null && widget.barberName!.isNotEmpty
                  ? 'Bagaimana pengalaman cukur Anda bersama ${widget.barberName}?'
                  : 'Bagaimana pengalaman cukur Anda pada pesanan ini?',
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: AppColors.gray500,
              ),
            ),
            const SizedBox(height: 20),

            // Star Rating Picker
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(5, (index) {
                final starValue = index + 1;
                return GestureDetector(
                  onTap: () => setState(() => _rating = starValue),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 6),
                    child: Icon(
                      LucideIcons.star,
                      size: 36,
                      color: starValue <= _rating
                          ? AppColors.gold500
                          : AppColors.gray200,
                    ),
                  ),
                );
              }),
            ),
            const SizedBox(height: 8),
            Text(
              _ratingText(_rating),
              style: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppColors.gold700,
              ),
            ),
            const SizedBox(height: 20),

            // Comment input
            TextField(
              controller: _commentController,
              maxLines: 3,
              style: const TextStyle(fontSize: 14, color: AppColors.gray900),
              decoration: InputDecoration(
                hintText:
                    'Tulis ulasan Anda tentang hasil potong, ketepatan waktu, dan kerapihan... (opsional)',
                hintStyle: const TextStyle(
                  fontSize: 13,
                  color: AppColors.gray400,
                ),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppColors.gray200),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(
                    color: AppColors.gold500,
                    width: 1.5,
                  ),
                ),
                contentPadding: const EdgeInsets.all(14),
              ),
            ),

            if (_error != null) ...[
              const SizedBox(height: 12),
              Text(
                _error!,
                style: const TextStyle(
                  fontSize: 12,
                  color: AppColors.statusDanger,
                ),
              ),
            ],

            const SizedBox(height: 24),
            CukonButton(
              label: 'Kirim Ulasan',
              isLoading: _isSubmitting,
              onPressed: _isSubmitting ? null : _submit,
            ),
          ],
        ),
      ),
    );
  }

  String _ratingText(int rating) {
    return switch (rating) {
      5 => 'Sangat Puas',
      4 => 'Puas',
      3 => 'Cukup',
      2 => 'Kurang Puas',
      1 => 'Kecewa',
      _ => '',
    };
  }
}
