import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:upgrader/upgrader.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/fcm_service.dart';
import 'customer_home_screen.dart';
import 'customer_order_history_screen.dart';
import 'customer_profile_screen.dart';

class CustomerMainShell extends ConsumerStatefulWidget {
  const CustomerMainShell({super.key});

  @override
  ConsumerState<CustomerMainShell> createState() => _CustomerMainShellState();
}

class _CustomerMainShellState extends ConsumerState<CustomerMainShell> {
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkAndRequestPermissions();
      if (FcmService.hasPendingNotification) {
        Future.delayed(const Duration(milliseconds: 400), () {
          FcmService.triggerPendingNavigation();
        });
      }
    });
  }

  Future<void> _checkAndRequestPermissions() async {
    const storage = FlutterSecureStorage();
    final alreadyPrompted = await storage.read(
      key: 'cukon_pre_permission_shown',
    );
    if (alreadyPrompted == 'true') return;

    if (!mounted) return;
    final userAgreed = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext dialogContext) {
        return AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: const Text("Izin Akses Aplikasi"),
          content: const Text(
            "Aplikasi CUKON membutuhkan beberapa izin akses agar dapat "
            "berfungsi optimal:\n\n"
            "• Lokasi: Untuk mencari barber terdekat & titik pemesanan cukur.\n"
            "• Kamera: Untuk mengambil foto profil & avatar.\n"
            "• Notifikasi: Untuk menerima update status pesanan & informasi "
            "penting.",
          ),
          actions: [
            TextButton(
              child: const Text(
                "Setuju & Lanjutkan",
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
              onPressed: () => Navigator.of(dialogContext).pop(true),
            ),
          ],
        );
      },
    );

    if (userAgreed == true) {
      await storage.write(key: 'cukon_pre_permission_shown', value: 'true');
      await [
        Permission.location,
        Permission.camera,
        Permission.notification,
      ].request();
    }
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      const CustomerHomeScreen(),
      const CustomerOrderHistoryScreen(),
      CustomerProfileScreen(isActive: _currentIndex == 2),
    ];

    return UpgradeAlert(
      upgrader: Upgrader(),
      dialogStyle: UpgradeDialogStyle.material,
      barrierDismissible: false,
      shouldPopScope: () => false,
      showIgnore: false,
      showLater: true,
      child: AnnotatedRegion<SystemUiOverlayStyle>(
        value: const SystemUiOverlayStyle(
          statusBarColor: Colors.transparent,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        child: Scaffold(
          backgroundColor: AppColors.gray50,
          body: IndexedStack(index: _currentIndex, children: pages),
          bottomNavigationBar: BottomNavigationBar(
            currentIndex: _currentIndex,
            onTap: (index) {
              if (index == 0) ref.invalidate(customerOrderHistoryProvider);
              setState(() => _currentIndex = index);
            },
            selectedItemColor: AppColors.gold500,
            unselectedItemColor: AppColors.gray400,
            backgroundColor: AppColors.white,
            type: BottomNavigationBarType.fixed,
            items: const [
              BottomNavigationBarItem(
                icon: Icon(LucideIcons.home),
                label: 'Beranda',
              ),
              BottomNavigationBarItem(
                icon: Icon(LucideIcons.history),
                label: 'Riwayat',
              ),
              BottomNavigationBarItem(
                icon: Icon(LucideIcons.user),
                label: 'Profil',
              ),
            ],
          ),
        ),
      ),
    );
  }
}
