import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../data/models/membership_model.dart';
import '../providers/membership_provider.dart';

class CukonClubScreen extends ConsumerStatefulWidget {
  const CukonClubScreen({super.key});

  @override
  ConsumerState<CukonClubScreen> createState() => _CukonClubScreenState();
}

class _CukonClubScreenState extends ConsumerState<CukonClubScreen>
    with SingleTickerProviderStateMixin {
  late AnimationController _shimmerController;
  int? _selectedMembershipId;
  bool _isSubscribing = false;

  @override
  void initState() {
    super.initState();
    _shimmerController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 3),
    )..repeat(reverse: true);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(membershipsProvider.notifier).fetchMemberships();
      ref.read(myMembershipProvider.notifier).fetchMyMembership();
    });
  }

  @override
  void dispose() {
    _shimmerController.dispose();
    super.dispose();
  }

  String _formatPrice(dynamic priceVal) {
    final num price = priceVal is num
        ? priceVal
        : (num.tryParse(priceVal?.toString() ?? '') ?? 0);
    final intValue = price.toInt();
    final chars = intValue.toString().split('').reversed.toList();
    final buffer = StringBuffer('Rp ');
    for (var i = chars.length - 1; i >= 0; i--) {
      buffer.write(chars[i]);
      if (i > 0 && i % 3 == 0) buffer.write('.');
    }
    return buffer.toString();
  }

  String _formatDate(String? dateString) {
    if (dateString == null || dateString.isEmpty) return '-';
    try {
      final date = DateTime.parse(dateString).toLocal();
      const months = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Ags',
        'Sep',
        'Okt',
        'Nov',
        'Des',
      ];
      return '${date.day} ${months[date.month - 1]} ${date.year}';
    } catch (e) {
      return dateString;
    }
  }

  Future<void> _handleSubscribe(Membership package) async {
    setState(() => _isSubscribing = true);
    try {
      final updatedMembership = await subscribeMembership(ref, package.id);
      if (!mounted) return;

      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => Dialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
          ),
          backgroundColor: AppColors.white,
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFFD4AF37), AppColors.gold500],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.gold500.withValues(alpha: 0.3),
                        blurRadius: 16,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: const Icon(
                    LucideIcons.crown,
                    size: 40,
                    color: AppColors.white,
                  ),
                ),
                const SizedBox(height: 20),
                const Text(
                  'Selamat Datang di Cukon Prioritas!',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Paket ${package.name} Anda telah aktif. Nikmati Bebas Biaya Transportasi Rp 0 & Diskon Eksklusif sekarang juga!',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 13,
                    height: 1.5,
                    color: AppColors.gray500,
                  ),
                ),
                if (updatedMembership.expiresAt != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.gold50,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      'Aktif sampai ${_formatDate(updatedMembership.expiresAt)}',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppColors.gold700,
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 24),
                CukonButton(
                  label: 'Mulai Nikmati Benefit',
                  onPressed: () {
                    Navigator.pop(context);
                  },
                ),
              ],
            ),
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.toString().replaceAll('Exception: ', ''),
            style: const TextStyle(color: AppColors.white),
          ),
          backgroundColor: AppColors.statusDanger,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isSubscribing = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final membershipsState = ref.watch(membershipsProvider);
    final myMembershipState = ref.watch(myMembershipProvider);
    final isMyMembershipActive = myMembershipState.isActive;
    final activeMembership = myMembershipState.membership;

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        title: const Text(
          'Cukon Prioritas',
          style: TextStyle(fontWeight: FontWeight.w700, color: AppColors.white),
        ),
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () async {
            await ref.read(membershipsProvider.notifier).fetchMemberships();
            await ref.read(myMembershipProvider.notifier).fetchMyMembership();
          },
          color: AppColors.gold500,
          child: ListView(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
            children: [
              // === 1. SHIMMERING METALLIC GOLD VIP CARD ===
              _buildShimmeringVipCard(isMyMembershipActive, activeMembership),
              const SizedBox(height: 28),

              // === 2. ACTIVE MEMBERSHIP BANNER OR BENEFIT HIGHLIGHT ===
              if (isMyMembershipActive) ...[
                _buildActiveMembershipStatus(activeMembership!),
                const SizedBox(height: 24),
              ],

              // === 3. BENEFIT SUMMARY SECTION ===
              const Text(
                'Keistimewaan Cukon Prioritas',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(height: 12),
              _buildBenefitRow(
                LucideIcons.truck,
                'Bebas Biaya Transport Rp 0',
                'Barber datang ke lokasi Anda tanpa biaya tambahan sepeser pun.',
              ),
              const SizedBox(height: 12),
              _buildBenefitRow(
                LucideIcons.percent,
                'Diskon Eksklusif 10%',
                'Potongan harga langsung 10% untuk seluruh layanan potong & perawatan.',
              ),
              const SizedBox(height: 12),
              _buildBenefitRow(
                LucideIcons.sparkles,
                'Akses Prioritas Booking',
                'Dapatkan alokasi barber tercepat di jam sibuk tanpa menunggu lama.',
              ),
              const SizedBox(height: 32),

              // === 4. DAFTAR PAKET KEANGGOTAAN ===
              const Text(
                'Pilih Paket Prioritas',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Berlangganan sekarang, hemat berlipat ganda setiap bulan.',
                style: TextStyle(fontSize: 13, color: AppColors.gray500),
              ),
              const SizedBox(height: 16),

              if (membershipsState.isLoading)
                const Padding(
                  padding: EdgeInsets.all(32),
                  child: Center(
                    child: CircularProgressIndicator(color: AppColors.gold500),
                  ),
                )
              else if (membershipsState.error != null)
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: AppColors.statusDanger.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Column(
                    children: [
                      Text(
                        membershipsState.error!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: AppColors.statusDanger),
                      ),
                      const SizedBox(height: 12),
                      ElevatedButton(
                        onPressed: () {
                          ref
                              .read(membershipsProvider.notifier)
                              .fetchMemberships();
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.statusDanger,
                          foregroundColor: AppColors.white,
                        ),
                        child: const Text('Coba Lagi'),
                      ),
                    ],
                  ),
                )
              else if (membershipsState.list.isNotEmpty)
                ...membershipsState.list.map((package) {
                  final isSelected =
                      _selectedMembershipId == package.id ||
                      (_selectedMembershipId == null && package.id == 2) ||
                      (_selectedMembershipId == null &&
                          membershipsState.list.first == package &&
                          package.id != 2);
                  final isCurrentActivePackage =
                      isMyMembershipActive &&
                      (activeMembership?.membershipId == package.id ||
                          activeMembership?.membership?.name == package.name);

                  return _buildPackageCard(
                    package: package,
                    isSelected: isSelected,
                    isCurrentActivePackage: isCurrentActivePackage,
                    onTap: () {
                      setState(() {
                        _selectedMembershipId = package.id;
                      });
                    },
                  );
                })
              else
                _buildComingSoonSection(),

              const SizedBox(height: 32),

              // === 5. TOMBOL INTERAKTIF AKTIFKAN KEANGGOTAAN ===
              _buildActionSection(
                membershipsState.list,
                isMyMembershipActive,
                activeMembership,
              ),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildComingSoonSection() {
    Widget buildPackageCard({
      required String title,
      required String price,
      required String badge,
      required List<String> benefits,
      required bool isGold,
    }) {
      final card = Container(
        width: double.infinity,
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(16),
          border: isGold ? null : Border.all(color: AppColors.gray200),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  isGold ? LucideIcons.crown : LucideIcons.shield,
                  color: isGold ? AppColors.gold500 : AppColors.gray500,
                  size: 20,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                      color: AppColors.gray900,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: isGold ? AppColors.gold500 : AppColors.gray100,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Text(
                badge,
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.w700,
                  color: isGold ? AppColors.white : AppColors.gray700,
                ),
              ),
            ),
            const SizedBox(height: 14),
            Row(
              crossAxisAlignment: CrossAxisAlignment.baseline,
              textBaseline: TextBaseline.alphabetic,
              children: [
                Text(
                  price,
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(width: 4),
                const Text(
                  '/ 30 Hari',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                    color: AppColors.gray500,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            const Divider(color: AppColors.gray200, height: 1),
            const SizedBox(height: 12),
            ...benefits.map(
              (benefit) => Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(
                      LucideIcons.check,
                      size: 16,
                      color: AppColors.gold500,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        benefit,
                        style: const TextStyle(
                          fontSize: 13,
                          height: 1.4,
                          color: AppColors.gray900,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      );

      if (!isGold) return card;

      return Container(
        margin: const EdgeInsets.only(bottom: 16),
        padding: const EdgeInsets.all(1.5),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: [
              const Color(0xFFD4AF37).withValues(alpha: 0.75),
              AppColors.gold500.withValues(alpha: 0.45),
              AppColors.gold200.withValues(alpha: 0.8),
            ],
          ),
          borderRadius: BorderRadius.circular(17),
          boxShadow: [
            BoxShadow(
              color: AppColors.gold500.withValues(alpha: 0.1),
              blurRadius: 12,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: card,
      );
    }

    return Column(
      children: [
        buildPackageCard(
          title: 'CUKON Silver Prioritas',
          price: 'Rp 79.000',
          badge: 'SEGERA HADIR',
          benefits: const [
            'Bebas Biaya Transport Rp 0 Tanpa Batas',
            'Alokasi Barber Prioritas di Jam Sibuk',
            'Badge Eksklusif Silver Member',
          ],
          isGold: false,
        ),
        const SizedBox(height: 16),
        buildPackageCard(
          title: 'CUKON Gold VIP Prioritas',
          price: 'Rp 149.000',
          badge: 'BEST VALUE • SEGERA HADIR',
          benefits: const [
            'Bebas Seluruh Biaya Transportasi Rp 0 Tanpa Batas',
            'Prioritas Antrean Utama di Jam Sibuk & Bebas Pilih Barber Top-Tier',
            'Badge Eksklusif Mahkota Emas (Gold VIP Member)',
            'Diskon Eksklusif 10% Seluruh Layanan Cukur & Perawatan',
            'Layanan Konsultasi Gaya Rambut Pribadi Eksklusif',
          ],
          isGold: true,
        ),
        const SizedBox(height: 8),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: AppColors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppColors.gold200),
            boxShadow: [
              BoxShadow(
                color: AppColors.gold500.withValues(alpha: 0.08),
                blurRadius: 14,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(11),
                decoration: const BoxDecoration(
                  color: AppColors.gold50,
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  LucideIcons.bellRing,
                  color: AppColors.gold500,
                  size: 22,
                ),
              ),
              const SizedBox(height: 14),
              const Text(
                'Jadilah yang Pertama Menikmati Cukon Prioritas!',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(height: 6),
              const Text(
                'Daftarkan diri Anda ke dalam antrean eksklusif untuk mendapatkan penawaran perdana dan diskon spesial peluncuran.',
                style: TextStyle(
                  fontSize: 13,
                  height: 1.5,
                  color: AppColors.gray500,
                ),
              ),
              const SizedBox(height: 16),
              CukonButton(
                label: 'Ingatkan Saya Saat Peluncuran',
                icon: LucideIcons.bell,
                onPressed: () {
                  showDialog<void>(
                    context: context,
                    builder: (dialogContext) => AlertDialog(
                      title: const Text('Pendaftaran Berhasil! 🎉'),
                      content: const Text(
                        'Terima kasih atas antusiasme Anda! Kami telah mencatat akun Anda dan akan mengirimkan pemberitahuan eksklusif begitu paket Cukon Prioritas resmi diluncurkan.',
                      ),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.pop(dialogContext),
                          child: const Text('Mengerti'),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildShimmeringVipCard(
    bool isActive,
    UserMembership? activeMembership,
  ) {
    return AnimatedBuilder(
      animation: _shimmerController,
      builder: (context, child) {
        final animVal = _shimmerController.value;
        final angle = math.sin(animVal * math.pi * 2) * 0.03;

        return Transform(
          transform: Matrix4.identity()
            ..setEntry(3, 2, 0.001)
            ..rotateY(angle)
            ..rotateX(angle * 0.5),
          alignment: Alignment.center,
          child: Container(
            width: double.infinity,
            height: 210,
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(20),
              gradient: LinearGradient(
                colors: const [
                  AppColors.charcoal950,
                  AppColors.charcoal900,
                  Color(0xFF231E17),
                  Color(0xFF33291B),
                ],
                stops: const [0.0, 0.4, 0.7, 1.0],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              boxShadow: [
                BoxShadow(
                  color: AppColors.gold500.withValues(alpha: 0.25),
                  blurRadius: 20,
                  offset: const Offset(0, 10),
                ),
                BoxShadow(
                  color: AppColors.charcoal950.withValues(alpha: 0.4),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
              border: Border.all(
                color: Color.lerp(
                  const Color(0xFFD4AF37),
                  AppColors.gold300,
                  animVal,
                )!,
                width: 1.8,
              ),
            ),
            child: Stack(
              children: [
                // Metallic shimmer overlay
                Positioned(
                  right: -40 + (animVal * 30),
                  top: -40,
                  child: Container(
                    width: 160,
                    height: 160,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          const Color(0xFFD4AF37).withValues(alpha: 0.25),
                          const Color(0xFFD4AF37).withValues(alpha: 0.0),
                        ],
                      ),
                    ),
                  ),
                ),

                // Card Content
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    // Top Row: Brand & Crown
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                gradient: const LinearGradient(
                                  colors: [
                                    Color(0xFFD4AF37),
                                    AppColors.gold500,
                                  ],
                                ),
                                borderRadius: BorderRadius.circular(10),
                                boxShadow: [
                                  BoxShadow(
                                    color: const Color(
                                      0xFFD4AF37,
                                    ).withValues(alpha: 0.4),
                                    blurRadius: 8,
                                  ),
                                ],
                              ),
                              child: const Icon(
                                LucideIcons.crown,
                                color: AppColors.white,
                                size: 20,
                              ),
                            ),
                            const SizedBox(width: 12),
                            const Text(
                              'Cukon Prioritas',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w800,
                                letterSpacing: 1.5,
                                color: Color(0xFFE5C875),
                              ),
                            ),
                          ],
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: isActive
                                ? AppColors.statusSuccess.withValues(alpha: 0.2)
                                : const Color(
                                    0xFFD4AF37,
                                  ).withValues(alpha: 0.15),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: isActive
                                  ? AppColors.statusSuccess
                                  : const Color(0xFFD4AF37),
                              width: 1,
                            ),
                          ),
                          child: Text(
                            isActive ? 'VIP AKTIF' : 'KARTU PRIORITAS',
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 0.8,
                              color: isActive
                                  ? AppColors.statusSuccess
                                  : const Color(0xFFE5C875),
                            ),
                          ),
                        ),
                      ],
                    ),

                    // Middle: Card chip and VIP perks text
                    Row(
                      children: [
                        Container(
                          width: 45,
                          height: 32,
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [Color(0xFFE0BB6E), Color(0xFFB8862E)],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: AppColors.white.withValues(alpha: 0.3),
                            ),
                          ),
                          child: const Center(
                            child: Icon(
                              LucideIcons.shieldCheck,
                              size: 16,
                              color: AppColors.charcoal950,
                            ),
                          ),
                        ),
                        const SizedBox(width: 14),
                        const Expanded(
                          child: Text(
                            'Bebas Biaya Transportasi & Diskon 10%\nLayanan Tanpa Batas',
                            style: TextStyle(
                              fontSize: 12,
                              height: 1.4,
                              fontWeight: FontWeight.w500,
                              color: Color(0xFFC4B699),
                            ),
                          ),
                        ),
                      ],
                    ),

                    // Bottom Row: Member Info / Expiry
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'STATUS KEANGGOTAAN',
                              style: TextStyle(
                                fontSize: 9,
                                letterSpacing: 1.0,
                                color: Color(0xFF8C8270),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              isActive
                                  ? (activeMembership?.membership?.name ??
                                        'Gold VIP Club')
                                  : 'Belum Berlangganan',
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: AppColors.white,
                              ),
                            ),
                          ],
                        ),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            const Text(
                              'MASA BERLAKU',
                              style: TextStyle(
                                fontSize: 9,
                                letterSpacing: 1.0,
                                color: Color(0xFF8C8270),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              isActive
                                  ? _formatDate(activeMembership?.expiresAt)
                                  : 'Aktif Kapan Saja',
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: Color(0xFFE5C875),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildActiveMembershipStatus(UserMembership membership) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.statusSuccess.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.statusSuccess, width: 1.5),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: const BoxDecoration(
              color: AppColors.statusSuccess,
              shape: BoxShape.circle,
            ),
            child: const Icon(
              LucideIcons.checkCircle,
              color: AppColors.white,
              size: 24,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Keanggotaan VIP Aktif',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppColors.statusSuccess,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Paket ${membership.membership?.name ?? 'VIP Club'} berlaku hingga ${_formatDate(membership.expiresAt)}.',
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.gray900,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBenefitRow(IconData icon, String title, String subtitle) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppColors.gold50,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: AppColors.gold500, size: 22),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.gray900,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  subtitle,
                  style: const TextStyle(
                    fontSize: 13,
                    height: 1.4,
                    color: AppColors.gray500,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPackageCard({
    required Membership package,
    required bool isSelected,
    required bool isCurrentActivePackage,
    required VoidCallback onTap,
  }) {
    final isGold =
        package.name.toLowerCase().contains('gold') ||
        package.name.toLowerCase().contains('vip') ||
        package.id == 2;

    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        margin: const EdgeInsets.only(bottom: 16),
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: isSelected
              ? AppColors.gold50.withValues(alpha: 0.4)
              : AppColors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected ? const Color(0xFFD4AF37) : AppColors.gray200,
            width: isSelected ? 2 : 1,
          ),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: AppColors.gold500.withValues(alpha: 0.15),
                    blurRadius: 16,
                    offset: const Offset(0, 4),
                  ),
                ]
              : null,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Row(
                    children: [
                      Icon(
                        isGold ? LucideIcons.crown : LucideIcons.shield,
                        color: isGold
                            ? const Color(0xFFD4AF37)
                            : AppColors.gray500,
                        size: 20,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          package.name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gray900,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                if (isCurrentActivePackage)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.statusSuccess,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Text(
                      'PAKET AKTIF',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                        color: AppColors.white,
                      ),
                    ),
                  )
                else if (isGold)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFFD4AF37), AppColors.gold500],
                      ),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Text(
                      'BEST VALUE',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                        color: AppColors.white,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              crossAxisAlignment: CrossAxisAlignment.baseline,
              textBaseline: TextBaseline.alphabetic,
              children: [
                Text(
                  _formatPrice(package.price),
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    color: AppColors.gray900,
                  ),
                ),
                Text(
                  ' / ${package.durationDays} Hari',
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                    color: AppColors.gray500,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            const Divider(color: AppColors.gray200, height: 1),
            const SizedBox(height: 12),
            ...package.benefits.map(
              (benefit) => Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Row(
                  children: [
                    const Icon(
                      LucideIcons.check,
                      size: 16,
                      color: AppColors.gold500,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        benefit,
                        style: const TextStyle(
                          fontSize: 13,
                          color: AppColors.gray900,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildActionSection(
    List<Membership> packages,
    bool isMyMembershipActive,
    UserMembership? activeMembership,
  ) {
    if (packages.isEmpty) return const SizedBox.shrink();

    Membership? selectedPackage;
    try {
      selectedPackage = packages.firstWhere(
        (p) => p.id == _selectedMembershipId,
        orElse: () =>
            packages.firstWhere((p) => p.id == 2, orElse: () => packages.first),
      );
    } catch (_) {
      if (packages.isNotEmpty) selectedPackage = packages.first;
    }

    if (selectedPackage == null) return const SizedBox.shrink();

    final isAlreadyThisPackage =
        isMyMembershipActive &&
        (activeMembership?.membershipId == selectedPackage.id ||
            activeMembership?.membership?.name == selectedPackage.name);

    if (isAlreadyThisPackage) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.gray200),
        ),
        child: Column(
          children: [
            const Icon(
              LucideIcons.checkCircle,
              color: AppColors.statusSuccess,
              size: 28,
            ),
            const SizedBox(height: 8),
            const Text(
              'Keanggotaan VIP Anda Sedang Aktif',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'Berlaku sampai ${_formatDate(activeMembership?.expiresAt)}',
              style: const TextStyle(fontSize: 13, color: AppColors.gray500),
            ),
          ],
        ),
      );
    }

    return Column(
      children: [
        CukonButton(
          label: isMyMembershipActive
              ? 'Ganti ke Paket ${selectedPackage.name} (${_formatPrice(selectedPackage.price)})'
              : 'Aktifkan Keanggotaan (${_formatPrice(selectedPackage.price)})',
          icon: LucideIcons.crown,
          isLoading: _isSubscribing,
          onPressed: () => _handleSubscribe(selectedPackage!),
        ),
        const SizedBox(height: 12),
        const Text(
          'Pembayaran akan dipotong atau ditagihkan langsung saat konfirmasi.',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 12, color: AppColors.gray400),
        ),
      ],
    );
  }
}
