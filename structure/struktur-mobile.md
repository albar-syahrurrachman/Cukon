# Struktur dan Alur Kerja Proyek Cukon Mobile

## 1. Pemetaan Lengkap Struktur Folder dan File

Berikut adalah daftar lengkap (exhaustive) file dan folder untuk `cukon-mobile` (berfokus pada direktori `lib/` di mana kode aplikasi Flutter berada).

### A. Direktori Inti (lib)
```text
cukon-mobile/
├── assets/
│   └── images/
│       ├── cukon.png
│       └── logo_cukon.png
├── lib/
│   ├── core/
│   │   ├── constants/
│   │   │   ├── api_endpoints.dart
│   │   │   └── app_colors.dart
│   │   ├── errors/
│   │   │   └── password_change_required_exception.dart
│   │   ├── network/
│   │   │   └── dio_client.dart
│   │   ├── theme/
│   │   │   └── app_theme.dart
│   │   └── utils/
│   ├── features/
│   │   ├── auth/
│   │   │   ├── data/
│   │   │   │   └── auth_repository_impl.dart
│   │   │   ├── domain/
│   │   │   │   ├── auth_repository.dart
│   │   │   │   └── auth_state.dart
│   │   │   └── presentation/
│   │   │       ├── auth_provider.dart
│   │   │       └── screens/
│   │   │           ├── enforce_password_change_screen.dart
│   │   │           ├── forgot_password_screen.dart
│   │   │           ├── login_screen.dart
│   │   │           ├── otp_screen.dart
│   │   │           ├── register_screen.dart
│   │   │           ├── reset_password_screen.dart
│   │   │           └── splash_screen.dart
│   │   ├── barber/
│   │   │   ├── data/
│   │   │   │   ├── barber_repository.dart
│   │   │   │   └── wallet_repository.dart
│   │   │   ├── domain/
│   │   │   │   ├── barber_profile.dart
│   │   │   │   ├── barber_review.dart
│   │   │   │   └── barber_state.dart
│   │   │   └── presentation/
│   │   │       ├── barber_dispatch_provider.dart
│   │   │       ├── wallet_provider.dart
│   │   │       └── screens/
│   │   │           ├── barber_active_order_screen.dart
│   │   │           ├── barber_dispatch_screen.dart
│   │   │           ├── barber_main_shell.dart
│   │   │           ├── barber_order_history_screen.dart
│   │   │           ├── barber_profile_screen.dart
│   │   │           └── barber_wallet_screen.dart
│   │   ├── customer/
│   │   │   ├── data/
│   │   │   │   ├── catalog_repository.dart
│   │   │   │   └── order_repository.dart
│   │   │   ├── domain/
│   │   │   │   ├── catalog_state.dart
│   │   │   │   ├── order_model.dart
│   │   │   │   └── order_state.dart
│   │   │   └── presentation/
│   │   │       ├── booking_cart_provider.dart
│   │   │       ├── catalog_provider.dart
│   │   │       ├── loyalty_provider.dart
│   │   │       ├── order_provider.dart
│   │   │       └── screens/
│   │   │           ├── barber_detail_screen.dart
│   │   │           ├── booking_location_screen.dart
│   │   │           ├── booking_summary_screen.dart
│   │   │           ├── customer_home_screen.dart
│   │   │           ├── customer_loyalty_screen.dart
│   │   │           ├── customer_main_shell.dart
│   │   │           ├── customer_order_history_screen.dart
│   │   │           ├── customer_profile_screen.dart
│   │   │           ├── order_tracking_screen.dart
│   │   │           └── service_selection_screen.dart
│   │   └── membership/
│   │       ├── data/
│   │       │   ├── membership_repository.dart
│   │       │   └── models/
│   │       │       └── membership_model.dart
│   │       └── presentation/
│   │           ├── providers/
│   │           │   └── membership_provider.dart
│   │           └── screens/
│   │               └── cukon_club_screen.dart
│   ├── services/
│   │   ├── websocket_provider.dart
│   │   └── websocket_service.dart
│   ├── shared/
│   │   ├── models/
│   │   └── widgets/
│   │       ├── barber_rating_badge.dart
│   │       ├── cukon_button.dart
│   │       ├── cukon_text_field.dart
│   │       ├── review_bottom_sheet.dart
│   │       └── service_card.dart
│   ├── app.dart
│   └── main.dart
├── env_dev.json          (File environment khusus build dev)
└── pubspec.yaml          (Konfigurasi package dependency aplikasi)
```

