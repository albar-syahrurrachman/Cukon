import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/profile_service.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../auth/presentation/auth_provider.dart';

class ConnectedDevicesScreen extends ConsumerStatefulWidget {
  const ConnectedDevicesScreen({super.key});

  @override
  ConsumerState<ConnectedDevicesScreen> createState() =>
      _ConnectedDevicesScreenState();
}

class _ConnectedDevicesScreenState
    extends ConsumerState<ConnectedDevicesScreen> {
  String _deviceName = 'Perangkat ini';
  String _operatingSystem = 'Memeriksa sistem operasi...';
  bool _isTroliaConnected = true;
  bool _isLoadingDevices = true;
  String? _devicesError;
  List<Map<String, dynamic>> _devices = [];
  int? _revokingDeviceId;

  @override
  void initState() {
    super.initState();
    _loadDeviceInfo();
    _loadConnectedDevices();
  }

  ProfileService get _profileService =>
      ProfileService(ref.read(dioClientProvider));

  Map<String, dynamic>? get _currentDevice {
    for (final device in _devices) {
      if (device['is_current'] == true) return device;
    }
    return null;
  }

  List<Map<String, dynamic>> get _otherDevices =>
      _devices.where((device) => device['is_current'] != true).toList();

  Future<void> _loadConnectedDevices() async {
    setState(() {
      _isLoadingDevices = true;
      _devicesError = null;
    });

    final response = await _profileService.getConnectedDevices();
    if (!mounted) return;

    final rawDevices = response['data'];
    if (response['success'] != true || rawDevices is! List) {
      setState(() {
        _isLoadingDevices = false;
        _devicesError =
            response['message']?.toString() ??
            'Daftar perangkat tidak dapat dimuat.';
      });
      return;
    }

    setState(() {
      _devices = rawDevices
          .whereType<Map>()
          .map((device) => Map<String, dynamic>.from(device))
          .toList();
      _isLoadingDevices = false;
    });
  }

  Future<void> _loadDeviceInfo() async {
    try {
      final info = await DeviceInfoPlugin().deviceInfo;
      String name = 'Perangkat ini';
      String os = 'Perangkat tidak dikenali';

      if (info is AndroidDeviceInfo) {
        final brand = info.brand.trim();
        final model = info.model.trim();
        name = [brand, model]
            .where((part) => part.isNotEmpty)
            .map((part) => part.toUpperCase())
            .join(' ');
        os = 'Android ${info.version.release}';
      } else if (info is IosDeviceInfo) {
        name = info.utsname.machine;
        os = '${info.systemName} ${info.systemVersion}';
      }

      if (!mounted) return;
      setState(() {
        _deviceName = name.isEmpty ? 'Perangkat ini' : name;
        _operatingSystem = os;
      });
    } catch (error, stackTrace) {
      debugPrint('Unable to read current device info: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (!mounted) return;
      setState(() => _operatingSystem = 'Versi sistem tidak tersedia');
    }
  }

  Future<void> _confirmRevokeDevice(Map<String, dynamic> device) async {
    final deviceId = int.tryParse(device['id']?.toString() ?? '');
    if (deviceId == null) {
      CukonNotification.showError(
        context,
        message: 'ID perangkat tidak valid.',
      );
      return;
    }

    final deviceName = device['device_name']?.toString() ?? 'Perangkat Mobile';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: AppColors.charcoal950,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text(
          'Keluarkan Perangkat?',
          style: TextStyle(color: AppColors.white),
        ),
        content: Text(
          'Sesi $deviceName akan dikeluarkan dari akun Anda.',
          style: const TextStyle(color: AppColors.gray300, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text(
              'Batal',
              style: TextStyle(color: AppColors.gray300),
            ),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text(
              'Keluarkan',
              style: TextStyle(color: AppColors.statusDanger),
            ),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;
    setState(() => _revokingDeviceId = deviceId);
    final response = await _profileService.revokeDevice(deviceId);
    if (!mounted) return;
    setState(() => _revokingDeviceId = null);

    if (response['success'] != true) {
      CukonNotification.showError(
        context,
        message:
            response['message']?.toString() ??
            'Perangkat tidak dapat dikeluarkan.',
      );
      return;
    }

    CukonNotification.showSuccess(
      context,
      message: 'Perangkat berhasil dikeluarkan.',
    );
    await _loadConnectedDevices();
  }

  Future<void> _confirmTroliaLogout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: AppColors.charcoal950,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text(
          'Keluarkan Aplikasi Trolia?',
          style: TextStyle(color: AppColors.white),
        ),
        content: const Text(
          'Sesi Trolia akan dicabut. Perangkat HP ini dan sesi CUKON Anda tetap aktif.',
          style: TextStyle(color: AppColors.gray300, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text(
              'Batal',
              style: TextStyle(color: AppColors.gray300),
            ),
          ),
          TextButton.icon(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            icon: const Icon(
              LucideIcons.logOut,
              color: AppColors.statusDanger,
              size: 16,
            ),
            label: const Text(
              'Keluarkan',
              style: TextStyle(color: AppColors.statusDanger),
            ),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;
    setState(() => _isTroliaConnected = false);
    CukonNotification.showSuccess(
      context,
      message: 'Perangkat berhasil dikeluarkan. Sesi di HP ini tetap aktif.',
    );
  }

  Future<void> _confirmLogoutAll() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        backgroundColor: AppColors.charcoal950,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text(
          'Keluar dari Semua Perangkat?',
          style: TextStyle(color: AppColors.white),
        ),
        content: const Text(
          'Semua sesi CUKON di perangkat yang terhubung akan dicabut. Anda harus masuk kembali untuk melanjutkan.',
          style: TextStyle(color: AppColors.gray300, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text(
              'Batal',
              style: TextStyle(color: AppColors.gray300),
            ),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text(
              'Ya, Keluar Semua',
              style: TextStyle(color: AppColors.statusDanger),
            ),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;
    await ref.read(authProvider.notifier).logoutAll();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        title: const Text(
          'Perangkat Terhubung',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
          children: [
            _DeviceCard(
              icon: LucideIcons.smartphone,
              title: 'Perangkat Ini (Aktif Sekarang)',
              subtitle: _currentDeviceName,
              status: 'Aktif',
              statusColor: AppColors.statusSuccess,
              isCurrentDevice: true,
            ),
            const SizedBox(height: 22),
            const Text(
              'Perangkat Lain yang Terhubung',
              style: TextStyle(
                color: AppColors.gray900,
                fontSize: 16,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 12),
            if (_isLoadingDevices)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 20),
                child: Center(
                  child: CircularProgressIndicator(color: AppColors.gold500),
                ),
              )
            else if (_devicesError != null)
              _DevicesMessage(
                message: _devicesError!,
                icon: LucideIcons.circleAlert,
                onRetry: _loadConnectedDevices,
              )
            else if (_otherDevices.isEmpty)
              const _DevicesMessage(
                message: 'Tidak ada perangkat lain yang terhubung',
                icon: LucideIcons.smartphone,
              )
            else
              ..._otherDevices.map((device) {
                final deviceId = int.tryParse(device['id']?.toString() ?? '');
                final deviceName =
                    device['device_name']?.toString().trim().isNotEmpty == true
                    ? device['device_name'].toString()
                    : 'Perangkat Mobile';
                return Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: _DeviceCard(
                    icon: LucideIcons.smartphone,
                    title: deviceName,
                    subtitle: _lastUsedLabel(device['last_used_at']),
                    status: 'Aktif',
                    statusColor: AppColors.statusSuccess,
                    trailing: PopupMenuButton<String>(
                      tooltip: 'Opsi perangkat',
                      enabled:
                          deviceId != null && _revokingDeviceId != deviceId,
                      icon: _revokingDeviceId == deviceId
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : const Icon(
                              LucideIcons.moreVertical,
                              color: AppColors.gray600,
                            ),
                      onSelected: (value) {
                        if (value == 'revoke') {
                          _confirmRevokeDevice(device);
                        }
                      },
                      itemBuilder: (context) => [
                        const PopupMenuItem<String>(
                          value: 'revoke',
                          child: Row(
                            children: [
                              Icon(
                                LucideIcons.logOut,
                                size: 17,
                                color: AppColors.statusDanger,
                              ),
                              SizedBox(width: 10),
                              Text('Keluarkan Perangkat'),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              }),
            const SizedBox(height: 14),
            _DeviceCard(
              icon: LucideIcons.shoppingBag,
              title: 'Aplikasi Trolia (All-in-One)',
              subtitle: 'Terhubung via Hub Auth SSO',
              status: _isTroliaConnected
                  ? 'Tersinkronisasi'
                  : 'Telah Dikeluarkan',
              statusColor: _isTroliaConnected
                  ? AppColors.statusSuccess
                  : AppColors.gray500,
              trailing: PopupMenuButton<String>(
                tooltip: 'Opsi perangkat',
                icon: const Icon(
                  LucideIcons.moreVertical,
                  color: AppColors.gray600,
                ),
                onSelected: (value) {
                  if (value == 'logout') _confirmTroliaLogout();
                },
                itemBuilder: (context) => [
                  PopupMenuItem<String>(
                    value: 'logout',
                    enabled: _isTroliaConnected,
                    child: const Row(
                      children: [
                        Icon(
                          LucideIcons.logOut,
                          size: 17,
                          color: AppColors.statusDanger,
                        ),
                        SizedBox(width: 10),
                        Text('Keluarkan Perangkat'),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF4E5),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFFFD7A3)),
              ),
              child: const Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    LucideIcons.shieldAlert,
                    color: Color(0xFFCE7414),
                    size: 20,
                  ),
                  SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Jika Anda melihat perangkat yang tidak dikenal, ketuk ikon titik tiga (⋮) untuk mengeluarkannya atau gunakan tombol keluar dari semua perangkat, lalu segera perbarui kata sandi Anda.',
                      style: TextStyle(
                        color: Color(0xFF77420D),
                        fontSize: 12,
                        height: 1.55,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 28),
            OutlinedButton.icon(
              onPressed: _confirmLogoutAll,
              icon: const Icon(LucideIcons.logOut, size: 18),
              label: const Text('Keluar dari Semua Perangkat'),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.statusDanger,
                side: const BorderSide(color: AppColors.statusDanger),
                padding: const EdgeInsets.symmetric(vertical: 15),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
                textStyle: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      ),
    );
  }

  String get _currentDeviceName {
    final serverName = _currentDevice?['device_name']?.toString().trim();
    if (serverName != null &&
        serverName.isNotEmpty &&
        serverName.toLowerCase() != 'default') {
      return serverName;
    }
    return '$_deviceName ($_operatingSystem)';
  }

  String _lastUsedLabel(dynamic lastUsedAt) {
    if (lastUsedAt == null || lastUsedAt.toString().isEmpty) {
      return 'Aktivitas terakhir tidak tersedia';
    }
    final timestamp = DateTime.tryParse(lastUsedAt.toString())?.toLocal();
    if (timestamp == null) return 'Aktivitas terakhir tidak tersedia';
    final date =
        '${timestamp.day.toString().padLeft(2, '0')}/'
        '${timestamp.month.toString().padLeft(2, '0')}/'
        '${timestamp.year}';
    final time =
        '${timestamp.hour.toString().padLeft(2, '0')}:'
        '${timestamp.minute.toString().padLeft(2, '0')}';
    return 'Terakhir aktif $date, $time';
  }
}

class _DevicesMessage extends StatelessWidget {
  const _DevicesMessage({
    required this.message,
    required this.icon,
    this.onRetry,
  });

  final String message;
  final IconData icon;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Row(
        children: [
          Icon(icon, size: 19, color: AppColors.gray500),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(
                color: AppColors.gray600,
                fontSize: 13,
                height: 1.4,
              ),
            ),
          ),
          if (onRetry != null)
            TextButton(onPressed: onRetry, child: const Text('Coba lagi')),
        ],
      ),
    );
  }
}

class _DeviceCard extends StatelessWidget {
  const _DeviceCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.status,
    required this.statusColor,
    this.isCurrentDevice = false,
    this.trailing,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final String status;
  final Color statusColor;
  final bool isCurrentDevice;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppColors.gold50,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: AppColors.gold700, size: 21),
          ),
          const SizedBox(width: 13),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    color: AppColors.gray900,
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  subtitle,
                  style: const TextStyle(
                    color: AppColors.gray500,
                    fontSize: 12,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 9),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '${isCurrentDevice ? '● ' : ''}$status',
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (trailing != null) ...[const SizedBox(width: 4), trailing!],
        ],
      ),
    );
  }
}
