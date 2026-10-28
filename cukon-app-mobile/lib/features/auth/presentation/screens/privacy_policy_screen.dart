import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';

class PrivacyPolicyScreen extends StatelessWidget {
  const PrivacyPolicyScreen({super.key});

  static const _sections = [
    (
      title: 'Informasi yang Dikumpulkan',
      body:
          'Kami mengumpulkan data yang diperlukan untuk menyediakan layanan, '
          'termasuk data identitas, nomor telepon, alamat cukur, dan preferensi '
          'layanan Anda.',
    ),
    (
      title: 'Penggunaan Data',
      body:
          'Data digunakan untuk memproses pesanan, menugaskan barber ke lokasi '
          'pelanggan, serta melakukan verifikasi dan menjaga keamanan akun.',
    ),
    (
      title: 'Keamanan Data',
      body:
          'Kami menerapkan langkah perlindungan yang wajar, termasuk enkripsi '
          'kata sandi, proteksi sesi akun, dan pembatasan akses data hanya '
          'kepada pihak yang memerlukannya untuk menjalankan layanan.',
    ),
    (
      title: 'Berbagi Data kepada Mitra Barber',
      body:
          'Data alamat hanya dibagikan kepada barber yang menerima pesanan '
          'Anda, agar barber dapat menuju lokasi layanan yang telah ditentukan.',
    ),
    (
      title: 'Hak Pengguna & Penghapusan Akun',
      body:
          'Anda berhak mengubah data akun dan meminta penghapusan akun secara '
          'permanen. Penghapusan akun dapat menyebabkan akses ke layanan dan '
          'data terkait akun tidak lagi tersedia, sesuai ketentuan yang berlaku.',
    ),
    (
      title: 'Perubahan Kebijakan Privasi',
      body:
          'Kebijakan ini dapat diperbarui seiring perubahan layanan atau '
          'peraturan. Kebijakan terbaru akan tersedia melalui aplikasi dan '
          'berlaku sejak dipublikasikan.',
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        title: const Text(
          'Kebijakan Privasi',
          style: TextStyle(
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: AppColors.charcoal950,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(
                color: AppColors.gold500.withValues(alpha: 0.45),
              ),
            ),
            child: Column(
              children: [
                const Icon(
                  Icons.verified_user_outlined,
                  color: AppColors.gold300,
                  size: 32,
                ),
                const SizedBox(height: 12),
                Text(
                  'Privasi Anda adalah Prioritas Kami',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.manrope(
                    color: AppColors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Kami menjaga informasi Anda dan menggunakannya secara '
                  'bertanggung jawab untuk mendukung layanan Cukon.',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.manrope(
                    color: AppColors.gray300,
                    fontSize: 13,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          for (var index = 0; index < _sections.length; index++)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _PrivacySection(
                number: index + 1,
                title: _sections[index].title,
                body: _sections[index].body,
              ),
            ),
          const SizedBox(height: 16),
          const Divider(color: AppColors.gray200),
          const SizedBox(height: 12),
          Text(
            '© ${DateTime.now().year} Cukon. All Rights Reserved.',
            textAlign: TextAlign.center,
            style: GoogleFonts.manrope(
              color: AppColors.gray500,
              fontSize: 11,
              fontWeight: FontWeight.w500,
            ),
          ),
          const SizedBox(height: 12),
        ],
      ),
    );
  }
}

class _PrivacySection extends StatelessWidget {
  const _PrivacySection({
    required this.number,
    required this.title,
    required this.body,
  });

  final int number;
  final String title;
  final String body;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: const BorderSide(color: AppColors.gray200),
      ),
      child: ExpansionTile(
        tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
        childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        leading: CircleAvatar(
          radius: 15,
          backgroundColor: AppColors.gold50,
          child: Text(
            '$number',
            style: const TextStyle(
              color: AppColors.gold700,
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
        title: Text(
          title,
          style: GoogleFonts.manrope(
            color: AppColors.gray900,
            fontSize: 14,
            fontWeight: FontWeight.w700,
          ),
        ),
        iconColor: AppColors.gold700,
        collapsedIconColor: AppColors.gray500,
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: Text(
              body,
              style: GoogleFonts.manrope(
                color: AppColors.gray600,
                fontSize: 13,
                height: 1.6,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
