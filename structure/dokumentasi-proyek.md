# Dokumentasi Utama Sistem CUKON (Cukur Online)

Dokumen ini memberikan analisis komprehensif mengenai arsitektur, fungsi, dan interaksi antara dua komponen utama dalam ekosistem CUKON: `cukon-mobile` dan `cukon-web`.

---

## 1. Ikhtisar Ekosistem Proyek

**CUKON** adalah *platform* layanan potong rambut panggilan (*on-demand mobile barber service*). Proyek ini beroperasi murni secara digital tanpa adanya gerai fisik yang dapat dikunjungi pelanggan. Model bisnisnya sangat mirip dengan aplikasi *ride-hailing* (seperti Gojek/Grab), namun diterapkan untuk jasa *grooming*.

- **Model Bisnis (Single-Business)**: Ini bukan *marketplace* untuk berbagai *barbershop*. CUKON adalah entitas tunggal.
- **Tiga Peran (Roles)**:
  1. **Admin**: Mengelola operasional platform melalui *Web Dashboard*.
  2. **Barber (Mitra)**: Pegawai/mitra *invite-only* yang menerima order dan mendatangi lokasi pelanggan.
  3. **Customer**: Pelanggan publik yang mendaftar mandiri via OTP untuk memesan layanan.
- **Arus Keuangan (Platform Fee)**: Customer membayar tunai/transfer 100% biaya layanan langsung ke Barber. Sistem CUKON kemudian mencatat bahwa Barber tersebut **berutang 20% komisi (Platform Fee)** kepada perusahaan.

---

## 2. Analisis `cukon-web` (Backend & Web Admin)

Direktori: `C:\laragon\www\cukon_app\cukon-web`

Ini adalah "otak" atau *Central Nervous System* dari seluruh proyek CUKON. Dibangun menggunakan **Laravel 11**, MySQL, Redis, dan Laravel Reverb.

### Fungsi Utama
1. **REST API Server**: Menyediakan seluruh rute API (`routes/api.php`) dan autentikasi via Laravel Sanctum untuk dikonsumsi oleh aplikasi seluler.
2. **WebSocket & Real-time Server**: Menggunakan **Laravel Reverb** untuk mem-*broadcast* pembaruan lokasi GPS Barber, notifikasi order baru, dan perubahan status order dalam hitungan milidetik.
3. **Admin Dashboard (Web Panel)**: Menyediakan antarmuka manajemen menggunakan Blade + Alpine.js (`routes/web.php`) bagi Admin untuk memantau pesanan di peta secara *live*, mencairkan komisi/piutang, mengatur *loyalty point*, dan mengelola *dispute* (sengketa order).
4. **Mesin Dispatch (*State Machine*)**: Logika paling sakral. Mengendalikan perpindahan status pesanan: `created` → `searching` → `accepted` → `on_the_way` → `in_progress` → `completed`. Sistem ini menggunakan *Distributed Lock* dari Redis untuk memastikan dua Barber tidak bisa menerima pesanan yang sama secara bersamaan (*anti race-condition*).

### Arsitektur (Controller-Tipis / Service-Gemuk)
- **Controller** hanya bertugas menerima permintaan dan memvalidasi struktur (*Request*).
- **Service** memegang seluruh rumus perhitungan, seperti `PricingService.php` (menghitung harga berdasar jarak) dan `DispatchService.php` (logika mesin order).
- **Resource** memformat data JSON agar mudah dibaca oleh Flutter.

---

## 3. Analisis `cukon-mobile` (Aplikasi Seluler Customer & Barber)

Direktori: `C:\laragon\www\cukon_app\cukon-mobile`

Aplikasi ini adalah *front-end* yang berinteraksi langsung dengan pengguna. Dibangun menggunakan **Flutter 3 (Dart 3)**.

### Konsep Single Codebase (Satu Basis Kode)
Sistem ini sangat efisien. Tidak ada dua aplikasi terpisah untuk Customer dan Barber. Keduanya menggunakan satu aplikasi yang sama. 
- Saat *login*, sistem akan memeriksa *Role* dari token. 
- Jika ia Customer, ia akan diarahkan ke modul `features/customer/`.
- Jika ia Barber, ia diarahkan ke modul `features/barber/`.

### Struktur Folder Utama (`lib/`)
Sistem menggunakan *Clean Architecture* dan *Feature-First Architecture*:
- `core/`: Utilitas sistem, konfigurasi tema, HTTP client (Dio), dan injeksi dependensi.
- `shared/`: Komponen UI yang dipakai bersama (*widget*, tombol, *input text*) yang patuh pada desain *Anti-AI Slop*.
- `services/`: Layanan lokal seperti manajemen lokasi GPS (*Geolocator*) dan navigasi peta.
- `features/`:
  - `auth/`: Logika login, registrasi, OTP.
  - `customer/`: Halaman beranda, pemesanan (*booking*), pelacakan peta *live*, katalog produk, dan penukaran *loyalty point*.
  - `barber/`: *Toggle* Online/Offline (terkoneksi WebSocket), layar *pop-up* denyut order masuk, navigasi GPS ke rumah pelanggan, dan halaman rincian tagihan komisi (*wallet*).
  - `membership/`: Manajemen status VIP / langganan.

### State Management & UI/UX
- **Riverpod** digunakan untuk *state management* yang reaktif. Saat data di *backend* berubah (via WebSocket), layar Flutter akan ter-*build* ulang tanpa *lag*.
- **Desain Fintech-Minimal**: UI sangat disiplin. Menghindari *drop-shadow* berlebihan, memprioritaskan kanvas netral dengan garis pembatas (border) 1px, menggunakan aksen emas (*Gold*), dan struktur hierarki tipografi modern, memberikan kesan profesional layaknya aplikasi keuangan.

---

## 4. Cara Keduanya Berkomunikasi (Sinergi Sistem)

1. **Sinkronisasi Kehadiran (Presence)**: Saat Barber menekan tombol "Online" di `cukon-mobile`, aplikasi memanggil API di `cukon-web`. Laravel kemudian mendaftarkan sesi Barber tersebut ke dalam **Redis Presence**.
2. **Siklus Pemesanan (Dispatch Cycle)**: 
   - Customer membuat order di `cukon-mobile`.
   - `cukon-web` memprosesnya, menghitung harga tarif jarak jauh, lalu menyiarkan *event* (lewat Reverb) ke semua Barber yang "Online" di radius tertentu.
   - Layar HP Barber menampilkan notifikasi masuk.
   - Barber yang paling cepat menekan "Terima" akan memicu API *Accept*. `cukon-web` akan mengunci pesanan (*Redis Lock*) dan membalas dengan status sukses ke Barber pemenang, sementara Barber lain yang telat sekian milidetik akan mendapat peringatan "Pesanan sudah diambil".
3. **Penyelesaian Transaksi**: Barber menandai order selesai di `cukon-mobile`. `cukon-web` memotong saldo "utang komisi" Barber, lalu memberikan *loyalty point* ke akun Customer.

Sinergi yang cepat, aman, dan tanpa celah (didukung oleh sinkronisasi otomatis menggunakan WebSocket dan penguncian Redis) membuat sistem operasi Barber On-Demand ini berkelas *enterprise*.
