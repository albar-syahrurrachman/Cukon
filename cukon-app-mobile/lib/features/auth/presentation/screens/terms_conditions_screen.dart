import 'package:flutter/material.dart';

import '../../../../core/constants/app_colors.dart';

class TermsAndConditionsScreen extends StatelessWidget {
  const TermsAndConditionsScreen({super.key});

  static const _sections = [
    (
      title: 'Ketentuan Layanan Pemesanan Barber On-Demand & Reservasi',
      body:
          'CUKON (Cukur Online) membantu pengguna menemukan dan memesan layanan '
          'barber secara on-demand maupun melalui reservasi. Ketersediaan barber, '
          'jenis layanan, area jangkauan, dan waktu kedatangan bergantung pada '
          'informasi yang ditampilkan di aplikasi. CUKON bertindak sebagai '
          'platform penghubung; layanan cukur dilakukan oleh barber yang menerima '
          'pesanan.',
    ),
    (
      title: 'Akun Pengguna & Verifikasi OTP',
      body:
          'Pengguna wajib memberikan informasi yang benar, terbaru, dan dapat '
          'dihubungi. Jaga kerahasiaan kredensial akun serta kode OTP dan jangan '
          'membagikannya kepada pihak lain. Pengguna bertanggung jawab atas '
          'aktivitas yang dilakukan melalui akunnya dan harus segera menghubungi '
          'CUKON jika menduga akun digunakan tanpa izin.',
    ),
    (
      title: 'Tata Cara Pemesanan, Jadwal & Kunjungan Barber ke Lokasi',
      body:
          'Pilih layanan, lokasi, serta jadwal yang tersedia dan periksa kembali '
          'rincian pesanan sebelum mengonfirmasi. Pastikan alamat dan petunjuk '
          'lokasi akurat, perangkat dapat dihubungi, serta area layanan siap '
          'digunakan. Waktu kedatangan merupakan perkiraan dan dapat berubah '
          'karena kondisi lalu lintas, cuaca, atau keadaan operasional. '
          'Perubahan jadwal mengikuti ketersediaan barber dan fitur yang tersedia '
          'di aplikasi.',
    ),
    (
      title: 'Ketentuan Biaya Layanan & Pembayaran',
      body:
          'Harga, biaya tambahan yang berlaku, dan metode pembayaran akan '
          'ditampilkan sebelum pesanan dikonfirmasi. Pengguna bertanggung jawab '
          'memeriksa rincian tersebut dan menyelesaikan pembayaran melalui '
          'metode yang tersedia. Jangan melakukan pembayaran di luar aplikasi '
          'kecuali secara jelas diminta melalui kanal resmi CUKON.',
    ),
    (
      title: 'Kebijakan Pembatalan Pesanan & Refund',
      body:
          'Pembatalan, perubahan pesanan, biaya pembatalan, dan pengembalian dana '
          'mengikuti ketentuan yang ditampilkan di aplikasi pada saat pemesanan '
          'serta kebijakan penyedia pembayaran. Ajukan kendala pembayaran atau '
          'permintaan refund melalui dukungan resmi CUKON dengan menyertakan '
          'informasi pesanan yang diperlukan. Pengajuan akan ditinjau dan '
          'diproses sesuai hasil pemeriksaan serta ketentuan yang berlaku.',
    ),
    (
      title: 'Standar Kebersihan, Sterilisasi Alat & Keselamatan',
      body:
          'Barber diharapkan menjaga kebersihan diri dan area kerja, serta '
          'membersihkan atau mensterilkan alat sesuai praktik higienis yang '
          'berlaku. Pengguna dapat menyampaikan kebutuhan keselamatan atau '
          'kondisi khusus sebelum layanan dimulai. Hentikan layanan dan '
          'sampaikan keluhan melalui kanal CUKON apabila terdapat kondisi yang '
          'menimbulkan risiko atau ketidaknyamanan.',
    ),
    (
      title: 'Privasi & Keamanan Data Pelanggan',
      body:
          'CUKON menggunakan data yang diperlukan untuk mengelola akun, '
          'memverifikasi pengguna, memproses pesanan, membantu barber menemukan '
          'lokasi layanan, dan menyediakan dukungan. Akses lokasi digunakan '
          'sesuai fitur yang dipilih. CUKON menerapkan langkah perlindungan yang '
          'wajar dan menangani data berdasarkan kebijakan privasi serta '
          'peraturan yang berlaku. Jangan memasukkan informasi sensitif yang '
          'tidak diperlukan ke dalam kolom atau pesan aplikasi.',
    ),
    (
      title: 'Perubahan Ketentuan Layanan',
      body:
          'CUKON dapat memperbarui ketentuan ini untuk mencerminkan perubahan '
          'fitur, operasional, atau peraturan. Ketentuan terbaru akan tersedia '
          'melalui aplikasi dan berlaku sejak dipublikasikan, kecuali dinyatakan '
          'lain. Dengan terus menggunakan layanan setelah perubahan berlaku, '
          'pengguna dianggap telah membaca dan memahami ketentuan terbaru.',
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
          'Syarat & Ketentuan',
          style: TextStyle(fontWeight: FontWeight.w700, color: AppColors.white),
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
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    border: Border.all(
                      color: AppColors.gold500.withValues(alpha: 0.55),
                    ),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: const Text(
                    'DOKUMEN RESMI CUKON',
                    style: TextStyle(
                      color: AppColors.gold300,
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 1.2,
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                const Text(
                  'Ketentuan penggunaan layanan Cukon',
                  style: TextStyle(
                    color: AppColors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Mohon baca syarat dan ketentuan berikut sebelum '
                  'menggunakan layanan pemesanan barber Cukon.',
                  style: TextStyle(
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
              child: _TermsAccordionSection(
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
            style: const TextStyle(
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

class _TermsAccordionSection extends StatelessWidget {
  const _TermsAccordionSection({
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
          style: const TextStyle(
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
              style: const TextStyle(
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
