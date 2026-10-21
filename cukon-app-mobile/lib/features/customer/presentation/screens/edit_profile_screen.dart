import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../../shared/utils/notification_helper.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';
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
  bool _readyToPop = false;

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
        NotificationHelper.showErrorBanner(
          context,
          'Profil CUKON tidak dapat diperbarui. Data tersimpan tetap ditampilkan.',
        );
      }
    } catch (error, stackTrace) {
      debugPrint('CUKON profile fetch failed: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;

      setState(() => _isLoadingProfile = false);
      NotificationHelper.showErrorBanner(
        context,
        'Gagal memuat profil. Silakan coba lagi.',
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
    _showMessage('Profil berhasil diperbarui.');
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

  Future<void> _showContactChangeDialog(
    ContactChangeType type, {
    required String email,
  }) async {
    if (type == ContactChangeType.phone && email.trim().isEmpty) {
      NotificationHelper.showErrorBanner(
        context,
        'Email akun tidak ditemukan. Silakan masuk kembali.',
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
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? AppColors.statusDanger : null,
      ),
    );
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
        appBar: AppBar(title: const Text('Edit Profil')),
        body: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            _sectionTitle('Nama'),
            const SizedBox(height: 8),
            CukonTextField(
              controller: _nameController,
              labelText: 'Nama Lengkap',
              keyboardType: TextInputType.name,
            ),
            const SizedBox(height: 20),
            _sectionTitle('Tanggal Lahir'),
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: _pickDateOfBirth,
              icon: const Icon(Icons.calendar_month_outlined),
              label: Text(
                _dateOfBirth == null
                    ? 'Pilih Tanggal Lahir'
                    : _formatDisplayDate(_dateOfBirth!),
              ),
              style: OutlinedButton.styleFrom(
                alignment: Alignment.centerLeft,
                minimumSize: const Size.fromHeight(50),
              ),
            ),
            const SizedBox(height: 20),
            _sectionTitle('Jenis Kelamin'),
            const SizedBox(height: 8),
            DropdownButtonFormField<String>(
              key: ValueKey(_gender),
              initialValue: _gender,
              decoration: const InputDecoration(
                filled: true,
                fillColor: AppColors.white,
                border: OutlineInputBorder(),
              ),
              hint: const Text('Pilih Jenis Kelamin'),
              items: const [
                DropdownMenuItem(value: 'male', child: Text('Laki-laki')),
                DropdownMenuItem(value: 'female', child: Text('Perempuan')),
              ],
              onChanged: (value) => setState(() => _gender = value),
            ),
            const SizedBox(height: 20),
            _sectionTitle('Status Pernikahan'),
            const SizedBox(height: 8),
            DropdownButtonFormField<String>(
              key: ValueKey(_maritalStatus),
              initialValue: _maritalStatus,
              decoration: const InputDecoration(
                filled: true,
                fillColor: AppColors.white,
                border: OutlineInputBorder(),
              ),
              hint: const Text('Pilih Status Pernikahan'),
              items: const [
                DropdownMenuItem(value: 'single', child: Text('Belum Menikah')),
                DropdownMenuItem(value: 'married', child: Text('Sudah Menikah')),
                DropdownMenuItem(value: 'divorced', child: Text('Cerai')),
                DropdownMenuItem(value: 'widowed', child: Text('Cerai Mati')),
              ],
              onChanged: (value) => setState(() => _maritalStatus = value),
            ),
            const SizedBox(height: 12),
            CukonButton(
              label: 'Simpan',
              isLoading: _isSavingProfile,
              onPressed: _isLoadingProfile ? null : _saveProfile,
            ),
            const SizedBox(height: 28),
            _sectionTitle('Email'),
            const SizedBox(height: 8),
            _contactRow(email),
            const SizedBox(height: 10),
            OutlinedButton(
              onPressed: () => _showContactChangeDialog(
                ContactChangeType.email,
                email: email,
              ),
              child: const Text('Ubah Email'),
            ),
            const SizedBox(height: 28),
            _sectionTitle('Nomor HP'),
            const SizedBox(height: 8),
            _contactRow(phone),
            const SizedBox(height: 10),
            OutlinedButton(
              onPressed: () => _showContactChangeDialog(
                ContactChangeType.phone,
                email: email,
              ),
              child: const Text('Ubah Nomor HP'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _sectionTitle(String title) => Text(
    title,
    style: const TextStyle(
      color: AppColors.gray900,
      fontSize: 16,
      fontWeight: FontWeight.w700,
    ),
  );

  Widget _contactRow(String value) => Container(
    width: double.infinity,
    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
    decoration: BoxDecoration(
      color: AppColors.gray100,
      borderRadius: BorderRadius.circular(10),
      border: Border.all(color: AppColors.gray200),
    ),
    child: Text(
      value.isEmpty ? '-' : value,
      style: const TextStyle(color: AppColors.gray600, fontSize: 14),
    ),
  );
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
