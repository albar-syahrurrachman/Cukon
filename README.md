<p align="center">
  <img src="cukon-app-backend/public/assets/logo_cukon.png" width="130" alt="Cukon Logo">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Platform-Flutter%20%7C%20Laravel%2011-blue?style=flat-square" alt="Platform">
  <img src="https://img.shields.io/badge/Realtime-Laravel%20Reverb%20%26%20Redis-red?style=flat-square" alt="Realtime Engine">
  <img src="https://img.shields.io/badge/Architecture-On--Demand%20Dispatch%20Engine-amber?style=flat-square" alt="Architecture">
  <img src="https://img.shields.io/badge/Security-Sanctum%20%26%20SSO%20Integrated-green?style=flat-square" alt="Security">
</p>

# Cukon (Cukur Online)

**Cukon** adalah platform enterprise penyedia layanan pangkas rambut panggilan (*on-demand mobile barber service*) dan sistem manajemen operasional barbershop terpadu. Sistem ini dirancang untuk model bisnis tunggal (*single-business entity*) yang menghubungkan pelanggan langsung dengan tenaga barber profesional terlatih (*invite-only mitra*), dikontrol secara menyeluruh melalui Web Dashboard Manajemen Kantor secara real-time.

---

## Model Bisnis & Peran Stakeholder

1. **Admin Kantor (Web Operations)**:
   - Memantau pergerakan order dan barber secara langsung melalui peta interaktif (*Live Maps*).
   - Mengelola katalog layanan cukur, produk grooming, dan penetapan tarif transport per KM.
   - Mengontrol batas limit kas tunai yang dipegang barber dan memverifikasi setoran kas kantor.
   - Menganalisis laporan keuangan, pendapatan platform fee (komisi 20%), dan ekspor laporan transaksi resmi (PDF/Excel).
2. **Mitra Barber (Mobile Barber)**:
   - Menerima penugasan pesanan cukur yang masuk dalam radius jangkauan kerja.
   - Mengakses panduan navigasi lokasi pelanggan, status pengerjaan, dan pencatatan pembayaran tunai.
   - Memantau saldo kas kantor yang dipegang dan riwayat setoran kas ke admin kantor.
3. **Pelanggan (Mobile Customer)**:
   - Melakukan reservasi layanan cukur dan perawatan rambut langsung ke alamat/rumah pemesan.
   - Memantau status pencarian barber dan estimasi kedatangan barber secara real-time.
   - Mengelola profil dan riwayat pemesanan dengan autentikasi Single Sign-On (SSO).

---

## Kapabilitas Sistem & Fitur Utama

- **Smart Dispatch Engine & State Machine**:
  Alur status pesanan dikelola secara terstruktur melalui mesin status:
  `created` → `searching` → `accepted` → `on_the_way` → `in_progress` → `completed`.
- **Redis Distributed Locking (Anti Race-Condition)**:
  Mencegah perebutan order secara simultan oleh beberapa barber melalui mekanisme penguncian terdistribusi pada memori Redis.
- **Real-Time Geolocation & WebSocket Tracking**:
  Didukung oleh **Laravel Reverb** untuk siaran lokasi GPS barber dan status order tanpa jeda, dipadukan dengan **Leaflet Maps** pada dashboard manajemen.
- **Financial Control & Cash-in-Hand Safeguard**:
  Sistem pembukuan kas otomatis untuk mencatat komisi perusahaan (20% Platform Fee). Dilengkapi proteksi limit kas operasional (contoh: Rp 1.000.000) yang secara otomatis menonaktifkan status online barber apabila kas tunai belum disetorkan ke kantor.
- **Executive Reporting & Official Export**:
  Penyusunan rekapitulasi data keuangan harian, mingguan, dan bulanan dengan format cetak PDF resmi untuk kebutuhan audit internal kantor.
- **Integrasi SSO Gateway**:
  Terhubung langsung dengan Hub Auth API untuk sentralisasi akun pelanggan dan otentikasi aman multi-perangkat.

---

## Arsitektur Sistem

```text
Cukon/
├── cukon-app-backend/     # Backend API, WebSocket Server (Reverb), & Dashboard Admin (Laravel 11, Blade, Tailwind)
├── cukon-app-mobile/      # Aplikasi mobile Flutter (Interface Pelanggan & Mitra Barber Lapangan)
├── structure/             # Blueprint arsitektur teknis, diagram alur sistem, dan spesifikasi API
└── README.md
```

- **Backend Service:** Laravel 11 dengan arsitektur RESTful API, Laravel Sanctum, dan event broadcasting via Laravel Reverb.
- **Mobile Client:** Flutter SDK yang dioptimalkan untuk responsivitas tinggi pada perangkat Android/iOS, integrasi geolokasi latar belakang, dan koneksi WebSocket.
- **Database & Cache:** MySQL untuk persistensi transaksi utama dan Redis untuk caching berkecepatan tinggi serta antrean distributed locks.

---

## Panduan Instalasi & Pengembangan Lokal

### Prasyarat Sistem

- PHP >= 8.2 dan Composer.
- Node.js >= 18.x dan npm.
- Flutter SDK >= 3.x dan Android Studio / SDK Build Tools.
- MySQL Server dan Redis Server.

### 1. Menjalankan Backend & Web Admin

```bash
cd cukon-app-backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Untuk mengaktifkan listener WebSocket real-time dan antrean background worker di server pengujian:

```bash
php artisan reverb:start
php artisan queue:work
```

### 2. Menjalankan Aplikasi Mobile

```bash
cd cukon-app-mobile
flutter pub get
flutter run
```

---

## Standardisasi Build Aplikasi Mobile

Untuk membangun paket instalasi produksi bagi armada barber atau pengguna Android:

```bash
cd cukon-app-mobile
flutter build apk --split-per-abi --release
```

Hasil kompilasi APK arsitektur arm64 siap didistribusikan melalui server rilis internal perusahaan di:
`cukon-app-mobile/build/app/outputs/flutter-apk/app-arm64-v8a-release.apk`

---

## Kebijakan Keamanan & Data Perusahaan

1. **Kerahasiaan Kredensial**: File `.env`, server keys, database passwords, dan token API dilarang keras untuk dimasukkan ke repositori Git. Seluruh konfigurasi sensitif harus diinjeksikan melalui pipeline CI/CD atau environment server yang aman.
2. **Otorisasi Ketat (RBAC)**: Pemisahan hak akses antara Administrator Operasional, Mitra Barber, dan Pelanggan dijaga secara ketat melalui middleware otentikasi.
3. **Audit Transaksi**: Seluruh perubahan status pesanan, mutasi kas tunai, dan penyesuaian tarif tercatat dalam log aktivitas sistem untuk akuntabilitas operasional.

---

## Dukungan Operasional & Tim Pengembang

Untuk kebutuhan integrasi sistem, pelaporan kendala teknis, atau deployment infrastruktur kantor:

- **Tim Operasional IT**: [admincukon@gmail.com](mailto:admincukon@gmail.com)
- **Koordinator Teknis / Dev Lead**: [albars2020@gmail.com](mailto:albars2020@gmail.com) | [+62 819-9060-8817](https://wa.me/6281990608817)

---

## Hak Cipta & Kepemilikan

© 2026 PT Cukon Barber Indonesia. All rights reserved.  
Seluruh kode sumber, desain antarmuka, dan dokumentasi ini merupakan aset milik perusahaan dan dilindungi oleh undang-undang hak cipta.
