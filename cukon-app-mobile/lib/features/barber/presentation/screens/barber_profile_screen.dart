import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../auth/presentation/screens/terms_conditions_screen.dart';
import '../../../customer/presentation/screens/change_password_screen.dart';
import '../../../customer/presentation/screens/edit_profile_screen.dart';
import '../barber_dispatch_provider.dart';
import 'barber_account_info_screen.dart';
import 'barber_support_screen.dart';

class BarberProfileScreen extends ConsumerStatefulWidget {
  const BarberProfileScreen({super.key});

  @override
  ConsumerState<BarberProfileScreen> createState() =>
      _BarberProfileScreenState();
}

class _BarberProfileScreenState extends ConsumerState<BarberProfileScreen> {
  bool _isUploadingPhoto = false;
  int? _photoCacheBuster;
  Map<String, dynamic> _profileOverrides = const {};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(authProvider.notifier).fetchProfile();
    });
  }

  void _advancePhotoCacheBuster() {
    setState(() {
      _photoCacheBuster = DateTime.now().millisecondsSinceEpoch;
    });
  }

  void _showPhotoMessage(String message, {bool isError = false}) {
    if (!mounted) return;
    if (isError) {
      CukonNotification.showError(context, message: message);
    } else {
      CukonNotification.showSuccess(context, message: message);
    }
  }

  Future<void> _pickAndUploadPhoto(
    Map<String, dynamic>? user, {
    required ImageSource source,
  }) async {
    if (_isUploadingPhoto) return;

    String? croppedImagePath;
    String? compressedImagePath;

    try {
      final image = await ImagePicker().pickImage(source: source);
      if (image == null || !mounted) return;

      final croppedImage = await ImageCropper().cropImage(
        sourcePath: image.path,
        aspectRatio: const CropAspectRatio(ratioX: 1, ratioY: 1),
        uiSettings: [
          AndroidUiSettings(
            toolbarTitle: 'Sesuaikan Foto Barber',
            toolbarColor: AppColors.gold500,
            toolbarWidgetColor: AppColors.white,
            lockAspectRatio: true,
            aspectRatioPresets: [CropAspectRatioPreset.square],
          ),
        ],
      );
      if (croppedImage == null || !mounted) return;

      croppedImagePath = croppedImage.path;
      compressedImagePath = '${croppedImage.path}_compressed.jpg';
      final compressedImage = await FlutterImageCompress.compressAndGetFile(
        croppedImage.path,
        compressedImagePath,
        minWidth: 1024,
        minHeight: 1024,
        quality: 80,
        format: CompressFormat.jpeg,
      );
      if (compressedImage == null) {
        throw StateError('Gagal mengompres foto profil.');
      }
      compressedImagePath = compressedImage.path;

      setState(() => _isUploadingPhoto = true);
      final response = await ref
          .read(barberRepositoryProvider)
          .updateProfilePhoto(photoPath: compressedImage.path);
      if (!mounted) return;

      setState(() => _isUploadingPhoto = false);
      if (response['success'] != true) {
        _showPhotoMessage(
          response['message']?.toString() ?? 'Gagal mengunggah foto profil.',
          isError: true,
        );
        return;
      }

      final updatedData = Map<String, dynamic>.from(response['data'] as Map);
      final photoUrl = updatedData['photo_url'] ?? response['photo_url'];
      if (photoUrl == null || photoUrl.toString().trim().isEmpty) {
        _showPhotoMessage('Foto terunggah namun URL foto tidak valid.');
        return;
      }

      final updatedUser = {
        ...?user,
        ...updatedData,
        'photo_url': photoUrl.toString(),
      };
      await ref.read(authProvider.notifier).updateUser(updatedUser);
      await CachedNetworkImage.evictFromCache(photoUrl.toString());
      PaintingBinding.instance.imageCache.clear();
      if (!mounted) return;
      setState(() {
        _profileOverrides = {..._profileOverrides, ...updatedUser};
        _advancePhotoCacheBuster();
      });
      _showPhotoMessage('Foto profil barber berhasil diperbarui.');
    } catch (error) {
      if (!mounted) return;
      setState(() => _isUploadingPhoto = false);
      _showPhotoMessage(
        'Gagal memilih atau mengunggah foto: $error',
        isError: true,
      );
    } finally {
      for (final path in [croppedImagePath, compressedImagePath]) {
        if (path == null) continue;
        try {
          final file = File(path);
          if (file.existsSync()) file.deleteSync();
        } catch (_) {}
      }
    }
  }

  void _showPhotoSourcePicker(Map<String, dynamic>? user) {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (bottomSheetContext) => Container(
        decoration: const BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                margin: const EdgeInsets.only(bottom: 20),
                decoration: BoxDecoration(
                  color: AppColors.gray200,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const Text(
              'Foto Profil Barber',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'Gunakan foto resmi & rapi agar pelanggan dan admin dapat mengenali Anda.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                color: AppColors.gray500,
              ),
            ),
            const SizedBox(height: 24),
            _PhotoOptionTile(
              icon: LucideIcons.camera,
              title: 'Ambil Foto dari Kamera',
              subtitle: 'Buka kamera langsung untuk foto selfie baru',
              onTap: () {
                Navigator.of(bottomSheetContext).pop();
                _pickAndUploadPhoto(user, source: ImageSource.camera);
              },
            ),
            const SizedBox(height: 12),
            _PhotoOptionTile(
              icon: LucideIcons.image,
              title: 'Pilih dari Galeri',
              subtitle: 'Pilih file foto yang sudah tersimpan di perangkat',
              onTap: () {
                Navigator.of(bottomSheetContext).pop();
                _pickAndUploadPhoto(user, source: ImageSource.gallery);
              },
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final isOnline = ref.watch(barberDispatchProvider).isOnline;
    final rawUser = authState is AuthSuccess ? authState.user : null;
    final user = rawUser != null ? {...rawUser, ..._profileOverrides} : null;
    final name = user?['name'] as String? ?? 'Pegawai Barber';
    final phone = user?['phone'] as String? ?? '';
    final displayPhone = phone.startsWith('+62')
        ? '0${phone.substring(3)}'
        : phone.startsWith('62')
        ? '0${phone.substring(2)}'
        : phone;
    final photoUrl =
        user?['photo_url']?.toString() ??
        user?['profile_photo_url']?.toString() ??
        user?['avatar_url']?.toString() ??
        user?['avatar']?.toString() ??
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
        body: RefreshIndicator(
          color: AppColors.gold500,
          onRefresh: () async {
            await ref.read(authProvider.notifier).fetchProfile();
            if (!mounted) return;
            setState(() {
              _profileOverrides = const {};
              _advancePhotoCacheBuster();
            });
          },
          child: ListView(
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
                          GestureDetector(
                            onTap: _isUploadingPhoto
                                ? null
                                : () => _showPhotoSourcePicker(user),
                            child: Stack(
                              clipBehavior: Clip.none,
                              children: [
                                Container(
                                  width: 64,
                                  height: 64,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: AppColors.gold300,
                                      width: 2,
                                    ),
                                    boxShadow: [
                                      BoxShadow(
                                        color: AppColors.charcoal950.withValues(
                                          alpha: 0.1,
                                        ),
                                        blurRadius: 8,
                                        offset: const Offset(0, 3),
                                      ),
                                    ],
                                  ),
                                  child: ClipOval(
                                    child: photoUrl.isNotEmpty
                                        ? CachedNetworkImage(
                                            imageUrl: photoUrl,
                                            cacheKey: _photoCacheBuster != null
                                                ? '$photoUrl-$_photoCacheBuster'
                                                : photoUrl,
                                            fit: BoxFit.cover,
                                            placeholder: (_, _) =>
                                                _profileInitial(name, fontSize: 22),
                                            errorWidget: (_, _, _) =>
                                                _profileInitial(name, fontSize: 22),
                                          )
                                        : _profileInitial(name, fontSize: 22),
                                  ),
                                ),
                                Positioned(
                                  right: -2,
                                  bottom: -2,
                                  child: Container(
                                    width: 26,
                                    height: 26,
                                    decoration: BoxDecoration(
                                      color: AppColors.white,
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: AppColors.gold300,
                                        width: 1.5,
                                      ),
                                      boxShadow: [
                                        BoxShadow(
                                          color: Colors.black.withValues(
                                            alpha: 0.15,
                                          ),
                                          blurRadius: 4,
                                          offset: const Offset(0, 2),
                                        ),
                                      ],
                                    ),
                                    alignment: Alignment.center,
                                    child: _isUploadingPhoto
                                        ? const SizedBox(
                                            width: 14,
                                            height: 14,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 2,
                                              valueColor:
                                                  AlwaysStoppedAnimation<Color>(
                                                AppColors.gold500,
                                              ),
                                            ),
                                          )
                                        : const Icon(
                                            LucideIcons.camera,
                                            size: 13,
                                            color: AppColors.gold700,
                                          ),
                                  ),
                                ),
                              ],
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
                                .push<dynamic>(
                                  MaterialPageRoute<dynamic>(
                                    builder: (_) => const EditProfileScreen(),
                                  ),
                                )
                                .then((result) {
                                  if (result is Map<String, dynamic> && mounted) {
                                    setState(() {
                                      _profileOverrides = {..._profileOverrides, ...result};
                                      _advancePhotoCacheBuster();
                                    });
                                  }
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
                      onTap: () => Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const BarberAccountInfoScreen(),
                        ),
                      ),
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
                      onTap: () => Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const ChangePasswordScreen(),
                        ),
                      ),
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
                      onTap: () => Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const BarberSupportScreen(),
                        ),
                      ),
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
                          onPressed: () => _confirmLogout(context),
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

  Future<void> _confirmLogout(BuildContext context) async {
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
}


class _PhotoOptionTile extends StatelessWidget {
  const _PhotoOptionTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.gray50,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: AppColors.gold100,
                  borderRadius: BorderRadius.circular(12),
                ),
                alignment: Alignment.center,
                child: Icon(icon, color: AppColors.gold700, size: 22),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.gray900,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      subtitle,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.gray500,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              const Icon(
                LucideIcons.chevronRight,
                size: 18,
                color: AppColors.gray400,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
