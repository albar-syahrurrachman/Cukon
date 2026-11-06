<p align="center">
  <img src="cukon-app-backend/public/assets/logo_cukon.png" width="120" alt="Cukon Logo">
</p>

# Cukon

Cukon adalah platform layanan pangkas rambut on-demand dan sistem manajemen operasional barbershop berbasis mobile dan web. Sistem ini dirancang untuk menghubungkan pelanggan yang memerlukan layanan potong rambut langsung ke lokasi mereka (home service) dengan tenaga barber profesional terdekat, didukung oleh dashboard pemantauan manajemen eksekutif secara real-time. Produk ini mencakup aplikasi mobile Flutter untuk pelanggan dan barber, serta web panel admin Laravel untuk operasional kantor.

## Ikhtisar fitur

- Pemesanan layanan cukur dan perawatan rambut on-demand langsung ke lokasi pemesan.
- Pelacakan posisi barber terdekat secara real-time di peta interaktif (Leaflet / Google Maps).
- Manajemen katalog layanan, produk perawatan & styling rambut, serta transparansi tarif transport per KM.
- Pengaturan operasional barber, batas maksimal kas tunai dipegang, dan pencatatan setoran kas kantor.
- Dashboard eksekutif berbasis web: grafik KPI harian, pemantauan status pesanan, serta rekapitulasi laporan transaksi dengan ekspor PDF resmi.
- Integrasi autentikasi terpusat (Single Sign-On) melalui Hub Auth API.

## Arsitektur

```text
Cukon/
├── cukon-app-backend/    # Backend RESTful API & Admin Panel (Laravel, Blade, MySQL, Leaflet Maps)
├── cukon-app-mobile/     # Aplikasi mobile Flutter (Android) untuk pelanggan dan mitra barber
├── structure/            # Dokumentasi arsitektur, flow sistem, dan spesifikasi API
└── README.md
```

- **Mobile:** Flutter menyediakan antarmuka bagi pelanggan untuk reservasi dan bagi barber untuk menerima order serta panduan rute navigasi.
- **Web & Backend:** Laravel menyediakan REST API untuk aplikasi mobile, panel admin Blade untuk tim operasional, serta pembaruan data pesanan secara realtime.
- **Database & Integrasi:** MySQL untuk basis data transaksi relasional, Hub Auth API untuk autentikasi SSO, dan Leaflet Maps untuk visualisasi geolokasi.

## Pengembangan lokal

### Prasyarat

- Flutter SDK dan perangkat atau emulator Android.
- PHP >= 8.2 dan Composer.
- Node.js dan npm untuk kompilasi aset web.
- MySQL Database Server.

### Backend dan Web Admin

```bash
cd cukon-app-backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Web admin dan API tersedia secara lokal di alamat yang ditampilkan oleh Laravel (default `http://127.0.0.1:8000`).

### Aplikasi mobile

```bash
cd cukon-app-mobile
flutter pub get
flutter run
```

Pastikan konfigurasi endpoint API mengarah ke alamat backend lokal atau staging yang aktif. Jangan menambahkan kredensial, API key, password, atau token rahasia ke repositori; gunakan konfigurasi lokal yang dikecualikan dari version control untuk nilai yang memang diperlukan.

## Build APK Android

1. Jalankan perintah build split ABI dari direktori mobile:

   ```bash
   cd cukon-app-mobile
   flutter build apk --split-per-abi
   ```

2. Ambil file APK hasil kompilasi arm64 di:

   ```text
   cukon-app-mobile/build/app/outputs/flutter-apk/app-arm64-v8a-release.apk
   ```

3. Distribusikan file APK ke perangkat pengguna atau upload ke storage rilis resmi.

## Privasi dan keamanan

Data operasional dan autentikasi diamankan menggunakan Laravel Sanctum dan enkripsi password berstandar industri. Kebijakan akses berbasis hak akses (RBAC) diterapkan agar data admin, barber, dan pelanggan tetap terlindungi. Jangan memasukkan API key, token, kredensial database, maupun informasi rahasia lainnya ke dalam README maupun source code publik.

## Kontak resmi

- Email: [albars2020@gmail.com](mailto:albars2020@gmail.com)
- WhatsApp: [+62 819-9060-8817](https://wa.me/6281990608817)
- Instagram: [@with.abey](https://www.instagram.com/with.abey/)

## Hak cipta

© 2026 Cukon by Albar Syahrurrachman. All rights reserved.
