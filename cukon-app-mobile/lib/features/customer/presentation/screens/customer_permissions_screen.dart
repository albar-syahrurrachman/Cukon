import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';

class CustomerPermissionsScreen extends StatelessWidget {
  const CustomerPermissionsScreen({super.key});

  static const _permissions = [
    (
      title: 'Notifikasi',
      icon: LucideIcons.bell,
      details: [
        'Update status pesanan barber (Dikonfirmasi, Barber Menuju Lokasi, Sedang Dicukur, Selesai)',
        'Pengingat jadwal booking cukur',
        'Info promo dan diskon eksklusif Cukon VIP',
      ],
    ),
    (
      title: 'Lokasi',
      icon: LucideIcons.mapPin,
      details: [
        'Menentukan titik alamat rumah/kantor untuk kedatangan barber on-demand',
        'Estimasi jarak dan waktu tempuh barber menuju lokasimu',
      ],
    ),
    (
      title: 'Kamera',
      icon: LucideIcons.camera,
      details: [
        'Memotret foto langsung untuk foto profil akun',
        'Memotret bukti transfer/pembayaran cukur',
      ],
    ),
    (
      title: 'Penyimpanan & Galeri Foto',
      icon: LucideIcons.images,
      details: [
        'Memilih foto profil dari galeri HP',
        'Mengunggah file struk/bukti transfer pembayaran dari galeri',
      ],
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        title: const Text('Perizinan Aplikasi'),
      ),
      body: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _permissions.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          final permission = _permissions[index];
          return Card(
            color: AppColors.white,
            elevation: 0,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: const BorderSide(color: AppColors.gray200),
            ),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(9),
                        decoration: BoxDecoration(
                          color: AppColors.gold50,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Icon(
                          permission.icon,
                          size: 20,
                          color: AppColors.gold700,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          permission.title,
                          style: const TextStyle(
                            color: AppColors.gray900,
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                      const Icon(
                        LucideIcons.circleCheck,
                        color: AppColors.statusSuccess,
                        size: 20,
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  ...permission.details.map(
                    (detail) => Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(
                            LucideIcons.check,
                            size: 16,
                            color: AppColors.gold700,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              detail,
                              style: const TextStyle(
                                color: AppColors.gray600,
                                fontSize: 13,
                                height: 1.45,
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
        },
      ),
    );
  }
}
