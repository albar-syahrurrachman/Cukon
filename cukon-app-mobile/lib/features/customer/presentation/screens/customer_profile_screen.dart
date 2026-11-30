import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../membership/presentation/providers/membership_provider.dart';
import 'customer_about_screen.dart';
import 'customer_account_settings_screen.dart';
import 'edit_profile_screen.dart';
import 'customer_permissions_screen.dart';
import 'customer_service_screen.dart';

class CustomerProfileScreen extends ConsumerStatefulWidget {
  const CustomerProfileScreen({super.key, this.isActive = true});

  final bool isActive;

  @override
  ConsumerState<CustomerProfileScreen> createState() =>
      _CustomerProfileScreenState();
}

class _CustomerProfileScreenState extends ConsumerState<CustomerProfileScreen>
    with TickerProviderStateMixin {
  Map<String, dynamic> _profileOverrides = {};
  int _photoCacheBuster = DateTime.now().millisecondsSinceEpoch;
  bool _isUploadingPhoto = false;
  late final AnimationController _entranceController;
  late final Animation<double> _fadeIn;
  late final Animation<Offset> _slideIn;

  @override
  void initState() {
    super.initState();
    _entranceController = AnimationController(
      duration: const Duration(milliseconds: 400),
      vsync: this,
    );
    _fadeIn = CurvedAnimation(
      parent: _entranceController,
      curve: Curves.easeOut,
    );
    _slideIn = Tween<Offset>(begin: const Offset(0, 0.05), end: Offset.zero)
        .animate(
          CurvedAnimation(
            parent: _entranceController,
            curve: Curves.easeOutCubic,
          ),
        );
    _entranceController.forward();
    if (widget.isActive) Future.microtask(_refreshProfile);
  }

  @override
  void didUpdateWidget(covariant CustomerProfileScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (!oldWidget.isActive && widget.isActive) _refreshProfile();
  }

  Future<void> _refreshProfile() async {
    try {
      final refreshed = await ref.read(authProvider.notifier).refreshProfile();
      if (!mounted || !refreshed) return;
      setState(() {
        _profileOverrides = {};
        _advancePhotoCacheBuster();
      });
    } catch (error, stackTrace) {
      debugPrint('Optional customer profile refresh failed: $error');
      debugPrintStack(stackTrace: stackTrace);
    }
  }

  Future<void> _showLogoutConfirmation(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      barrierDismissible: true,
      builder: (dialogContext) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        backgroundColor: AppColors.white,
        insetPadding: const EdgeInsets.symmetric(horizontal: 28),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 28, 24, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  color: AppColors.statusDanger.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  LucideIcons.logOut,
                  color: AppColors.statusDanger,
                  size: 28,
                ),
              ),
              const SizedBox(height: 20),
              const Text(
                'Keluar dari Akun?',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.gray900,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Apakah Anda yakin ingin keluar dari akun CUKON? Anda harus masuk kembali untuk memesan layanan.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 13,
                  color: AppColors.gray600,
                  height: 1.5,
                ),
              ),
              const SizedBox(height: 24),
              Row(
                children: [
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: OutlinedButton(
                        onPressed: () => Navigator.of(dialogContext).pop(false),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.gray700,
                          side: const BorderSide(color: AppColors.gray300),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text(
                          'Batal',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: FilledButton(
                        onPressed: () => Navigator.of(dialogContext).pop(true),
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.statusDanger,
                          foregroundColor: AppColors.white,
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text(
                          'Ya, Keluar',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );

    if (confirmed == true && context.mounted) {
      ref.read(authProvider.notifier).logout();
    }
  }

  void _advancePhotoCacheBuster() {
    final now = DateTime.now().millisecondsSinceEpoch;
    _photoCacheBuster = now > _photoCacheBuster ? now : _photoCacheBuster + 1;
  }

  String _formatPhoneNumber(String raw) {
    final cleaned = raw.trim();
    if (cleaned.startsWith('+62')) return '0${cleaned.substring(3)}';
    if (cleaned.startsWith('62')) return '0${cleaned.substring(2)}';
    return cleaned;
  }

  void _showPrioritasComingSoonDialog(BuildContext context) {
    showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        contentPadding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                color: AppColors.gold50,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppColors.gold100),
              ),
              child: const Icon(
                LucideIcons.crown,
                size: 28,
                color: AppColors.gold500,
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Cukon Prioritas Segera Hadir!',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
            const SizedBox(height: 10),
            const Text(
              'Layanan keanggotaan Cukon Prioritas sedang dalam tahap persiapan '
              'dan akan segera hadir. Nantikan diskon eksklusif, bebas biaya '
              'transport, dan alokasi barber prioritas di pembaruan aplikasi '
              'mendatang!',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                height: 1.5,
                color: AppColors.gray600,
              ),
            ),
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: () => Navigator.of(ctx).pop(),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.gold500,
                  foregroundColor: AppColors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
                child: const Text(
                  'Mengerti',
                  style: TextStyle(fontWeight: FontWeight.w600),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openTroliaWithSso() async {
    String? ticket;
    try {
      ticket = await ref.read(authProvider.notifier).createSsoTicket();
    } catch (error, stackTrace) {
      debugPrint('Unable to create SSO ticket: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      CukonNotification.showError(
        context,
        message:
            'Gagal membuat tiket SSO. Periksa koneksi atau sesi akun Anda.',
      );
      return;
    }

    if (!mounted) return;
    if (ticket == null || ticket.isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Tiket SSO tidak dapat dibuat. Silakan coba lagi.',
      );
      return;
    }

    final troliaUri = Uri.parse('trolia://sso-login?ticket=$ticket');

    var launched = false;
    try {
      launched = await launchUrl(
        troliaUri,
        mode: LaunchMode.externalApplication,
      );
    } catch (error) {
      debugPrint('Direct app launch error: $error');
    }

    if (launched) return;

    try {
      final webUri = Uri.parse('https://panduan.trolia.coglinetech.com');
      final webLaunched = await launchUrl(
        webUri,
        mode: LaunchMode.externalApplication,
      );
      if (!webLaunched && mounted) {
        CukonNotification.showError(
          context,
          message: 'Aplikasi Trolia belum terpasang di perangkat ini.',
        );
      }
    } catch (error) {
      if (!mounted) return;
      CukonNotification.showError(
        context,
        message: 'Aplikasi Trolia belum terpasang di perangkat ini.',
      );
    }
  }

  @override
  void dispose() {
    _entranceController.dispose();
    super.dispose();
  }

  Future<void> _pickAndUploadPhoto(Map<String, dynamic>? user) async {
    if (_isUploadingPhoto) return;

    String? croppedImagePath;
    String? compressedImagePath;

    try {
      final image = await ImagePicker().pickImage(source: ImageSource.gallery);
      if (image == null || !mounted) return;

      final croppedImage = await ImageCropper().cropImage(
        sourcePath: image.path,
        aspectRatio: const CropAspectRatio(ratioX: 1, ratioY: 1),
        uiSettings: [
          AndroidUiSettings(
            toolbarTitle: 'Sesuaikan Foto',
            toolbarColor: AppColors.gold500,
            toolbarWidgetColor: AppColors.white,
            lockAspectRatio: true,
            aspectRatioPresets: [CropAspectRatioPreset.square],
          ),
        ],
      );
      if (croppedImage == null) return;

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
      final response = await ProfileService(
        ref.read(dioClientProvider),
      ).updateProfilePhoto(photoPath: compressedImage.path);
      if (!mounted) return;

      setState(() => _isUploadingPhoto = false);
      if (response['success'] != true) {
        _showPhotoMessage(
          response['message']?.toString() ?? 'Gagal mengunggah foto profil.',
          isError: true,
        );
        return;
      }

      final updatedData = Map<String, dynamic>.from(response['data']);
      final photoUrl = updatedData['photo_url'] ?? response['photo_url'];
      if (photoUrl == null || photoUrl.toString().trim().isEmpty) {
        _showPhotoMessage('Foto terunggah tetapi URL foto tidak ditemukan.');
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
      _showPhotoMessage('Foto profil berhasil diperbarui.');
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
          if (await file.exists()) await file.delete();
        } catch (error) {
          debugPrint('Failed to remove temporary profile image: $error');
        }
      }
    }
  }

  void _showPhotoMessage(String message, {bool isError = false}) {
    if (isError) {
      CukonNotification.showError(context, message: message);
    } else {
      CukonNotification.showSuccess(context, message: message);
    }
  }

  Widget _initialAvatar(String name) {
    return Container(
      width: 64,
      height: 64,
      alignment: Alignment.center,
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFFD4AF37), AppColors.gold500],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Text(
        name.isNotEmpty ? name[0].toUpperCase() : 'C',
        style: const TextStyle(
          fontSize: 28,
          fontWeight: FontWeight.w700,
          color: AppColors.white,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final authUser = authState is AuthSuccess ? authState.user : null;
    final user = authUser == null ? null : {...authUser, ..._profileOverrides};
    final name = user?['name'] as String? ?? 'Pelanggan';
    final email = user?['email'] as String? ?? '';
    final phone = user?['phone'] as String? ?? '';
    final photoUrl = (user?['photo_url']?.toString().trim().isNotEmpty == true
            ? user!['photo_url'].toString().trim()
            : (user?['profile_photo_url']?.toString().trim().isNotEmpty == true
                ? user!['profile_photo_url'].toString().trim()
                : (user?['avatar_url']?.toString().trim().isNotEmpty == true
                    ? user!['avatar_url'].toString().trim()
                    : (user?['avatar']?.toString().trim().isNotEmpty == true
                        ? user!['avatar'].toString().trim()
                        : ''))));
    final myMembershipState = ref.watch(myMembershipProvider);
    final isVipActive = myMembershipState.isActive;

    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: AnnotatedRegion<SystemUiOverlayStyle>(
        value: const SystemUiOverlayStyle(
          statusBarColor: Colors.transparent,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        child: FadeTransition(
          opacity: _fadeIn,
          child: SlideTransition(
            position: _slideIn,
            child: RefreshIndicator(
              onRefresh: _refreshProfile,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: EdgeInsets.zero,
                children: [
                  // ── Hero Header ───────────────────────────────────────────
                  Container(
                    decoration: const BoxDecoration(
                      gradient: AppColors.royalGoldGradient,
                    ),
                    child: SafeArea(
                      bottom: false,
                      child: Container(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
                        child: Column(
                          children: [
                            const Align(
                              alignment: Alignment.centerLeft,
                              child: Text(
                                'Profil Saya',
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.white,
                                ),
                              ),
                            ),
                            const SizedBox(height: 20),

                            // Avatar Row
                            Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: AppColors.white,
                                borderRadius: BorderRadius.circular(18),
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
                                  SizedBox(
                                    width: 64,
                                    height: 64,
                                    child: Stack(
                                      clipBehavior: Clip.none,
                                      children: [
                                        Container(
                                          width: 64,
                                          height: 64,
                                          decoration: BoxDecoration(
                                            gradient: const LinearGradient(
                                              colors: [
                                                Color(0xFFD4AF37),
                                                AppColors.gold500,
                                              ],
                                              begin: Alignment.topLeft,
                                              end: Alignment.bottomRight,
                                            ),
                                            borderRadius: BorderRadius.circular(
                                              20,
                                            ),
                                            boxShadow: [
                                              BoxShadow(
                                                color: AppColors.gold500
                                                    .withValues(alpha: 0.3),
                                                blurRadius: 10,
                                                offset: const Offset(0, 4),
                                              ),
                                            ],
                                          ),
                                          alignment: Alignment.center,
                                          child: ClipRRect(
                                            borderRadius: BorderRadius.circular(
                                              20,
                                            ),
                                            child: photoUrl.isNotEmpty
                                                ? CachedNetworkImage(
                                                    imageUrl: photoUrl,
                                                    cacheKey:
                                                        '$photoUrl-$_photoCacheBuster',
                                                    width: 64,
                                                    height: 64,
                                                    fit: BoxFit.cover,
                                                    placeholder: (_, _) =>
                                                        _initialAvatar(name),
                                                    errorWidget: (_, _, _) =>
                                                        _initialAvatar(name),
                                                  )
                                                : _initialAvatar(name),
                                          ),
                                        ),
                                        Positioned(
                                          right: -5,
                                          bottom: -5,
                                          child: Material(
                                            color: AppColors.white,
                                            shape: const CircleBorder(),
                                            child: InkWell(
                                              customBorder:
                                                  const CircleBorder(),
                                              onTap: _isUploadingPhoto
                                                  ? null
                                                  : () => _pickAndUploadPhoto(
                                                      user,
                                                    ),
                                              child: SizedBox(
                                                width: 28,
                                                height: 28,
                                                child: Center(
                                                  child: _isUploadingPhoto
                                                      ? const SizedBox(
                                                          width: 16,
                                                          height: 16,
                                                          child:
                                                              CircularProgressIndicator(
                                                                strokeWidth: 2,
                                                              ),
                                                        )
                                                      : const Icon(
                                                          LucideIcons.camera,
                                                          size: 15,
                                                          color:
                                                              AppColors.gray700,
                                                        ),
                                                ),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 16),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        InkWell(
                                          borderRadius: BorderRadius.circular(
                                            20,
                                          ),
                                          onTap: () => Navigator.of(context)
                                              .push<void>(
                                                MaterialPageRoute<void>(
                                                  builder: (_) =>
                                                      const EditProfileScreen(),
                                                ),
                                              )
                                              .then((_) => _refreshProfile()),
                                          child: Padding(
                                            padding: const EdgeInsets.symmetric(
                                              vertical: 3,
                                            ),
                                            child: Row(
                                              children: [
                                                Expanded(
                                                  child: Text(
                                                    name,
                                                    style: const TextStyle(
                                                      fontSize: 18,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                      color: AppColors.gray900,
                                                    ),
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                  ),
                                                ),
                                                const SizedBox(width: 8),
                                                Container(
                                                  padding:
                                                      const EdgeInsets.symmetric(
                                                        horizontal: 9,
                                                        vertical: 5,
                                                      ),
                                                  decoration: BoxDecoration(
                                                    color: AppColors.gold50,
                                                    borderRadius:
                                                        BorderRadius.circular(
                                                          20,
                                                        ),
                                                    border: Border.all(
                                                      color: AppColors.gold100,
                                                    ),
                                                  ),
                                                  child: const Row(
                                                    mainAxisSize:
                                                        MainAxisSize.min,
                                                    children: [
                                                      Icon(
                                                        LucideIcons.pencil,
                                                        size: 12,
                                                        color:
                                                            AppColors.gold700,
                                                      ),
                                                      SizedBox(width: 4),
                                                      Text(
                                                        'Ubah',
                                                        style: TextStyle(
                                                          color:
                                                              AppColors.gold700,
                                                          fontSize: 11,
                                                          fontWeight:
                                                              FontWeight.w700,
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),
                                        if (email.isNotEmpty) ...[
                                          const SizedBox(height: 2),
                                          Text(
                                            email,
                                            style: const TextStyle(
                                              fontSize: 13,
                                              color: AppColors.gray500,
                                            ),
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ],
                                        if (phone.isNotEmpty) ...[
                                          const SizedBox(height: 2),
                                          Text(
                                            _formatPhoneNumber(phone),
                                            style: const TextStyle(
                                              fontSize: 13,
                                              color: AppColors.gray500,
                                            ),
                                          ),
                                        ],
                                        const SizedBox(height: 6),
                                        if (isVipActive)
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 10,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              gradient: const LinearGradient(
                                                colors: [
                                                  Color(0xFFD4AF37),
                                                  AppColors.gold500,
                                                ],
                                              ),
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              boxShadow: [
                                                BoxShadow(
                                                  color: AppColors.gold500
                                                      .withValues(alpha: 0.3),
                                                  blurRadius: 6,
                                                  offset: const Offset(0, 2),
                                                ),
                                              ],
                                            ),
                                            child: const Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                Icon(
                                                  LucideIcons.crown,
                                                  size: 12,
                                                  color: AppColors.white,
                                                ),
                                                SizedBox(width: 4),
                                                Text(
                                                  '👑 Cukon Prioritas',
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w700,
                                                    color: AppColors.white,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          )
                                        else
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 10,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              color: AppColors.gold50,
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              border: Border.all(
                                                color: AppColors.gold300,
                                                width: 1,
                                              ),
                                            ),
                                            child: const Text(
                                              'Pelanggan',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                                color: AppColors.gold700,
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  // ── Membership Banner ─────────────────────────────────────
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                    child: GestureDetector(
                      onTap: () => _showPrioritasComingSoonDialog(context),
                      child: Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFF1F1C16), Color(0xFF2B2620)],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                            color: const Color(
                              0xFFD4AF37,
                            ).withValues(alpha: 0.6),
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.charcoal950.withValues(
                                alpha: 0.12,
                              ),
                              blurRadius: 12,
                              offset: const Offset(0, 5),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 48,
                              height: 48,
                              decoration: BoxDecoration(
                                gradient: const LinearGradient(
                                  colors: [
                                    Color(0xFFE5C875),
                                    AppColors.gold500,
                                  ],
                                  begin: Alignment.topLeft,
                                  end: Alignment.bottomRight,
                                ),
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: const Icon(
                                LucideIcons.crown,
                                color: AppColors.gold900,
                                size: 24,
                              ),
                            ),
                            const SizedBox(width: 14),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 4,
                                    crossAxisAlignment:
                                        WrapCrossAlignment.center,
                                    children: [
                                      Text(
                                        isVipActive
                                            ? 'Cukon Prioritas (VIP)'
                                            : 'Cukon Prioritas',
                                        style: const TextStyle(
                                          color: Color(0xFFE5C875),
                                          fontSize: 15,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 8,
                                          vertical: 3,
                                        ),
                                        decoration: BoxDecoration(
                                          color: const Color(
                                            0xFFE5C875,
                                          ).withValues(alpha: 0.14),
                                          borderRadius: BorderRadius.circular(
                                            20,
                                          ),
                                          border: Border.all(
                                            color: const Color(
                                              0xFFE5C875,
                                            ).withValues(alpha: 0.35),
                                          ),
                                        ),
                                        child: Text(
                                          isVipActive
                                              ? 'AKTIF'
                                              : 'SEGERA HADIR',
                                          style: const TextStyle(
                                            color: Color(0xFFE5C875),
                                            fontSize: 9,
                                            fontWeight: FontWeight.w700,
                                            letterSpacing: 0.4,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 5),
                                  Text(
                                    isVipActive
                                        ? 'Layanan prioritas & promo eksklusif aktif'
                                        : 'Layanan barber prioritas & promo eksklusif',
                                    style: const TextStyle(
                                      color: Color(0xFFC4B699),
                                      fontSize: 12,
                                      height: 1.35,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            const Icon(
                              LucideIcons.chevronRight,
                              color: Color(0xFFE5C875),
                              size: 20,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),

                  const SizedBox(height: 4),
                  _ProfileMenuCard(
                    items: [
                      _ProfileMenuItem(
                        icon: LucideIcons.settings,
                        iconColor: AppColors.gold700,
                        label: 'Pengaturan Akun',
                        subtitle: 'Ubah Kata Sandi & Kelola Alamat',
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) =>
                                const CustomerAccountSettingsScreen(),
                          ),
                        ),
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.bell,
                        iconColor: AppColors.gold700,
                        label: 'Perizinan Aplikasi',
                        subtitle: 'Kelola Notifikasi, Lokasi, Kamera & Media',
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => const CustomerPermissionsScreen(),
                          ),
                        ),
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.info,
                        iconColor: AppColors.gold700,
                        label: 'Tentang Aplikasi',
                        subtitle: 'Syarat Ketentuan & Kebijakan Privasi',
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => const CustomerAboutScreen(),
                          ),
                        ),
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.headphones,
                        iconColor: AppColors.gold700,
                        label: 'Customer Service',
                        subtitle: 'Hubungi tim support Cukon',
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => const CustomerServiceScreen(),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  Container(
                    margin: const EdgeInsets.symmetric(horizontal: 16),
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.gold50,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppColors.gold100),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Icon(
                              LucideIcons.shieldCheck,
                              size: 18,
                              color: AppColors.gold700,
                            ),
                            SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                'Catatan Sinkronisasi Akun All-in-One',
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gold900,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        const Text(
                          'Anda menggunakan Satu Akun Ekosistem (All-in-One Account) yang terhubung secara terpadu di aplikasi CUKON dan Trolia. Apabila Anda memperbarui data profil melalui salah satu aplikasi ekosistem, Anda diwajibkan untuk keluar (logout) dan masuk kembali agar data terbaru tersinkronisasi. Tanpa melakukan logout, sistem akan tetap menampilkan data versi sebelumnya.',
                          style: TextStyle(
                            fontSize: 13,
                            height: 1.5,
                            color: AppColors.gray700,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Align(
                          alignment: Alignment.centerLeft,
                          child: TextButton.icon(
                            onPressed: _openTroliaWithSso,
                            icon: const Icon(
                              LucideIcons.externalLink,
                              size: 16,
                            ),
                            label: const Text(
                              'Buka Trolia dengan Akun Ini (SSO)',
                            ),
                            style: TextButton.styleFrom(
                              foregroundColor: AppColors.gold700,
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 8,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 24),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: OutlinedButton.icon(
                      onPressed: () => _showLogoutConfirmation(context),
                      icon: const Icon(LucideIcons.logOut, size: 16),
                      label: const Text('Keluar'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.statusDanger,
                        side: BorderSide(
                          color: AppColors.statusDanger.withValues(alpha: 0.45),
                        ),
                        minimumSize: const Size.fromHeight(48),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 20),

                  Center(
                    child: Text(
                      '© ${DateTime.now().year} Cukon. All Rights Reserved.',
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.gray400,
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _ProfileMenuCard extends StatelessWidget {
  final List<_ProfileMenuItem> items;
  const _ProfileMenuCard({required this.items});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.gray200, width: 1),
        ),
        child: Column(
          children: List.generate(items.length, (index) {
            final item = items[index];
            return Column(
              children: [
                _ProfileMenuTile(item: item),
                if (index < items.length - 1)
                  const Divider(
                    height: 1,
                    thickness: 1,
                    color: AppColors.gray100,
                    indent: 50,
                  ),
              ],
            );
          }),
        ),
      ),
    );
  }
}

class _ProfileMenuItem {
  final IconData icon;
  final Color iconColor;
  final String label;
  final String? subtitle;
  final VoidCallback onTap;

  const _ProfileMenuItem({
    required this.icon,
    required this.iconColor,
    required this.label,
    this.subtitle,
    required this.onTap,
  });
}

class _ProfileMenuTile extends StatefulWidget {
  final _ProfileMenuItem item;
  const _ProfileMenuTile({required this.item});

  @override
  State<_ProfileMenuTile> createState() => _ProfileMenuTileState();
}

class _ProfileMenuTileState extends State<_ProfileMenuTile> {
  bool _isPressed = false;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTapDown: (_) => setState(() => _isPressed = true),
      onTapUp: (_) => setState(() => _isPressed = false),
      onTapCancel: () => setState(() => _isPressed = false),
      onTap: widget.item.onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        color: _isPressed ? AppColors.gray50 : Colors.transparent,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: widget.item.iconColor.withValues(alpha: 0.10),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(
                widget.item.icon,
                size: 16,
                color: widget.item.iconColor,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    widget.item.label,
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppColors.gray900,
                    ),
                  ),
                  if (widget.item.subtitle != null) ...[
                    const SizedBox(height: 3),
                    Text(
                      widget.item.subtitle!,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.gray500,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const Icon(
              LucideIcons.chevronRight,
              size: 16,
              color: AppColors.gray400,
            ),
          ],
        ),
      ),
    );
  }
}
