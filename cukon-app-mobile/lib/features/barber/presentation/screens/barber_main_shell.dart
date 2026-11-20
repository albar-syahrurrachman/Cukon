import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../services/fcm_service.dart';
import 'barber_dispatch_screen.dart';
import 'barber_order_history_screen.dart';
import 'barber_wallet_screen.dart';
import 'barber_profile_screen.dart';

class BarberMainShell extends StatefulWidget {
  const BarberMainShell({super.key});

  @override
  State<BarberMainShell> createState() => _BarberMainShellState();
}

class _BarberMainShellState extends State<BarberMainShell> {
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (FcmService.hasPendingNotification) {
        Future.delayed(const Duration(milliseconds: 400), () {
          FcmService.triggerPendingNavigation();
        });
      }
    });
  }

  final List<Widget> _pages = const [
    BarberDispatchScreen(),
    BarberOrderHistoryScreen(),
    BarberWalletScreen(),
    BarberProfileScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.gray50,
        body: IndexedStack(index: _currentIndex, children: _pages),
        bottomNavigationBar: BottomNavigationBar(
          currentIndex: _currentIndex,
          onTap: (index) => setState(() => _currentIndex = index),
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
              icon: Icon(LucideIcons.banknote),
              label: 'Setoran Kas',
            ),
            BottomNavigationBarItem(
              icon: Icon(LucideIcons.user),
              label: 'Profil',
            ),
          ],
        ),
      ),
    );
  }
}
