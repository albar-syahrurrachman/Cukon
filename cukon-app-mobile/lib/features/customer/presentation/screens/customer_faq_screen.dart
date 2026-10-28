import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';

class CustomerFaqScreen extends StatelessWidget {
  const CustomerFaqScreen({super.key});

  static const _categories = [
    (
      title: 'Pemesanan & Jadwal Barber',
      icon: LucideIcons.calendarDays,
      questions: [
        (
          question: 'Bagaimana cara memesan barber ke lokasi saya?',
          answer:
              'Pilih layanan yang diinginkan, masukkan alamat, lalu tentukan '
              'jadwal yang tersedia. Periksa kembali rincian pesanan sebelum '
              'mengonfirmasi pemesanan.',
        ),
        (
          question: 'Bagaimana cara memilih barber favorit?',
          answer:
              'Saat memilih barber, Anda dapat memilih barber yang tersedia '
              'dari daftar di aplikasi. Jika fitur favorit tersedia, tandai '
              'barber pilihan agar lebih mudah ditemukan pada pemesanan '
              'berikutnya.',
        ),
        (
          question: 'Bagaimana cara membatalkan atau mengubah jadwal?',
          answer:
              'Buka detail pesanan untuk melihat pilihan pembatalan atau '
              'perubahan jadwal. Perubahan bergantung pada status pesanan dan '
              'ketersediaan barber. Biaya atau ketentuan pembatalan akan '
              'mengikuti informasi yang ditampilkan di aplikasi.',
        ),
      ],
    ),
    (
      title: 'Layanan & Higienitas',
      icon: LucideIcons.scissors,
      questions: [
        (
          question: 'Jenis layanan cukur dan grooming apa yang tersedia?',
          answer:
              'Jenis layanan, rincian, dan harga dapat dilihat pada daftar '
              'layanan di aplikasi. Pilihan yang tersedia dapat berbeda '
              'bergantung pada area dan barber.',
        ),
        (
          question: 'Bagaimana standar kebersihan alat barber?',
          answer:
              'Barber diharapkan menjaga kebersihan diri dan area kerja serta '
              'membersihkan atau mensterilkan alat sesuai praktik higienis '
              'yang berlaku. Sampaikan kebutuhan atau kekhawatiran Anda '
              'kepada barber sebelum layanan dimulai.',
        ),
      ],
    ),
    (
      title: 'Pembayaran & Poin Loyalitas',
      icon: LucideIcons.walletCards,
      questions: [
        (
          question: 'Metode pembayaran apa saja yang didukung?',
          answer:
              'Metode pembayaran yang tersedia akan ditampilkan pada halaman '
              'pembayaran sebelum pesanan dikonfirmasi. Pilihan dapat berbeda '
              'sewaktu-waktu.',
        ),
        (
          question: 'Bagaimana cara mengumpulkan dan menukar poin loyalitas?',
          answer:
              'Jika program poin tersedia untuk akun Anda, informasi '
              'perolehan dan penukaran poin dapat dilihat pada bagian poin '
              'atau promo di aplikasi. Syarat dan jumlah poin mengikuti '
              'ketentuan program yang sedang berlaku.',
        ),
        (
          question: 'Apa itu member Cukon Prioritas?',
          answer:
              'Cukon Prioritas adalah program keanggotaan dengan manfaat '
              'sesuai ketentuan yang berlaku. Periksa bagian keanggotaan atau '
              'promo di aplikasi untuk mengetahui ketersediaan, manfaat, dan '
              'syaratnya.',
        ),
      ],
    ),
    (
      title: 'Pengaturan Akun & Keamanan',
      icon: LucideIcons.shieldCheck,
      questions: [
        (
          question: 'Bagaimana cara mengubah kata sandi?',
          answer:
              'Buka halaman profil atau pengaturan akun dan pilih opsi untuk '
              'mengubah kata sandi. Jika Anda tidak dapat masuk, gunakan '
              'proses pemulihan akun yang tersedia di halaman masuk.',
        ),
        (
          question: 'Bagaimana cara menambah atau mengubah alamat?',
          answer:
              'Buka pengaturan alamat pada profil atau saat membuat pesanan. '
              'Tambahkan alamat baru, lengkapi detail lokasi, lalu simpan '
              'agar dapat dipilih untuk pemesanan berikutnya.',
        ),
        (
          question: 'Bagaimana cara mengelola perangkat yang terhubung?',
          answer:
              'Periksa pengaturan keamanan akun untuk melihat opsi pengelolaan '
              'perangkat atau sesi yang tersedia. Jangan bagikan kata sandi '
              'atau kode verifikasi kepada siapa pun. Jika menemukan aktivitas '
              'yang mencurigakan, segera hubungi Customer Service.',
        ),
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
        elevation: 0,
        title: const Text(
          'FAQ',
          style: TextStyle(fontWeight: FontWeight.w700, color: AppColors.white),
        ),
        iconTheme: const IconThemeData(color: AppColors.white),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.gray200),
            ),
            child: Column(
              children: [
                Container(
                  width: 56,
                  height: 56,
                  decoration: const BoxDecoration(
                    color: AppColors.gold50,
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    LucideIcons.circleHelp,
                    color: AppColors.gold700,
                    size: 28,
                  ),
                ),
                const SizedBox(height: 14),
                const Text(
                  'Pertanyaan yang Sering Ditanyakan',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.gray900,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Temukan jawaban seputar pemesanan, layanan, pembayaran, '
                  'dan pengaturan akun Cukon.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.gray600,
                    fontSize: 13,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          for (final category in _categories)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Card(
                color: AppColors.white,
                elevation: 0,
                margin: EdgeInsets.zero,
                clipBehavior: Clip.antiAlias,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                  side: const BorderSide(color: AppColors.gray200),
                ),
                child: ExpansionTile(
                  leading: Icon(category.icon, color: AppColors.gold700),
                  iconColor: AppColors.gold700,
                  collapsedIconColor: AppColors.gold700,
                  tilePadding: const EdgeInsets.symmetric(horizontal: 16),
                  childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                  title: Text(
                    category.title,
                    style: const TextStyle(
                      color: AppColors.gray900,
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  children: [
                    for (final item in category.questions)
                      ExpansionTile(
                        tilePadding: const EdgeInsets.symmetric(horizontal: 4),
                        childrenPadding: const EdgeInsets.fromLTRB(
                          12,
                          0,
                          12,
                          12,
                        ),
                        leading: const Icon(
                          LucideIcons.circleHelp,
                          color: AppColors.gold700,
                          size: 18,
                        ),
                        iconColor: AppColors.gold700,
                        collapsedIconColor: AppColors.gold700,
                        title: Text(
                          item.question,
                          style: const TextStyle(
                            color: AppColors.gray700,
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        children: [
                          Text(
                            item.answer,
                            style: const TextStyle(
                              color: AppColors.gray600,
                              fontSize: 13,
                              height: 1.5,
                            ),
                          ),
                        ],
                      ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 8),
          const Divider(color: AppColors.gray200),
          const SizedBox(height: 8),
          Text(
            '© ${DateTime.now().year} Cukon. All Rights Reserved.',
            textAlign: TextAlign.center,
            style: const TextStyle(color: AppColors.gray500, fontSize: 11),
          ),
          const SizedBox(height: 8),
        ],
      ),
    );
  }
}