## 2. Penjelasan Layer Arsitektur (Feature-First & Clean Architecture)

Proyek ini dibangun secara modular menggunakan pendekatan *Feature-First*. Di dalam setiap folder fitur (`auth`, `barber`, `customer`, `membership`), kode dibagi menjadi tiga lapisan (*Clean Architecture*):

- **Data Layer (`data/`)**: Lapisan ini menangani panggilan jaringan (*network calls*) ke API Laravel menggunakan `Dio`. Termasuk di dalamnya adalah kelas *Repository*.
- **Domain Layer (`domain/`)**: Mendefinisikan struktur model (*Entity* / *Model*) murni Dart dan status objek (*State*) yang tidak bergantung pada antarmuka pengguna.
- **Presentation Layer (`presentation/`)**:
  - `screens/`: Semua halaman UI (*Widgets*).
  - `providers/`: Penghubung antara UI dan Data. Menggunakan **Riverpod** (`StateNotifierProvider`, `FutureProvider`) untuk mengelola status tampilan agar UI menjadi reaktif (*State Management*).

**Direktori Penting Lainnya:**
- **`core/`**: Menyimpan komponen fundamental aplikasi. Misalnya, `dio_client.dart` memusatkan konfigurasi *request API* (menyisipkan token Sanctum secara otomatis). `app_theme.dart` mengunci desain warna dan batas radius 12-16px.
- **`shared/`**: Komponen visual (*widget*) yang dapat dipakai berulang-ulang di layar manapun tanpa perlu ditulis dari awal (contoh: desain *button* khusus, kartu ulasan, dll).
- **`services/`**: Kelas khusus yang memantau aliran *WebSocket* dari Laravel Reverb (menjaga ping untuk status *online*).

## 3. Alur Kerja (Workflow) dan Flowchart

### A. Alur Pemisahan Peran (Role-Based Routing)

Aplikasi Cukon memiliki satu basis kode. Saat seseorang membuka aplikasi, alur ini akan menentukan di mana ia diarahkan:

```text
[Aplikasi Terbuka] (Splash Screen)
       |
       v
[Cek Token di Secure Storage]
       |
  +----+----+
  |         |
Ada       Tidak Ada ---> [Login Screen]
  |
  v
[Ambil Data Profil via API]
  |
  v
Apakah tipe user?
  |
  +---> (Customer) ---> [customer_main_shell.dart]
  |                       - Tampil Beranda
  |                       - Tampil Keranjang Belanja
  |
  +---> (Barber) -----> [barber_main_shell.dart]
                          - Tampil Layar Dispatch (Radar)
                          - Hubungkan ke WebSocket otomatis
```

### B. Alur Reaktivitas Riverpod (Pemesanan di Sisi Customer)

Bagaimana *UI* secara otomatis memperbarui diri dari kosong hingga ada layanan yang dipilih, tanpa `setState`.

```text
[Layar Customer Home] ---> (Tekan "+" di ServiceCard)
       |
       v
[Memanggil fungsi di booking_cart_provider.dart]
       |
       v
[Riverpod Memperbarui List Barang Bawaan (State)]
       |
       v
[Layar Customer Home otomatis me-render ulang UI]
(Keranjang belanja yang disembunyikan muncul 
 dari bawah layar dengan animasi)
```

### C. Alur Socket Real-time (Sisi Barber)

Sistem memastikan Barber mendapat Order secara serentak dari backend (Laravel Reverb).

```text
[websocket_service.dart mendengarkan channel 'barber-updates']
       |
       v
(Event: OrderCreated Masuk)
       |
       v
[barber_dispatch_provider.dart merespons event]
       |
       v
[Mengubah UI barber_dispatch_screen.dart]
(Memunculkan pop-up order merah/emas berdenyut 
 beserta tombol 'Terima')
       |
       v
(Barber menekan Terima) ---> [Memanggil API /barber/orders/accept]
```
