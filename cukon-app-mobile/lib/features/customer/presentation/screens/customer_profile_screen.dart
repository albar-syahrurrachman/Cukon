import 'dart:io';
import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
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
import 'change_password_screen.dart';
import 'edit_profile_screen.dart';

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

  void _advancePhotoCacheBuster() {
    final now = DateTime.now().millisecondsSinceEpoch;
    _photoCacheBuster = now > _photoCacheBuster ? now : _photoCacheBuster + 1;
  }

  Future<void> _openTroliaWithSso() async {
    try {
      final ticket = await ref.read(authProvider.notifier).createSsoTicket();
      if (!mounted) return;
      if (ticket == null || ticket.isEmpty) {
        CukonNotification.showError(
          context,
          message: 'Tiket SSO tidak dapat dibuat. Silakan coba lagi.',
        );
        return;
      }

      final troliaUri = Uri(
        scheme: 'trolia',
        host: 'sso-login',
        queryParameters: {'ticket': ticket},
      );
      if (await canLaunchUrl(troliaUri) &&
          await launchUrl(troliaUri, mode: LaunchMode.externalApplication)) {
        return;
      }

      final webUri = Uri.parse('https://trolia.cgn.my.id');
      if (!await launchUrl(webUri, mode: LaunchMode.externalApplication)) {
        throw StateError('Tautan Trolia tidak dapat dibuka.');
      }
    } catch (error, stackTrace) {
      debugPrint('Unable to open Trolia with SSO: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      CukonNotification.showError(
        context,
        message: 'Tidak dapat membuka Trolia. Silakan coba lagi.',
      );
    }
  }

  Future<void> _showLogoutAllDialog(BuildContext context) async {
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) {
        var isSubmitting = false;

        return StatefulBuilder(
          builder: (context, setDialogState) {
            Future<void> confirm() async {
              if (isSubmitting) return;
              setDialogState(() => isSubmitting = true);

              await ref.read(authProvider.notifier).logoutAll();
              if (!mounted) return;

              Navigator.of(this.context).pop();
              CukonNotification.showSuccess(
                this.context,
                message: 'Berhasil keluar dari semua perangkat.',
              );
            }

            return AlertDialog(
              backgroundColor: AppColors.charcoal950,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(18),
              ),
              title: const Row(
                children: [
                  Icon(LucideIcons.logOut, color: AppColors.gold500, size: 22),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Keluar dari Semua Perangkat?',
                      style: TextStyle(
                        color: AppColors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
              ),
              content: const Text(
                'Sesi login di perangkat ini beserta seluruh perangkat lain yang sedang aktif akan dicabut. Anda harus masuk kembali untuk melanjutkan.',
                style: TextStyle(
                  color: AppColors.gray300,
                  fontSize: 14,
                  height: 1.5,
                ),
              ),
              actions: [
                TextButton(
                  onPressed: isSubmitting
                      ? null
                      : () => Navigator.of(dialogContext).pop(),
                  child: const Text(
                    'Batal',
                    style: TextStyle(color: AppColors.gray300),
                  ),
                ),
                FilledButton(
                  onPressed: isSubmitting ? null : confirm,
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.gold500,
                    foregroundColor: AppColors.charcoal950,
                  ),
                  child: isSubmitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: AppColors.charcoal950,
                          ),
                        )
                      : const Text('Ya, Keluar Semua'),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<void> _showDeleteAccountDialog(BuildContext context) async {
    final passwordController = TextEditingController();
    try {
      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) {
          var obscurePassword = true;
          var isSubmitting = false;
          String? errorMessage;

          return StatefulBuilder(
            builder: (context, setDialogState) {
              Future<void> submit() async {
                if (isSubmitting) return;
                setDialogState(() {
                  isSubmitting = true;
                  errorMessage = null;
                });

                final result = await ProfileService(
                  ref.read(dioClientProvider),
                ).deleteAccount(passwordController.text);
                if (!mounted) return;

                if (result['success'] == true) {
                  Navigator.of(this.context).pop();
                  unawaited(ref.read(authProvider.notifier).logout());
                  CukonNotification.showSuccess(
                    this.context,
                    message: 'Akun Anda berhasil dihapus.',
                  );
                  return;
                }

                final message = result['message'];
                setDialogState(() {
                  errorMessage = message is String && message.isNotEmpty
                      ? message
                      : 'Gagal menghapus akun. Silakan coba lagi.';
                  isSubmitting = false;
                });
              }

              return Dialog(
                backgroundColor: AppColors.charcoal950,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(22),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          const Icon(
                            LucideIcons.alertTriangle,
                            color: AppColors.statusDanger,
                            size: 22,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Hapus Akun',
                              style: Theme.of(context).textTheme.titleMedium
                                  ?.copyWith(
                                    color: AppColors.white,
                                    fontWeight: FontWeight.w700,
                                  ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'Akun Anda akan terhapus permanen dari CUKON dan Trolia. Tindakan ini tidak dapat dibatalkan.',
                        style: TextStyle(
                          color: AppColors.gray300,
                          fontSize: 13,
                          height: 1.5,
                        ),
                      ),
                      const SizedBox(height: 18),
                      TextField(
                        controller: passwordController,
                        obscureText: obscurePassword,
                        autofocus: true,
                        style: const TextStyle(color: AppColors.white),
                        decoration: InputDecoration(
                          labelText: 'Kata sandi',
                          labelStyle: const TextStyle(color: AppColors.gray400),
                          filled: true,
                          fillColor: AppColors.charcoal900,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide.none,
                          ),
                          suffixIcon: IconButton(
                            onPressed: () => setDialogState(
                              () => obscurePassword = !obscurePassword,
                            ),
                            icon: Icon(
                              obscurePassword
                                  ? Icons.visibility_outlined
                                  : Icons.visibility_off_outlined,
                              color: AppColors.gray400,
                            ),
                          ),
                        ),
                        onSubmitted: (_) => submit(),
                      ),
                      if (errorMessage != null) ...[
                        const SizedBox(height: 10),
                        Text(
                          errorMessage!,
                          style: const TextStyle(
                            color: AppColors.statusDanger,
                            fontSize: 13,
                          ),
                        ),
                      ],
                      const SizedBox(height: 20),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          TextButton(
                            onPressed: isSubmitting
                                ? null
                                : () => Navigator.of(dialogContext).pop(),
                            child: const Text(
                              'Batal',
                              style: TextStyle(color: AppColors.gray300),
                            ),
                          ),
                          const SizedBox(width: 8),
                          FilledButton(
                            onPressed: isSubmitting ? null : submit,
                            style: FilledButton.styleFrom(
                              backgroundColor: AppColors.statusDanger,
                              foregroundColor: AppColors.white,
                            ),
                            child: isSubmitting
                                ? const SizedBox(
                                    width: 18,
                                    height: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: AppColors.white,
                                    ),
                                  )
                                : const Text('Hapus Akun'),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              );
            },
          );
        },
      );
    } finally {
      passwordController.dispose();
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

      final responseData = response['data'];
      final updatedData = responseData is Map
          ? Map<String, dynamic>.from(responseData)
          : <String, dynamic>{};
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
      _showPhotoMessage(
        response['message']?.toString() ?? 'Foto profil berhasil diperbarui.',
      );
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
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? AppColors.statusDanger : null,
      ),
    );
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
    final photoUrl = user?['photo_url']?.toString().trim() ?? '';
    final loyaltyPoints =
        user?['customer_profile']?['loyalty_points'] as int? ?? 0;
    final myMembershipState = ref.watch(myMembershipProvider);
    final isVipActive = myMembershipState.isActive;

    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: SafeArea(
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
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [AppColors.gold50, AppColors.white],
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                      ),
                      border: const Border(
                        bottom: BorderSide(color: AppColors.gray200, width: 1),
                      ),
                    ),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            const Expanded(
                              child: Text(
                                'Profil Saya',
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.gray900,
                                ),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: AppColors.white,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(color: AppColors.gray200),
                              ),
                              child: const Icon(
                                LucideIcons.settings,
                                size: 18,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),

                        // Avatar Row
                        Row(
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
                                      borderRadius: BorderRadius.circular(20),
                                      boxShadow: [
                                        BoxShadow(
                                          color: AppColors.gold500.withValues(
                                            alpha: 0.3,
                                          ),
                                          blurRadius: 10,
                                          offset: const Offset(0, 4),
                                        ),
                                      ],
                                    ),
                                    alignment: Alignment.center,
                                    child: ClipRRect(
                                      borderRadius: BorderRadius.circular(20),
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
                                        customBorder: const CircleBorder(),
                                        onTap: _isUploadingPhoto
                                            ? null
                                            : () => _pickAndUploadPhoto(user),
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
                                                    color: AppColors.gray700,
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
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    name,
                                    style: const TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.gray900,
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
                                      phone,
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
                                        borderRadius: BorderRadius.circular(20),
                                        boxShadow: [
                                          BoxShadow(
                                            color: AppColors.gold500.withValues(
                                              alpha: 0.3,
                                            ),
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
                                            '👑 CUKON VIP Member',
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
                                        borderRadius: BorderRadius.circular(20),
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
                      ],
                    ),
                  ),

                  // ── Loyalty & Stats Cards ──────────────────────────────────
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                    child: Row(
                      children: [
                        // Loyalty Points Card
                        Expanded(
                          child: GestureDetector(
                            onTap: () =>
                                Navigator.pushNamed(context, '/loyalty'),
                            child: Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: AppColors.white,
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(
                                  color: AppColors.gray200,
                                  width: 1,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          color: AppColors.gold50,
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                        ),
                                        child: const Icon(
                                          LucideIcons.star,
                                          size: 14,
                                          color: AppColors.gold500,
                                        ),
                                      ),
                                      const Spacer(),
                                      const Icon(
                                        LucideIcons.chevronRight,
                                        size: 14,
                                        color: AppColors.gray400,
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    '$loyaltyPoints',
                                    style: const TextStyle(
                                      fontSize: 22,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.gray900,
                                    ),
                                  ),
                                  const Text(
                                    'Poin Loyalitas',
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: AppColors.gray500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        // CUKON Club Card
                        Expanded(
                          child: GestureDetector(
                            onTap: () =>
                                Navigator.pushNamed(context, '/cukon-club'),
                            child: Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                gradient: isVipActive
                                    ? const LinearGradient(
                                        colors: [
                                          Color(0xFF1F1C16),
                                          Color(0xFF2B2620),
                                        ],
                                        begin: Alignment.topLeft,
                                        end: Alignment.bottomRight,
                                      )
                                    : null,
                                color: isVipActive ? null : AppColors.white,
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(
                                  color: isVipActive
                                      ? const Color(0xFFD4AF37)
                                      : AppColors.gray200,
                                  width: isVipActive ? 1.5 : 1,
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          gradient: const LinearGradient(
                                            colors: [
                                              Color(0xFFD4AF37),
                                              AppColors.gold500,
                                            ],
                                          ),
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                        ),
                                        child: const Icon(
                                          LucideIcons.crown,
                                          size: 14,
                                          color: AppColors.white,
                                        ),
                                      ),
                                      const Spacer(),
                                      Icon(
                                        LucideIcons.chevronRight,
                                        size: 14,
                                        color: isVipActive
                                            ? const Color(0xFFD4AF37)
                                            : AppColors.gray400,
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    isVipActive ? 'VIP Aktif' : 'Gabung Club',
                                    style: TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w700,
                                      color: isVipActive
                                          ? const Color(0xFFE5C875)
                                          : AppColors.gray900,
                                    ),
                                  ),
                                  Text(
                                    isVipActive
                                        ? 'Nikmati semua benefit'
                                        : 'CUKON VIP Club',
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: isVipActive
                                          ? const Color(0xFFC4B699)
                                          : AppColors.gray500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // ── Menu Section ───────────────────────────────────────────
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: const Text(
                      'Menu',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.gray500,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  _ProfileMenuCard(
                    items: [
                      _ProfileMenuItem(
                        icon: LucideIcons.history,
                        iconColor: AppColors.gold500,
                        label: 'Riwayat Pesanan',
                        onTap: () {},
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.mapPin,
                        iconColor: const Color(0xFF3B82F6),
                        label: 'Alamat Tersimpan',
                        onTap: () {},
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.bell,
                        iconColor: const Color(0xFF8B5CF6),
                        label: 'Notifikasi',
                        onTap: () {},
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: const Text(
                      'Pengaturan',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.gray500,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  _ProfileMenuCard(
                    items: [
                      _ProfileMenuItem(
                        icon: LucideIcons.user,
                        iconColor: AppColors.gray600,
                        label: 'Edit Profil',
                        onTap: () async {
                          final updatedUser = await Navigator.of(context)
                              .push<Map<String, dynamic>>(
                                MaterialPageRoute(
                                  builder: (_) => const EditProfileScreen(),
                                ),
                              );
                          if (updatedUser != null && mounted) {
                            setState(() {
                              _profileOverrides = {
                                ..._profileOverrides,
                                ...updatedUser,
                              };
                            });
                          }
                        },
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.lock,
                        iconColor: AppColors.gray600,
                        label: 'Keamanan & Kata Sandi',
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) => const ChangePasswordScreen(),
                          ),
                        ),
                      ),
                      _ProfileMenuItem(
                        icon: LucideIcons.helpCircle,
                        iconColor: AppColors.gray600,
                        label: 'Bantuan & FAQ',
                        onTap: () {},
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
                  const SizedBox(height: 16),

                  // Logout button
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: GestureDetector(
                      onTap: () => ref.read(authProvider.notifier).logout(),
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppColors.statusDanger.withValues(alpha: 0.06),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: AppColors.statusDanger.withValues(
                              alpha: 0.2,
                            ),
                          ),
                        ),
                        child: const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              LucideIcons.logOut,
                              size: 16,
                              color: AppColors.statusDanger,
                            ),
                            SizedBox(width: 8),
                            Text(
                              'Keluar dari Akun',
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w600,
                                color: AppColors.statusDanger,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 12),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: GestureDetector(
                      onTap: () => _showLogoutAllDialog(context),
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppColors.gray100.withValues(alpha: 0.55),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: AppColors.gray300.withValues(alpha: 0.7),
                          ),
                        ),
                        child: const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              LucideIcons.logOut,
                              size: 15,
                              color: AppColors.gray600,
                            ),
                            SizedBox(width: 8),
                            Text(
                              'Keluar dari Semua Perangkat',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 12),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: GestureDetector(
                      onTap: () => _showDeleteAccountDialog(context),
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.transparent,
                          borderRadius: BorderRadius.circular(14),
                        ),
                        child: const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              LucideIcons.trash2,
                              size: 15,
                              color: AppColors.gray500,
                            ),
                            SizedBox(width: 8),
                            Text(
                              'Hapus Akun',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 32),

                  // App version footer
                  const Center(
                    child: Text(
                      'CUKON v1.0.0  •  Made with ♥ in Indonesia',
                      style: TextStyle(fontSize: 11, color: AppColors.gray400),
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

/// Menu card container that groups menu items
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
  final VoidCallback onTap;

  const _ProfileMenuItem({
    required this.icon,
    required this.iconColor,
    required this.label,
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
              child: Text(
                widget.item.label,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w500,
                  color: AppColors.gray900,
                ),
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
