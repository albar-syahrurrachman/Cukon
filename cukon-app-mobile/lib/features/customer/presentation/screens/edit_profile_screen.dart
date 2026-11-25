import 'dart:async';
import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';
import '../../../barber/presentation/barber_dispatch_provider.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../../shared/utils/notification_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import 'contact_change_otp_screen.dart';

class EditProfileScreen extends ConsumerStatefulWidget {
  const EditProfileScreen({super.key});

  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  final _nameController = TextEditingController();
  late Map<String, dynamic> _user;
  DateTime? _dateOfBirth;
  String? _gender;
  String? _maritalStatus;
  bool _isLoadingProfile = true;
  bool _isSavingProfile = false;
  bool _isUploadingPhoto = false;
  bool _readyToPop = false;
  int _photoCacheBuster = DateTime.now().millisecondsSinceEpoch;

  void _advancePhotoCacheBuster() {
    setState(() {
      _photoCacheBuster = DateTime.now().millisecondsSinceEpoch;
    });
  }

  Future<void> _pickAndUploadPhoto(ImageSource source) async {
    if (_isUploadingPhoto) return;

    String? croppedImagePath;
    String? compressedImagePath;

    try {
      final image = await ImagePicker().pickImage(source: source);
      if (image == null || !mounted) return;

      final isBarber = (_user['role']?.toString().toLowerCase() == 'barber');

      final croppedImage = await ImageCropper().cropImage(
        sourcePath: image.path,
        aspectRatio: const CropAspectRatio(ratioX: 1, ratioY: 1),
        uiSettings: [
          AndroidUiSettings(
            toolbarTitle: isBarber ? 'Sesuaikan Foto Barber' : 'Sesuaikan Foto Profil',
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

      Map<String, dynamic> response;
      if (isBarber) {
        response = await ref.read(barberRepositoryProvider).updateProfilePhoto(
              photoPath: compressedImage.path,
            );
      } else {
        response = await _profileService.updateProfilePhoto(
          photoPath: compressedImage.path,
        );
      }

      if (!mounted) return;
      setState(() => _isUploadingPhoto = false);

      if (response['success'] != true) {
        _showMessage(
          response['message']?.toString() ?? 'Gagal mengunggah foto profil.',
          isError: true,
        );
        return;
      }

      final dataMap = response['data'] is Map ? Map<String, dynamic>.from(response['data'] as Map) : <String, dynamic>{};
      final photoUrl = dataMap['photo_url'] ?? response['photo_url'] ?? dataMap['avatar'];
      if (photoUrl == null || photoUrl.toString().trim().isEmpty) {
        _showMessage('Foto terunggah namun URL foto tidak valid.', isError: true);
        return;
      }

      final updatedUser = {
        ..._user,
        ...dataMap,
        'photo_url': photoUrl.toString(),
      };

      await ref.read(authProvider.notifier).updateUser(updatedUser);
      await CachedNetworkImage.evictFromCache(photoUrl.toString());
      PaintingBinding.instance.imageCache.clear();

      if (!mounted) return;
      setState(() {
        _user = updatedUser;
        _advancePhotoCacheBuster();
      });

      _showMessage('Foto profil berhasil diperbarui.');
    } catch (error) {
      if (!mounted) return;
      setState(() => _isUploadingPhoto = false);
      _showMessage('Gagal memilih atau mengunggah foto: $error', isError: true);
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

  void _showPhotoSourcePicker() {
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
              'Ubah Foto Profil',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppColors.gray900,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'Pilih sumber foto untuk memperbarui foto profil akun Anda.',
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
                _pickAndUploadPhoto(ImageSource.camera);
              },
            ),
            const SizedBox(height: 12),
            _PhotoOptionTile(
              icon: LucideIcons.image,
              title: 'Pilih dari Galeri',
              subtitle: 'Pilih file foto yang sudah tersimpan di perangkat',
              onTap: () {
                Navigator.of(bottomSheetContext).pop();
                _pickAndUploadPhoto(ImageSource.gallery);
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _avatarInitials(String name) {
    final initials = name.trim().isNotEmpty
        ? name
            .trim()
            .split(RegExp(r'\s+'))
            .where((part) => part.isNotEmpty)
            .take(2)
            .map((part) => part[0].toUpperCase())
            .join()
        : 'U';
    return Container(
      color: AppColors.gold100,
      alignment: Alignment.center,
      child: Text(
        initials,
        style: const TextStyle(
          color: AppColors.gold700,
          fontSize: 28,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  ProfileService get _profileService =>
      ProfileService(ref.read(dioClientProvider));

  @override
  void initState() {
    super.initState();
    final authState = ref.read(authProvider);
    _user = authState is AuthSuccess
        ? Map<String, dynamic>.from(authState.user)
        : <String, dynamic>{};
    debugPrint('DEBUG EDIT PROFILE USER DATA: ${_profileDebugData(_user)}');
    _nameController.text = _user['name']?.toString() ?? '';
    _setProfileFields(_extractProfileData(_user));
    unawaited(_loadProfile());
  }

  @override
  void dispose() {
    _nameController.dispose();
    super.dispose();
  }

  Future<void> _loadProfile() async {
    try {
      final refreshed = await ref.read(authProvider.notifier).fetchProfile();
      if (!mounted) return;
      final authState = ref.read(authProvider);
      if (authState is AuthSuccess) {
        _user = Map<String, dynamic>.from(authState.user);
        _nameController.text = _user['name']?.toString() ?? '';
      }
      debugPrint('DEBUG EDIT PROFILE USER DATA: ${_profileDebugData(_user)}');
      setState(() {
        _setProfileFields(_extractProfileData(_user));
        _isLoadingProfile = false;
      });
      if (!refreshed) {
        CukonNotification.showError(
          context,
          message:
              'Profil CUKON tidak dapat diperbarui. Data tersimpan tetap ditampilkan.',
        );
      }
    } catch (error, stackTrace) {
      debugPrint('CUKON profile fetch failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;

      setState(() => _isLoadingProfile = false);
      CukonNotification.showError(
        context,
        message: 'Gagal memuat profil. Silakan coba lagi.',
      );
    }
  }

  void _setProfileFields(Map<String, dynamic> user) {
    final rawDateOfBirth = _firstPresentProfileValue(user, const [
      'date_of_birth',
      'dateOfBirth',
      'birth_date',
      'dob',
      'tanggal_lahir',
    ]);
    _dateOfBirth = _parseDateOfBirth(rawDateOfBirth);

    final parsedGender = _mapGender(
      _firstPresentProfileValue(user, const ['gender', 'jenis_kelamin']),
    );
    _gender = parsedGender;

    final parsedMaritalStatus = _mapMaritalStatus(
      _firstPresentProfileValue(user, const [
        'marital_status',
        'maritalStatus',
        'status_pernikahan',
      ]),
    );
    _maritalStatus = parsedMaritalStatus;
  }

  Map<String, dynamic> _extractProfileData(dynamic value) {
    if (value is! Map) return <String, dynamic>{};
    final profile = Map<String, dynamic>.from(value);
    final flattened = <String, dynamic>{};
    for (final key in const [
      'customer_profile',
      'customerProfile',
      'user_data',
      'data',
      'profile',
      'customer',
      'user',
    ]) {
      final nested = profile[key];
      if (nested is Map) {
        flattened.addAll(_extractProfileData(nested));
      }
    }
    for (final entry in profile.entries) {
      if (const {
        'user',
        'customer',
        'profile',
        'customer_profile',
        'customerProfile',
        'user_data',
        'data',
      }.contains(entry.key)) {
        continue;
      }
      if (_nullableString(entry.value) == null &&
          !_isProfileDemographicKey(entry.key)) {
        continue;
      }
      flattened[entry.key] = entry.value;
    }
    return flattened;
  }

  Map<String, dynamic> _profileDebugData(Map<String, dynamic> user) {
    final profile = _extractProfileData(user);
    return {
      'date_of_birth': _firstProfileValue(profile, const [
        'date_of_birth',
        'birth_date',
        'dob',
      ]),
      'gender': _firstProfileValue(profile, const ['gender', 'jenis_kelamin']),
      'marital_status': _firstProfileValue(profile, const [
        'marital_status',
        'maritalStatus',
        'status_pernikahan',
      ]),
    };
  }

  dynamic _firstProfileValue(Map<String, dynamic> profile, List<String> keys) {
    for (final key in keys) {
      final value = profile[key];
      if (_nullableString(value) != null) return value;
    }
    return null;
  }

  dynamic _firstPresentProfileValue(
    Map<String, dynamic> profile,
    List<String> keys,
  ) {
    for (final key in keys) {
      if (profile.containsKey(key)) return profile[key];
    }
    return null;
  }

  bool _isProfileDemographicKey(String key) => const {
    'date_of_birth',
    'dateOfBirth',
    'birth_date',
    'dob',
    'tanggal_lahir',
    'gender',
    'jenis_kelamin',
    'marital_status',
    'maritalStatus',
    'status_pernikahan',
  }.contains(key);

  DateTime? _parseDateOfBirth(dynamic value) {
    if (value is DateTime) {
      return DateTime(value.year, value.month, value.day);
    }
    final text = _nullableString(value);
    if (text == null) return null;

    final parsed = DateTime.tryParse(text);
    if (parsed != null) return parsed;

    final match = RegExp(
      r'^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$',
    ).firstMatch(text);
    if (match == null) return null;

    final first = int.tryParse(match.group(1)!);
    final second = int.tryParse(match.group(2)!);
    final year = int.tryParse(match.group(3)!);
    if (first == null || second == null || year == null) return null;

    final isMonthFirst = first <= 12 && second > 12;
    final month = isMonthFirst ? first : second;
    final day = isMonthFirst ? second : first;
    final date = DateTime(year, month, day);
    if (date.year != year || date.month != month || date.day != day) {
      return null;
    }
    return date;
  }

  String? _mapGender(dynamic value) {
    final normalized = _normalizeOption(value);
    return switch (normalized) {
      'male' || 'laki' || 'lakilaki' || 'pria' => 'male',
      'female' || 'perempuan' || 'wanita' => 'female',
      _ => null,
    };
  }

  String? _mapMaritalStatus(dynamic value) {
    final normalized = _normalizeOption(value);
    return switch (normalized) {
      'single' ||
      'belummenikah' ||
      'belummenikahbelumpernahmenikah' => 'single',
      'married' || 'menikah' || 'kawin' || 'sudahmenikah' => 'married',
      'divorced' || 'cerai' || 'bercerai' => 'divorced',
      'widowed' || 'ceraimati' || 'janda' || 'duda' => 'widowed',
      _ => null,
    };
  }

  String _normalizeOption(dynamic value) =>
      value?.toString().trim().toLowerCase().replaceAll(
        RegExp(r'[\s_-]+'),
        '',
      ) ??
      '';

  Future<void> _saveProfile() async {
    final name = _nameController.text.trim();
    if (name.isEmpty) {
      _showMessage('Nama wajib diisi.', isError: true);
      return;
    }

    setState(() => _isSavingProfile = true);
    final response = await _profileService.updateProfile(
      name: name,
      dateOfBirth: _dateOfBirth == null ? null : _formatApiDate(_dateOfBirth!),
      gender: _gender,
      maritalStatus: _maritalStatus,
    );
    if (!mounted) return;
    setState(() => _isSavingProfile = false);

    if (response['success'] != true) {
      _showMessage(_responseMessage(response), isError: true);
      return;
    }

    _user = _updatedUser(response, {
      'name': name,
      'date_of_birth': _dateOfBirth == null
          ? null
          : _formatApiDate(_dateOfBirth!),
      'gender': _gender,
      'marital_status': _maritalStatus,
    });
    await ref.read(authProvider.notifier).updateUser(_user);
    await ref.read(authProvider.notifier).fetchProfile();
    final latestAuthState = ref.read(authProvider);
    if (latestAuthState is AuthSuccess) {
      _user = Map<String, dynamic>.from(latestAuthState.user);
      _setProfileFields(_extractProfileData(_user));
    }
    if (!mounted) return;
    CukonNotification.showSuccess(
      context,
      message: 'Profil Anda berhasil diperbarui.',
    );
    Navigator.pop(context, _user);
  }

  Future<void> _pickDateOfBirth() async {
    final today = DateTime.now();
    final selectedDate = await showDatePicker(
      context: context,
      initialDate:
          _dateOfBirth ?? DateTime(today.year - 18, today.month, today.day),
      firstDate: DateTime(1900),
      lastDate: today,
      helpText: 'Pilih Tanggal Lahir',
    );
    if (selectedDate != null && mounted) {
      setState(() => _dateOfBirth = selectedDate);
    }
  }

  String? _nullableString(dynamic value) {
    final text = value?.toString().trim();
    return text == null || text.isEmpty ? null : text;
  }

  String _formatApiDate(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-'
      '${date.month.toString().padLeft(2, '0')}-'
      '${date.day.toString().padLeft(2, '0')}';

  String _formatDisplayDate(DateTime date) =>
      '${date.day.toString().padLeft(2, '0')}/'
      '${date.month.toString().padLeft(2, '0')}/'
      '${date.year.toString().padLeft(4, '0')}';

  String _formatPhoneNumber(String raw) {
    final cleaned = raw.trim();
    if (cleaned.startsWith('+62')) return '0${cleaned.substring(3)}';
    if (cleaned.startsWith('62')) return '0${cleaned.substring(2)}';
    return cleaned;
  }

  Future<void> _showContactChangeDialog(
    ContactChangeType type, {
    required String email,
  }) async {
    if (type == ContactChangeType.phone && email.trim().isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Email akun tidak ditemukan. Silakan masuk kembali.',
      );
      return;
    }

    final request = await showDialog<Map<String, String>>(
      context: context,
      builder: (_) => _ContactChangeDialogContent(
        type: type,
        onSubmit: (newValue, password) async {
          final response = type == ContactChangeType.email
              ? await _profileService.requestEmailChange(
                  email: newValue,
                  password: password,
                )
              : await _profileService.requestPhoneChange(
                  email: email,
                  currentPassword: password,
                  newPhone: newValue,
                );

          if (response['success'] == true) {
            final data = response['data'];
            final nestedData = data is Map ? data['data'] : null;
            final sessionToken =
                (data is Map
                    ? data['token'] ??
                          data['access_token'] ??
                          data['accessToken'] ??
                          (nestedData is Map
                              ? nestedData['token'] ??
                                    nestedData['access_token'] ??
                                    nestedData['accessToken']
                              : null)
                    : null) ??
                response['token'] ??
                response['access_token'] ??
                response['accessToken'];
            return {
              'success': true,
              'newValue': newValue,
              'password': password,
              if (sessionToken != null) 'sessionToken': '$sessionToken',
            };
          }
          return response;
        },
      ),
    );

    if (request == null || !mounted) return;

    final updatedUser = await Navigator.of(context).push<Map<String, dynamic>>(
      MaterialPageRoute(
        builder: (_) => ContactChangeOtpScreen(
          type: type,
          newValue: request['newValue']!,
          password: request['password']!,
          email: email,
          sessionToken: request['sessionToken'],
        ),
      ),
    );

    if (updatedUser != null && mounted) {
      setState(() => _user = updatedUser);
    }
  }

  Map<String, dynamic> _updatedUser(
    Map<String, dynamic> response,
    Map<String, dynamic> fallback,
  ) {
    final data = response['data'];
    return {
      ..._user,
      if (data is Map) ...Map<String, dynamic>.from(data),
      ...fallback,
    };
  }

  String _responseMessage(Map<String, dynamic> response) =>
      response['message']?.toString() ?? 'Permintaan gagal. Silakan coba lagi.';

  void _showMessage(String message, {bool isError = false}) {
    if (isError) {
      CukonNotification.showError(context, message: message);
    } else {
      CukonNotification.showSuccess(context, message: message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final authUser = authState is AuthSuccess
        ? authState.user
        : <String, dynamic>{};
    final currentUser = {...authUser, ..._user};
    final email = currentUser['email']?.toString() ?? '';
    final phone = currentUser['phone']?.toString() ?? '';

    return PopScope<Object?>(
      canPop: _readyToPop,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;

        setState(() => _readyToPop = true);
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) Navigator.pop(context, _user);
        });
      },
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: AppBar(
          backgroundColor: AppColors.gold500,
          foregroundColor: AppColors.white,
          elevation: 0,
          title: const Text(
            'Edit Profil',
            style: TextStyle(
              fontWeight: FontWeight.w700,
              color: AppColors.white,
              letterSpacing: 0.5,
              fontFeatures: [
                FontFeature.disable('liga'),
                FontFeature.disable('clig'),
              ],
            ),
          ),
          iconTheme: const IconThemeData(color: AppColors.white),
        ),
        body: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Avatar & Change Photo Section
            Center(
              child: Column(
                children: [
                  const SizedBox(height: 8),
                  GestureDetector(
                    onTap: _isUploadingPhoto ? null : _showPhotoSourcePicker,
                    child: Stack(
                      clipBehavior: Clip.none,
                      children: [
                        Container(
                          width: 88,
                          height: 88,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: AppColors.gold300,
                              width: 2.5,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.charcoal950.withValues(alpha: 0.1),
                                blurRadius: 10,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          ),
                          child: ClipOval(
                            child: (currentUser['photo_url']?.toString().isNotEmpty == true ||
                                    currentUser['profile_photo_url']?.toString().isNotEmpty == true ||
                                    currentUser['avatar_url']?.toString().isNotEmpty == true)
                                ? CachedNetworkImage(
                                    imageUrl: (currentUser['photo_url'] ??
                                            currentUser['profile_photo_url'] ??
                                            currentUser['avatar_url'])
                                        .toString(),
                                    cacheKey: '${currentUser['photo_url'] ?? currentUser['profile_photo_url'] ?? currentUser['avatar_url']}-$_photoCacheBuster',
                                    fit: BoxFit.cover,
                                    placeholder: (_, _) => _avatarInitials(_nameController.text),
                                    errorWidget: (_, _, _) => _avatarInitials(_nameController.text),
                                  )
                                : _avatarInitials(_nameController.text),
                          ),
                        ),
                        Positioned(
                          right: 0,
                          bottom: 0,
                          child: Container(
                            width: 28,
                            height: 28,
                            decoration: BoxDecoration(
                              color: AppColors.white,
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: AppColors.gold300,
                                width: 1.5,
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.15),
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
                                      valueColor: AlwaysStoppedAnimation<Color>(
                                        AppColors.gold500,
                                      ),
                                    ),
                                  )
                                : const Icon(
                                    LucideIcons.camera,
                                    size: 14,
                                    color: AppColors.gold700,
                                  ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 8),
                  TextButton.icon(
                    onPressed: _isUploadingPhoto ? null : _showPhotoSourcePicker,
                    icon: const Icon(LucideIcons.camera, size: 14),
                    label: const Text('Ubah Foto Profil'),
                    style: TextButton.styleFrom(
                      foregroundColor: AppColors.gold700,
                      visualDensity: VisualDensity.compact,
                      textStyle: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                ],
              ),
            ),
            _groupedCard(
              title: 'Data Pribadi',
              children: [
                _fieldLabel('Nama Lengkap'),
                TextFormField(
                  controller: _nameController,
                  keyboardType: TextInputType.name,
                  textCapitalization: TextCapitalization.words,
                  decoration: _inputDecoration(
                    hintText: 'Masukkan nama lengkap',
                    prefixIcon: LucideIcons.user,
                  ),
                ),
                const SizedBox(height: 18),
                _fieldLabel('Tanggal Lahir'),
                OutlinedButton.icon(
                  onPressed: _pickDateOfBirth,
                  icon: const Icon(LucideIcons.calendarDays, size: 18),
                  label: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      _dateOfBirth == null
                          ? 'Pilih tanggal lahir'
                          : _formatDisplayDate(_dateOfBirth!),
                    ),
                  ),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _dateOfBirth == null
                        ? AppColors.gray500
                        : AppColors.gray900,
                    side: const BorderSide(color: AppColors.gray200),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 16,
                    ),
                    minimumSize: const Size.fromHeight(52),
                  ),
                ),
                const SizedBox(height: 18),
                _fieldLabel('Jenis Kelamin'),
                DropdownButtonFormField<String>(
                  key: ValueKey('gender_field_${_gender ?? "none"}'),
                  initialValue: _gender,
                  decoration: _inputDecoration(hintText: 'Pilih jenis kelamin'),
                  hint: const Text('Pilih jenis kelamin'),
                  items: const [
                    DropdownMenuItem(value: 'male', child: Text('Laki-laki')),
                    DropdownMenuItem(value: 'female', child: Text('Perempuan')),
                  ],
                  onChanged: (value) => setState(() => _gender = value),
                ),
                const SizedBox(height: 18),
                _fieldLabel('Status Pernikahan'),
                DropdownButtonFormField<String>(
                  key: ValueKey(
                    'marital_status_field_${_maritalStatus ?? "none"}',
                  ),
                  initialValue: _maritalStatus,
                  decoration: _inputDecoration(
                    hintText: 'Pilih status pernikahan',
                  ),
                  hint: const Text('Pilih status pernikahan'),
                  items: const [
                    DropdownMenuItem(
                      value: 'single',
                      child: Text('Belum Menikah'),
                    ),
                    DropdownMenuItem(
                      value: 'married',
                      child: Text('Sudah Menikah'),
                    ),
                    DropdownMenuItem(value: 'divorced', child: Text('Cerai')),
                    DropdownMenuItem(
                      value: 'widowed',
                      child: Text('Cerai Mati'),
                    ),
                  ],
                  onChanged: (value) => setState(() => _maritalStatus = value),
                ),
              ],
            ),
            const SizedBox(height: 16),
            _groupedCard(
              title: 'Kontak & Keamanan',
              children: [
                _contactSection(
                  icon: LucideIcons.mail,
                  label: 'Email',
                  value: email,
                  onChange: () => _showContactChangeDialog(
                    ContactChangeType.email,
                    email: email,
                  ),
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 16),
                  child: Divider(height: 1, color: AppColors.gray100),
                ),
                _contactSection(
                  icon: LucideIcons.smartphone,
                  label: 'Nomor HP',
                  value: phone.isEmpty ? '-' : _formatPhoneNumber(phone),
                  onChange: () => _showContactChangeDialog(
                    ContactChangeType.phone,
                    email: email,
                  ),
                ),
              ],
            ),
          ],
        ),
        bottomNavigationBar: SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
            child: SizedBox(
              height: 52,
              child: FilledButton(
                onPressed: _isLoadingProfile || _isSavingProfile
                    ? null
                    : _saveProfile,
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.gold500,
                  foregroundColor: AppColors.white,
                  disabledBackgroundColor: AppColors.gold300,
                  disabledForegroundColor: AppColors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: _isSavingProfile
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: AppColors.white,
                        ),
                      )
                    : const Text(
                        'Simpan Perubahan',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 15,
                        ),
                      ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _groupedCard({required String title, required List<Widget> children}) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              color: AppColors.gray900,
              fontSize: 16,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 18),
          ...children,
        ],
      ),
    );
  }

  Widget _fieldLabel(String label) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Text(
      label,
      style: const TextStyle(
        color: AppColors.gray700,
        fontSize: 13,
        fontWeight: FontWeight.w600,
      ),
    ),
  );

  InputDecoration _inputDecoration({
    required String hintText,
    IconData? prefixIcon,
  }) {
    final outline = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: const BorderSide(color: AppColors.gray200),
    );
    return InputDecoration(
      hintText: hintText,
      prefixIcon: prefixIcon == null
          ? null
          : Icon(prefixIcon, color: AppColors.gray400, size: 18),
      filled: true,
      fillColor: AppColors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
      border: outline,
      enabledBorder: outline,
      focusedBorder: outline.copyWith(
        borderSide: const BorderSide(color: AppColors.gold500, width: 1.5),
      ),
    );
  }

  Widget _contactSection({
    required IconData icon,
    required String label,
    required String value,
    required VoidCallback onChange,
  }) {
    return Row(
      children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: AppColors.gold50,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(icon, size: 19, color: AppColors.gold700),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Flexible(
                    child: Text(
                      label,
                      style: const TextStyle(
                        color: AppColors.gray900,
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 7,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.statusSuccess.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: const Text(
                      'Terverifikasi',
                      style: TextStyle(
                        color: AppColors.statusSuccess,
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                value.isEmpty ? '-' : value,
                style: const TextStyle(color: AppColors.gray600, fontSize: 13),
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        OutlinedButton(
          onPressed: onChange,
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.gold700,
            side: const BorderSide(color: AppColors.gold300),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            minimumSize: Size.zero,
            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
            ),
          ),
          child: const Text(
            'Ubah',
            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    );
  }
}

class _ContactChangeDialogContent extends StatefulWidget {
  final ContactChangeType type;
  final Future<Map<String, dynamic>?> Function(String newValue, String password)
  onSubmit;

  const _ContactChangeDialogContent({
    required this.type,
    required this.onSubmit,
  });

  @override
  State<_ContactChangeDialogContent> createState() =>
      _ContactChangeDialogContentState();
}

class _ContactChangeDialogContentState
    extends State<_ContactChangeDialogContent> {
  final _valueController = TextEditingController();
  final _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool _isLoading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _valueController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final newValue = _valueController.text.trim();
    final password = _passwordController.text;
    final response = await widget.onSubmit(newValue, password);
    if (!mounted) return;

    if (response == null || response['success'] != true) {
      setState(() {
        _isLoading = false;
        _errorMessage =
            response?['message']?.toString() ??
            'Permintaan gagal. Silakan coba lagi.';
      });
      return;
    }

    Navigator.pop(context, {
      'newValue': response['newValue']?.toString() ?? newValue,
      'password': response['password']?.toString() ?? password,
    });
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(
        widget.type == ContactChangeType.email ? 'Ubah Email' : 'Ubah Nomor HP',
      ),
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CukonTextField(
              controller: _valueController,
              labelText: widget.type == ContactChangeType.email
                  ? 'Email Baru'
                  : 'Nomor HP Baru',
              keyboardType: widget.type == ContactChangeType.email
                  ? TextInputType.emailAddress
                  : TextInputType.phone,
              validator: (value) {
                final trimmed = value?.trim() ?? '';
                if (trimmed.isEmpty) {
                  return widget.type == ContactChangeType.email
                      ? 'Email baru wajib diisi'
                      : 'Nomor HP baru wajib diisi';
                }
                if (widget.type == ContactChangeType.email &&
                    !trimmed.contains('@')) {
                  return 'Format email tidak valid';
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            CukonTextField(
              controller: _passwordController,
              labelText: 'Password Saat Ini',
              obscureText: true,
              validator: (value) => value == null || value.isEmpty
                  ? 'Password wajib diisi'
                  : null,
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 12),
              NotificationHelper.errorBanner(_errorMessage!),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: _isLoading ? null : () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        SizedBox(
          width: 120,
          child: CukonButton(
            label: 'Kirim',
            isLoading: _isLoading,
            onPressed: _submit,
          ),
        ),
      ],
    );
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
