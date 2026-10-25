import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/responsive_helper.dart';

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
    final horizontalPadding = ResponsiveHelper.wp(
      context,
      6.4,
    ).clamp(20.0, 28.0);

    return Scaffold(
      backgroundColor: AppColors.charcoal950,
      extendBodyBehindAppBar: true,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(
            Icons.arrow_back_ios_new_rounded,
            color: AppColors.gold500,
          ),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Syarat & Ketentuan',
          style: GoogleFonts.manrope(
            color: AppColors.white,
            fontWeight: FontWeight.w700,
          ),
        ),
        centerTitle: true,
      ),
      body: Stack(
        fit: StackFit.expand,
        children: [
          Image.asset('assets/images/barbershop.png', fit: BoxFit.cover),
          const DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  Color(0xCC14120F),
                  Color(0xB314120F),
                  Color(0xF214120F),
                ],
              ),
            ),
          ),
          SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(
                horizontalPadding,
                ResponsiveHelper.hp(context, 2),
                horizontalPadding,
                ResponsiveHelper.hp(context, 4),
              ),
              child: Center(
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: ResponsiveHelper.maxContentWidth(context),
                  ),
                  child: Container(
                    padding: EdgeInsets.all(
                      ResponsiveHelper.wp(context, 5).clamp(18.0, 24.0),
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.charcoal950.withValues(alpha: 0.88),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color: AppColors.gold500.withValues(alpha: 0.35),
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
                          child: Text(
                            'DOKUMEN RESMI CUKON',
                            style: GoogleFonts.manrope(
                              color: AppColors.gold300,
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1.2,
                            ),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1)),
                        Text(
                          'Terakhir diperbarui: Oktober 2026',
                          style: GoogleFonts.manrope(
                            color: AppColors.gray400,
                            fontSize: 11,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.8)),
                        Divider(
                          color: AppColors.white.withValues(alpha: 0.12),
                          height: 1,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2)),
                        for (
                          var index = 0;
                          index < _sections.length;
                          index++
                        ) ...[
                          _TermsAccordionSection(
                            number: index + 1,
                            title: _sections[index].title,
                            body: _sections[index].body,
                          ),
                          if (index < _sections.length - 1) ...[
                            const SizedBox(height: 20),
                            Divider(
                              color: AppColors.white.withValues(alpha: 0.08),
                              height: 1,
                            ),
                            const SizedBox(height: 20),
                          ],
                        ],
                        const SizedBox(height: 24),
                        Divider(
                          color: AppColors.gold500.withValues(alpha: 0.35),
                          height: 1,
                        ),
                        const SizedBox(height: 18),
                        Center(
                          child: Column(
                            children: [
                              Icon(
                                Icons.content_cut,
                                color: AppColors.gold500,
                                size: ResponsiveHelper.sp(context, 18),
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'CUKUR • RAPI • STYLISH',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.manrope(
                                  color: AppColors.gray300,
                                  fontSize: ResponsiveHelper.sp(context, 10),
                                  fontWeight: FontWeight.w600,
                                  letterSpacing: 1.2,
                                ),
                              ),
                              const SizedBox(height: 8),
                              Text(
                                '© ${DateTime.now().year} Cukon. All Rights Reserved.',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.manrope(
                                  color: AppColors.white.withValues(
                                    alpha: 0.75,
                                  ),
                                  fontSize: ResponsiveHelper.sp(context, 10),
                                  fontWeight: FontWeight.w400,
                                  letterSpacing: 0.5,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _TermsAccordionSection extends StatefulWidget {
  const _TermsAccordionSection({
    required this.number,
    required this.title,
    required this.body,
  });

  final int number;
  final String title;
  final String body;

  @override
  State<_TermsAccordionSection> createState() => _TermsAccordionSectionState();
}

class _TermsAccordionSectionState extends State<_TermsAccordionSection> {
  bool _isExpanded = false;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Material(
          color: Colors.transparent,
          child: InkWell(
            borderRadius: BorderRadius.circular(8),
            onTap: () => setState(() => _isExpanded = !_isExpanded),
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 6),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Text(
                    widget.number.toString().padLeft(2, '0'),
                    style: GoogleFonts.manrope(
                      color: AppColors.gold500,
                      fontSize: ResponsiveHelper.sp(context, 13),
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      widget.title,
                      style: GoogleFonts.manrope(
                        color: AppColors.white,
                        fontSize: ResponsiveHelper.sp(context, 14),
                        fontWeight: FontWeight.w700,
                        height: 1.4,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  AnimatedRotation(
                    turns: _isExpanded ? 0.5 : 0,
                    duration: const Duration(milliseconds: 200),
                    child: const Icon(
                      Icons.keyboard_arrow_down_rounded,
                      color: AppColors.gold500,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        AnimatedCrossFade(
          firstChild: const SizedBox(width: double.infinity),
          secondChild: Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              widget.body,
              style: GoogleFonts.manrope(
                color: AppColors.gray300,
                fontSize: ResponsiveHelper.sp(context, 12.5),
                height: 1.55,
              ),
            ),
          ),
          crossFadeState: _isExpanded
              ? CrossFadeState.showSecond
              : CrossFadeState.showFirst,
          duration: const Duration(milliseconds: 220),
          sizeCurve: Curves.easeInOut,
        ),
      ],
    );
  }
}
