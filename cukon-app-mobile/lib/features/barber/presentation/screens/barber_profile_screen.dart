import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/customer_support_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../auth/presentation/screens/terms_conditions_screen.dart';
import '../barber_dispatch_provider.dart';
import '../../../customer/presentation/screens/edit_profile_screen.dart';

class BarberProfileScreen extends ConsumerWidget {
  const BarberProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final isOnline = ref.watch(barberDispatchProvider).isOnline;
    final user = authState is AuthSuccess ? authState.user : null;
    final name = user?['name'] as String? ?? 'Pegawai Barber';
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
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.gray200),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.charcoal950.withValues(
                              alpha: 0.12,
                            ),
                            blurRadius: 16,
                            offset: const Offset(0, 6),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          ClipOval(
                            child: SizedBox(
                              width: 60,
                              height: 60,
                              child: photoUrl.isNotEmpty
                                  ? Image.network(
                                      photoUrl,
                                      fit: BoxFit.cover,
                                      errorBuilder: (_, _, _) =>
                                          _profileInitial(name, fontSize: 24),
                                    )
                                  : _profileInitial(name, fontSize: 24),
                            ),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  name,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.gray900,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  displayPhone.isEmpty
                                      ? 'Nomor HP belum diatur'
                                      : displayPhone,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    color: AppColors.gray500,
                                  ),
                                ),
                                const SizedBox(height: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 9,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.statusSuccess.withValues(
                                      alpha: 0.1,
                                    ),
                                    borderRadius: BorderRadius.circular(20),
                                  ),
                                  child: const Text(
                                    'Pegawai Barber',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.statusSuccess,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          TextButton.icon(
                            onPressed: () => Navigator.of(context)
                                .push<void>(
                                  MaterialPageRoute<void>(
                                    builder: (_) => const EditProfileScreen(),
                                  ),
                                )
                                .then((_) {
                                  ref
                                      .read(authProvider.notifier)
                                      .refreshProfile();
                                }),
                            icon: const Icon(LucideIcons.pencil, size: 15),
                            label: const Text('Ubah'),
                            style: TextButton.styleFrom(
                              foregroundColor: AppColors.gold700,
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                              ),
                              visualDensity: VisualDensity.compact,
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
                                      'Status Akun',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: AppColors.gray500,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  isOnline ? 'Online' : 'Offline',
                                  style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: isOnline
                                        ? AppColors.statusSuccess
                                        : AppColors.gray500,
                                  ),
                                ),
                                Text(
                                  isOnline
                                      ? 'Siap Menerima Order'
                                      : 'Tidak Menerima Order',
                                  style: const TextStyle(
                                    fontSize: 10,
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

                    const Align(
                      alignment: Alignment.centerLeft,
                      child: Padding(
                        padding: EdgeInsets.only(left: 4, bottom: 8),
                        child: Text(
                          'Akun & Keamanan',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gold700,
                          ),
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
                          LucideIcons.userCheck,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Informasi Akun Pegawai',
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

                    // Menu Keamanan / Ubah Password
                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.lock,
                          size: 20,
                          color: AppColors.gold500,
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

                    const Align(
                      alignment: Alignment.centerLeft,
                      child: Padding(
                        padding: EdgeInsets.only(left: 4, bottom: 8),
                        child: Text(
                          'Informasi & Bantuan',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: AppColors.gold700,
                          ),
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

                    ListTile(
                      leading: Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(
                          LucideIcons.headset,
                          size: 20,
                          color: AppColors.gold500,
                        ),
                      ),
                      title: const Text(
                        'Bantuan & Hubungi Kantor',
                        style: TextStyle(
                          color: AppColors.gray900,
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      subtitle: const Text(
                        'Informasi kontak layanan Cukon',
                        style: TextStyle(
                          fontSize: 12,
                          color: AppColors.gray500,
                        ),
                      ),
                      trailing: const Icon(
                        LucideIcons.chevronRight,
                        color: AppColors.gray400,
                      ),
                      onTap: () => _showHelpDialog(context),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: const BorderSide(color: AppColors.gray200),
                      ),
                      tileColor: AppColors.white,
                    ),
                    const SizedBox(height: 20),

                    Padding(
                      padding: const EdgeInsets.only(top: 20, bottom: 24),
                      child: SizedBox(
                        width: double.infinity,
                        child: OutlinedButton.icon(
                          onPressed: () => _confirmLogout(context, ref),
                          icon: const Icon(LucideIcons.logOut, size: 16),
                          label: const Text('Keluar'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppColors.statusDanger,
                            side: BorderSide(
                              color: AppColors.statusDanger.withValues(
                                alpha: 0.45,
                              ),
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            backgroundColor: AppColors.white,
                          ),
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

  Widget _profileInitial(String name, {double fontSize = 32}) {
    return Container(
      color: AppColors.gold50,
      alignment: Alignment.center,
      child: Text(
        name.isNotEmpty ? name[0].toUpperCase() : 'B',
        style: TextStyle(
          fontSize: fontSize,
          fontWeight: FontWeight.w700,
          color: AppColors.gold700,
        ),
      ),
    );
  }

  Future<void> _confirmLogout(BuildContext context, WidgetRef ref) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Keluar dari Akun?'),
        content: const Text(
          'Apakah Anda yakin ingin keluar dari akun barber ini?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.statusDanger,
              foregroundColor: AppColors.white,
            ),
            child: const Text('Ya, Keluar'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await ref.read(authProvider.notifier).logout();
    }
  }

  void _showHelpDialog(BuildContext context) {
    showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Bantuan & Hubungi Kantor'),
        content: const Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Hubungi tim kantor Cukon untuk bantuan operasional barber.'),
            SizedBox(height: 14),
            Text(
              'WhatsApp: 0819 9060 8817\nEmail: coglinetech@gmail.com',
              style: TextStyle(
                fontSize: 13,
                color: AppColors.gray600,
                height: 1.5,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Tutup'),
          ),
          FilledButton.icon(
            onPressed: () {
              Navigator.pop(dialogContext);
              CustomerSupportHelper.openWhatsAppSupport(
                context: context,
                customTopic: 'operasional barber',
              );
            },
            icon: const Icon(LucideIcons.messageCircle, size: 16),
            label: const Text('Hubungi'),
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.gold500,
              foregroundColor: AppColors.white,
            ),
          ),
        ],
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
