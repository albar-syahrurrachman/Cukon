import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../auth/presentation/screens/terms_conditions_screen.dart';
import '../../../customer/presentation/screens/edit_profile_screen.dart';
import 'barber_wallet_screen.dart';

class BarberProfileScreen extends ConsumerWidget {
  const BarberProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final user = authState is AuthSuccess ? authState.user : null;
    final name = user?['name'] as String? ?? 'Pegawai Barber';
    final email = user?['email'] as String? ?? '';
    final phone = user?['phone'] as String? ?? '';
    final displayPhone = phone.startsWith('+62')
        ? '0${phone.substring(3)}'
        : phone.startsWith('62')
        ? '0${phone.substring(2)}'
        : phone;
    final photoUrl =
        user?['profile_photo_url']?.toString() ??
        user?['avatar_url']?.toString() ??
        '';

    final barberProfileMap = user?['barber_profile'] as Map<String, dynamic>?;
    final ratingAvgVal = barberProfileMap?['rating_avg'] ?? user?['rating_avg'];
    final ratingAvg =
        (ratingAvgVal is num
            ? ratingAvgVal.toDouble()
            : double.tryParse(ratingAvgVal?.toString() ?? '')) ??
        5.0;
    final ratingCountVal =
        barberProfileMap?['rating_count'] ?? user?['rating_count'];
    final ratingCount =
        (ratingCountVal is num
            ? ratingCountVal.toInt()
            : int.tryParse(ratingCountVal?.toString() ?? '')) ??
        0;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        body: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.zero,
          children: [
            Container(
              decoration: const BoxDecoration(
                gradient: AppColors.royalGoldGradient,
              ),
              child: SafeArea(
                bottom: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 46),
                  child: const Text(
                    'Profil Saya',
                    style: TextStyle(
                      color: AppColors.white,
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ),
            Transform.translate(
              offset: const Offset(0, -26),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Column(
                  children: [
                    // Header Profile Card
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.gray200),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.charcoal950.withOpacity(0.12),
                            blurRadius: 16,
                            offset: const Offset(0, 6),
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          Stack(
                            alignment: Alignment.bottomRight,
                            children: [
                              Container(
                                width: 88,
                                height: 88,
                                padding: const EdgeInsets.all(3),
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  border: Border.all(
                                    color: AppColors.gold300,
                                    width: 2,
                                  ),
                                  gradient: const LinearGradient(
                                    colors: [
                                      Color(0xFFD4AF37),
                                      AppColors.gold500,
                                    ],
                                  ),
                                ),
                                child: ClipOval(
                                  child: photoUrl.isNotEmpty
                                      ? Image.network(
                                          photoUrl,
                                          fit: BoxFit.cover,
                                          errorBuilder: (_, _, _) =>
                                              _profileInitial(name),
                                        )
                                      : _profileInitial(name),
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.all(4),
                                decoration: const BoxDecoration(
                                  color: AppColors.statusSuccess,
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(
                                  LucideIcons.check,
                                  size: 14,
                                  color: AppColors.white,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Text(
                            name,
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.w700,
                              color: AppColors.gray900,
                            ),
                          ),
                          if (email.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text(
                              email,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                          if (displayPhone.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text(
                              displayPhone,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                          const SizedBox(height: 10),

                          // Status Badge Terverifikasi
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 6,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.statusSuccess.withValues(
                                alpha: 0.1,
                              ),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                color: AppColors.statusSuccess.withValues(
                                  alpha: 0.3,
                                ),
                              ),
                            ),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  LucideIcons.shieldCheck,
                                  size: 14,
                                  color: AppColors.statusSuccess,
                                ),
                                SizedBox(width: 6),
                                Text(
                                  'Pegawai Barber',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.statusSuccess,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),

                    // Card Reputasi & Status Pegawai
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.gray200),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              children: [
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      LucideIcons.star,
                                      size: 18,
                                      color: AppColors.gold500,
                                    ),
                                    SizedBox(width: 4),
                                    Text(
                                      'Rating',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  ratingAvg.toStringAsFixed(1),
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gold700,
                                  ),
                                ),
                                Text(
                                  '$ratingCount ulasan',
                                  style: const TextStyle(
                                    fontSize: 11,
                                    color: AppColors.gray400,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            width: 1,
                            height: 40,
                            color: AppColors.gray200,
                          ),
                          Expanded(
                            child: Column(
                              children: [
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      LucideIcons.briefcase,
                                      size: 16,
                                      color: AppColors.gold500,
                                    ),
                                    SizedBox(width: 4),
                                    Text(
                                      'Status Mitra',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                const Text(
                                  'Aktif',
                                  style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.statusSuccess,
                                  ),
                                ),
                                const Text(
                                  'Karyawan Kantor',
                                  style: TextStyle(
                                    fontSize: 11,
                                    color: AppColors.gray500,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),

                    const Padding(
                      padding: EdgeInsets.only(left: 4, bottom: 8),
                      child: Text(
                        'Pengaturan & Layanan',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: AppColors.gold500,
                        ),
                      ),
                    ),

                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.userRoundPen,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Edit Profil',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      subtitle: const Text(
                        'Perbarui identitas akun pegawai',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray500,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () => Navigator.of(context)
                          .push<void>(
                            MaterialPageRoute<void>(
                              builder: (_) => const EditProfileScreen(),
                            ),
                          )
                          .then((_) {
                            ref.read(authProvider.notifier).refreshProfile();
                          }),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 10),

                    // Menu Kelola Akun & Profil
                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.userCheck,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Informasi & Kelola Akun',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      subtitle: const Text(
                        'Lihat identitas resmi pegawai, email, & nomor HP',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray500,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () => _showAccountDetailModal(context, user),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 10),

                    // Menu Rekap Setoran Kas
                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.banknote,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Rekap Setoran Kas',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      subtitle: const Text(
                        'Catatan kas tunai pelanggan & setoran ke kantor',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray500,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (context) => const BarberWalletScreen(),
                          ),
                        );
                      },
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 10),

                    // Menu Keamanan / Ubah Password
                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gray50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.lock,
                          size: 20,
                          color: AppColors.gray500,
                        ),
                      ),
                      title: const Text(
                        'Ganti Kata Sandi',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      subtitle: const Text(
                        'Perbarui kata sandi akun pegawai Anda',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray500,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () => _showChangePasswordModal(context, ref, user),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 20),

                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.fileText,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Syarat & Ketentuan',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () => Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const TermsAndConditionsScreen(),
                        ),
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 10),

                    // Menu Keluar
                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.statusDanger.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.logOut,
                          size: 20,
                          color: AppColors.statusDanger,
                        ),
                      ),
                      title: const Text(
                        'Keluar dari Akun',
                        style: TextStyle(
                          color: AppColors.statusDanger,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      onTap: () async {
                        final confirm = await showDialog<bool>(
                          context: context,
                          builder: (ctx) => AlertDialog(
                            title: const Text('Konfirmasi Keluar'),
                            content: const Text(
                              'Apakah Anda yakin ingin keluar dari akun pegawai ini?',
                            ),
                            actions: [
                              TextButton(
                                onPressed: () => Navigator.pop(ctx, false),
                                child: const Text('Batal'),
                              ),
                              TextButton(
                                onPressed: () => Navigator.pop(ctx, true),
                                child: const Text(
                                  'Ya, Keluar',
                                  style: TextStyle(
                                    color: AppColors.statusDanger,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        );
                        if (confirm == true) {
                          ref.read(authProvider.notifier).logout();
                        }
                      },
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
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

  Widget _profileInitial(String name) {
    return Container(
      color: AppColors.gold50,
      alignment: Alignment.center,
      child: Text(
        name.isNotEmpty ? name[0].toUpperCase() : 'B',
        style: const TextStyle(
          fontSize: 32,
          fontWeight: FontWeight.w700,
          color: AppColors.gold700,
        ),
      ),
    );
  }

  void _showAccountDetailModal(
    BuildContext context,
    Map<String, dynamic>? user,
  ) {
    final name = user?['name'] as String? ?? 'Pegawai Barber';
    final email = user?['email'] as String? ?? 'Belum diatur';
    final phone = user?['phone'] as String? ?? 'Belum diatur';
    final id = user?['id']?.toString() ?? '-';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => Container(
        decoration: const BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        padding: const EdgeInsets.all(20),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppColors.gray200,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Detail Informasi Akun Pegawai',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Data resmi akun yang terdaftar pada platform CUKON',
                style: TextStyle(fontSize: 12, color: AppColors.gray500),
              ),
              const SizedBox(height: 20),

              _buildInfoRow('ID Pegawai', '#$id', LucideIcons.badgeCheck),
              _buildInfoRow('Nama Lengkap', name, LucideIcons.user),
              _buildInfoRow('Nomor Telepon', phone, LucideIcons.phone),
              _buildInfoRow('Email', email, LucideIcons.mail),
              _buildInfoRow(
                'Status Pegawai',
                'Karyawan Kantor Cukon',
                LucideIcons.briefcase,
              ),
              _buildInfoRow(
                'Sistem Pendapatan',
                'Gaji Resmi Kantor',
                LucideIcons.badgeCheck,
              ),
              _buildInfoRow(
                'Status Akun',
                'Aktif & Terverifikasi',
                LucideIcons.checkCircle,
                color: AppColors.statusSuccess,
              ),

              const SizedBox(height: 20),
              CukonButton(
                label: 'Tutup',
                onPressed: () => Navigator.pop(context),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildInfoRow(
    String label,
    String value,
    IconData icon, {
    Color? color,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: AppColors.gray50,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: AppColors.gray200),
        ),
        child: Row(
          children: [
            Icon(icon, size: 18, color: color ?? AppColors.gray500),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.gray400,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    value,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: color ?? AppColors.gray900,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showChangePasswordModal(
    BuildContext context,
    WidgetRef ref,
    Map<String, dynamic>? user,
  ) {
    final oldPasswordCtrl = TextEditingController();
    final newPasswordCtrl = TextEditingController();
    final confirmPasswordCtrl = TextEditingController();
    bool isLoading = false;
    String? errorMessage;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (context, setStateModal) {
          final bottomInset = MediaQuery.of(context).viewInsets.bottom;
          final email = user?['email'] as String? ?? '';

          Future<void> submitChange() async {
            if (oldPasswordCtrl.text.isEmpty || newPasswordCtrl.text.isEmpty) {
              setStateModal(() => errorMessage = 'Semua bidang wajib diisi.');
              return;
            }
            if (newPasswordCtrl.text != confirmPasswordCtrl.text) {
              setStateModal(
                () => errorMessage = 'Konfirmasi kata sandi tidak cocok.',
              );
              return;
            }
            setStateModal(() {
              isLoading = true;
              errorMessage = null;
            });

            try {
              await ref
                  .read(authProvider.notifier)
                  .enforceChangePassword(
                    email,
                    oldPasswordCtrl.text,
                    newPasswordCtrl.text,
                    confirmPasswordCtrl.text,
                  );
              if (context.mounted) {
                CukonNotification.showSuccess(
                  context,
                  message: 'Kata sandi berhasil diperbarui!',
                );
                Navigator.pop(context);
              }
            } catch (e) {
              if (context.mounted) {
                setStateModal(() {
                  isLoading = false;
                  errorMessage = e.toString();
                });
              }
            }
          }

          return Container(
            decoration: const BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
            ),
            padding: EdgeInsets.fromLTRB(20, 20, 20, 20 + bottomInset),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: AppColors.gray200,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  const Text(
                    'Ubah Kata Sandi',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: AppColors.gray900,
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Masukkan kata sandi lama dan baru untuk mengamankan akun pegawai Anda',
                    style: TextStyle(fontSize: 12, color: AppColors.gray500),
                  ),
                  const SizedBox(height: 16),

                  TextField(
                    controller: oldPasswordCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Kata Sandi Lama',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: newPasswordCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Kata Sandi Baru',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: confirmPasswordCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Konfirmasi Kata Sandi Baru',
                      border: OutlineInputBorder(),
                    ),
                  ),

                  if (errorMessage != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      errorMessage!,
                      style: const TextStyle(
                        color: AppColors.statusDanger,
                        fontSize: 12,
                      ),
                    ),
                  ],

                  const SizedBox(height: 20),
                  CukonButton(
                    label: 'Simpan Perubahan Kata Sandi',
                    isLoading: isLoading,
                    onPressed: isLoading ? null : submitChange,
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
