import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../auth/domain/auth_state.dart';
import '../../../auth/presentation/auth_provider.dart';
import '../../../customer/presentation/screens/edit_profile_screen.dart';

class BarberAccountInfoScreen extends ConsumerWidget {
  const BarberAccountInfoScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authState = ref.watch(authProvider);
    final user = authState is AuthSuccess ? authState.user : null;
    final name = user?['name']?.toString().trim() ?? '';
    final displayName = name.isEmpty ? 'Pegawai Barber' : name;
    final phone = _formatLocalPhone(user?['phone']);
    final email = user?['email']?.toString().trim() ?? '';
    final id = user?['id']?.toString();
    final employeeId = id == null || id.isEmpty
        ? '-'
        : '#${id.padLeft(7, '0')}';
    final registeredAt = _formatRegistrationDate(user?['created_at']);
    final photoUrl = user?['photo_url']?.toString() ??
        user?['profile_photo_url']?.toString() ??
        user?['avatar_url']?.toString() ??
        '';

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        appBar: AppBar(
          backgroundColor: AppColors.gold500,
          foregroundColor: AppColors.white,
          systemOverlayStyle: const SystemUiOverlayStyle(
            statusBarColor: Colors.transparent,
            statusBarIconBrightness: Brightness.light,
            statusBarBrightness: Brightness.dark,
          ),
          title: const Text(
            'Informasi Akun Pegawai',
            style: TextStyle(
              color: AppColors.white,
              fontSize: 18,
              fontWeight: FontWeight.w700,
            ),
          ),
          leading: IconButton(
            onPressed: () => Navigator.of(context).maybePop(),
            icon: const Icon(LucideIcons.arrowLeft, color: AppColors.white),
          ),
        ),
        body: RefreshIndicator(
          color: AppColors.gold500,
          onRefresh: () => ref.read(authProvider.notifier).fetchProfile(),
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
          children: [
            _AccountCard(
              child: Row(
                children: [
                  _BarberAvatar(name: displayName, size: 52, photoUrl: photoUrl),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          displayName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: AppColors.gray900,
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          phone == 'Belum diatur'
                              ? 'Nomor HP belum diatur'
                              : phone,
                          style: const TextStyle(
                            color: AppColors.gray500,
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(height: 8),
                        const _StatusBadge(label: 'Pegawai Barber Resmi'),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            _AccountCard(
              title: 'Identitas Akun',
              children: [
                _AccountInfoRow(
                  label: 'ID Pegawai',
                  value: employeeId,
                  icon: LucideIcons.badgeCheck,
                ),
                _AccountInfoRow(
                  label: 'Nama Lengkap',
                  value: displayName,
                  icon: LucideIcons.user,
                ),
                _AccountInfoRow(
                  label: 'Nomor Telepon',
                  value: phone,
                  icon: LucideIcons.phone,
                ),
                _AccountInfoRow(
                  label: 'Email',
                  value: email.isEmpty ? 'Belum diatur' : email,
                  icon: LucideIcons.mail,
                  isLast: true,
                ),
              ],
            ),
            const SizedBox(height: 14),
            _AccountCard(
              title: 'Kepegawaian & Penugasan',
              children: [
                const _AccountInfoRow(
                  label: 'Jabatan',
                  value: 'Pegawai Barber Resmi CUKON',
                  icon: LucideIcons.briefcase,
                ),
                const _AccountInfoRow(
                  label: 'Wilayah Operasional',
                  value: 'Panjalu & Sekitarnya (Kab. Ciamis)',
                  icon: LucideIcons.mapPin,
                ),
                _AccountInfoRow(
                  label: 'Tanggal Terdaftar',
                  value: registeredAt,
                  icon: LucideIcons.calendar,
                ),
                const _AccountStatusRow(),
              ],
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => const EditProfileScreen(),
                ),
              ),
              icon: const Icon(LucideIcons.pencil, size: 18),
              label: const Text('Ubah Data Diri'),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.gold700,
                side: const BorderSide(color: AppColors.gold500),
                padding: const EdgeInsets.symmetric(vertical: 14),
                textStyle: const TextStyle(fontWeight: FontWeight.w600),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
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

class _AccountCard extends StatelessWidget {
  const _AccountCard({this.title, this.child, this.children});

  final String? title;
  final Widget? child;
  final List<Widget>? children;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (title != null) ...[
            Text(
              title!,
              style: const TextStyle(
                color: AppColors.gray900,
                fontSize: 15,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 14),
          ],
          if (child != null) child!,
          if (children != null) ...children!,
        ],
      ),
    );
  }
}

class _BarberAvatar extends StatelessWidget {
  const _BarberAvatar({
    required this.name,
    required this.size,
    this.photoUrl,
  });

  final String name;
  final double size;
  final String? photoUrl;

  @override
  Widget build(BuildContext context) {
    return ClipOval(
      child: SizedBox(
        width: size,
        height: size,
        child: (photoUrl != null && photoUrl!.trim().isNotEmpty)
            ? CachedNetworkImage(
                imageUrl: photoUrl!,
                fit: BoxFit.cover,
                placeholder: (_, _) => _initialsAvatar(name),
                errorWidget: (_, _, _) => _initialsAvatar(name),
              )
            : _initialsAvatar(name),
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: AppColors.statusSuccess.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        label,
        style: const TextStyle(
          color: AppColors.statusSuccess,
          fontSize: 11,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

class _AccountInfoRow extends StatelessWidget {
  const _AccountInfoRow({
    required this.label,
    required this.value,
    required this.icon,
    this.isLast = false,
  });

  final String label;
  final String value;
  final IconData icon;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: AppColors.gold600),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(
                    color: AppColors.gray500,
                    fontSize: 12,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  value,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _AccountStatusRow extends StatelessWidget {
  const _AccountStatusRow();

  @override
  Widget build(BuildContext context) {
    return const Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(LucideIcons.checkCircle, size: 18, color: AppColors.statusSuccess),
        SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Status Akun',
                style: TextStyle(color: AppColors.gray500, fontSize: 12),
              ),
              SizedBox(height: 5),
              _StatusBadge(label: 'Aktif & Terverifikasi'),
            ],
          ),
        ),
      ],
    );
  }
}

Widget _initialsAvatar(String name) {
  final initials = name
      .trim()
      .split(RegExp(r'\s+'))
      .where((part) => part.isNotEmpty)
      .take(2)
      .map((part) => part[0].toUpperCase())
      .join();

  return Container(
    color: AppColors.gold100,
    alignment: Alignment.center,
    child: Text(
      initials.isEmpty ? 'PB' : initials,
      style: const TextStyle(
        color: AppColors.gold700,
        fontSize: 18,
        fontWeight: FontWeight.w700,
      ),
    ),
  );
}

String _formatLocalPhone(dynamic value) {
  var digits = value?.toString().replaceAll(RegExp(r'\D'), '') ?? '';
  if (digits.isEmpty) return 'Belum diatur';
  if (digits.startsWith('62')) {
    digits = '0${digits.substring(2)}';
  } else if (digits.startsWith('8')) {
    digits = '0$digits';
  }

  final groups = <String>[];
  if (digits.length <= 4) return digits;
  groups.add(digits.substring(0, 4));
  var remaining = digits.substring(4);
  while (remaining.length > 4) {
    groups.add(remaining.substring(0, 4));
    remaining = remaining.substring(4);
  }
  if (remaining.isNotEmpty) groups.add(remaining);
  return groups.join('-');
}

String _formatRegistrationDate(dynamic value) {
  final date = DateTime.tryParse(value?.toString() ?? '')?.toLocal();
  if (date == null) return 'Belum diketahui';
  const months = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];
  final day = date.day.toString().padLeft(2, '0');
  return '$day ${months[date.month - 1]} ${date.year}';
}
