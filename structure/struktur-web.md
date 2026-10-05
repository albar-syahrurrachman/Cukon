# Struktur dan Alur Kerja Proyek Cukon Web

## 1. Pemetaan Lengkap Struktur Folder dan File

Berikut adalah daftar lengkap (exhaustive) file untuk direktori utama proyek, dipetakan secara akurat tanpa pengurangan.

### A. Direktori Aplikasi Utama (app)
```text
cukon-web/app/
├── Contracts/
│   └── WhatsAppProviderInterface.php
├── Events/
│   ├── BarberLocationUpdated.php
│   ├── OrderCreated.php
│   └── OrderStatusUpdated.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── Admin/
│   │   │   │   ├── BarberController.php
│   │   │   │   ├── BarbersController.php
│   │   │   │   ├── CustomersController.php
│   │   │   │   ├── DisputeController.php
│   │   │   │   ├── FeeSettlementController.php
│   │   │   │   ├── LoyaltyController.php
│   │   │   │   ├── MembershipsController.php
│   │   │   │   ├── OrdersController.php
│   │   │   │   ├── ProductsController.php
│   │   │   │   ├── ReportController.php
│   │   │   │   ├── ServicesController.php
│   │   │   │   └── SettingsController.php
│   │   │   ├── Auth/
│   │   │   │   └── AuthController.php
│   │   │   ├── Barber/
│   │   │   │   ├── AvailabilityController.php
│   │   │   │   ├── BarberProfileController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   └── WalletController.php
│   │   │   ├── Customer/
│   │   │   │   ├── CatalogController.php
│   │   │   │   ├── LoyaltyController.php
│   │   │   │   ├── MembershipController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   ├── ProfileController.php
│   │   │   │   └── ReviewController.php
│   │   │   ├── BarberReviewPublicController.php
│   │   │   └── OrderController.php
│   │   └── Controller.php
│   ├── Middleware/
│   │   ├── CheckAdminToken.php
│   │   └── RoleMiddleware.php
│   ├── Requests/
│   │   ├── CancelOrderRequest.php
│   │   ├── CreateOrderRequest.php
│   │   ├── EnforceChangePasswordRequest.php
│   │   ├── EstimateOrderRequest.php
│   │   ├── ForgotPasswordRequest.php
│   │   ├── InviteBarberRequest.php
│   │   ├── ListCustomerOrdersRequest.php
│   │   ├── LoginRequest.php
│   │   ├── RedeemLoyaltyRequest.php
│   │   ├── RegisterCustomerRequest.php
│   │   ├── RegisterEmailRequest.php
│   │   ├── ReportNoShowRequest.php
│   │   ├── ResetPasswordRequest.php
│   │   ├── ResolveDisputeRequest.php
│   │   ├── StoreFeeSettlementRequest.php
│   │   ├── SubmitReviewRequest.php
│   │   ├── TransactionReportRequest.php
│   │   ├── UpdateBarberLocationRequest.php
│   │   ├── UpdateSettingsRequest.php
│   │   └── VerifyOtpRequest.php
│   └── Resources/
│       ├── BarberResource.php
│       ├── BarberReviewResource.php
│       ├── MembershipResource.php
│       ├── OrderItemResource.php
│       ├── OrderProductResource.php
│       ├── OrderResource.php
│       ├── ProductResource.php
│       ├── ServiceResource.php
│       ├── UserMembershipResource.php
│       └── UserResource.php
├── Jobs/
│   ├── CalculatePlatformFeeJob.php
│   ├── ExpireSearchingOrder.php
│   ├── ReconcilePresenceJob.php
│   ├── SendPushNotificationJob.php
│   └── SendWhatsappReminderJob.php
├── Mail/
│   ├── BarberCredentialsMail.php
│   └── ResetPasswordMail.php
├── Models/
│   ├── Address.php
│   ├── BarberProfile.php
│   ├── BarberReview.php
│   ├── CancellationDebt.php
│   ├── CustomerProfile.php
│   ├── Dispute.php
│   ├── FeeSettlement.php
│   ├── LoyaltyTransaction.php
│   ├── Membership.php
│   ├── Order.php
│   ├── OrderItem.php
│   ├── OrderProduct.php
│   ├── OrderStatusLog.php
│   ├── PlatformFee.php
│   ├── Product.php
│   ├── Service.php
│   ├── Setting.php
│   ├── User.php
│   └── UserMembership.php
├── Notifications/
│   └── ResetPassword.php
├── Policies/
│   ├── BarberProfilePolicy.php
│   ├── CustomerProfilePolicy.php
│   └── OrderPolicy.php
├── Providers/
│   └── AppServiceProvider.php
└── Services/
    ├── AuthService.php
    ├── BarberService.php
    ├── DispatchService.php
    ├── DistanceService.php
    ├── DummyWhatsAppProvider.php
    ├── FeeSettlementService.php
    ├── LoyaltyService.php
    ├── OrderService.php
    ├── OtpService.php
    ├── PricingService.php
    ├── ReportService.php
    ├── ReviewService.php
    └── SettingsService.php
```

### B. Direktori Tampilan (Resources & Views)
```text
cukon-web/resources/
├── css/
│   └── app.css
├── js/
│   └── app.js
└── views/
    ├── admin/
    │   ├── barbers.blade.php
    │   ├── customers.blade.php
    │   ├── dashboard.blade.php
    │   ├── disputes.blade.php
    │   ├── fees.blade.php
    │   ├── layout.blade.php
    │   ├── login.blade.php
    │   ├── loyalty.blade.php
    │   ├── memberships.blade.php
    │   ├── orders.blade.php
    │   ├── products.blade.php
    │   ├── reports.blade.php
    │   ├── services.blade.php
    │   └── settings.blade.php
    ├── mail/
    │   ├── barber-credentials.blade.php
    │   └── reset-password.blade.php
    ├── reports/
    │   └── transactions_pdf.blade.php
    └── welcome.blade.php
```

### C. Direktori Routing
```text
cukon-web/routes/
├── api.php
├── channels.php
├── console.php
└── web.php
```

### D. Direktori Database
```text
cukon-web/database/
├── factories/
│   └── UserFactory.php
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   ├── 2019_12_14_000001_create_personal_access_tokens_table.php
│   ├── 2026_07_22_153546_modify_users_for_cukon.php
│   ├── 2026_07_22_153550_create_customer_profiles_table.php
│   ├── 2026_07_23_002050_create_barber_profiles_table.php
│   ├── 2026_07_23_002051_add_must_change_password_to_users.php
│   ├── 2026_07_23_013929_create_services_table.php
│   ├── 2026_07_23_013930_create_products_table.php
│   ├── 2026_07_23_015428_create_orders_table.php
│   ├── 2026_07_23_015429_create_order_items_table.php
│   ├── 2026_07_23_015430_create_order_products_table.php
│   ├── 2026_07_23_015432_create_order_status_logs_table.php
│   ├── 2026_07_23_041521_create_platform_fees_table.php
│   ├── 2026_07_23_043337_create_cancellation_debts_table.php
│   ├── 2026_07_24_000001_create_loyalty_transactions_table.php
│   ├── 2026_07_24_000002_create_settings_table.php
│   ├── 2026_07_24_100001_create_addresses_table.php
│   ├── 2026_07_24_100002_create_fee_settlements_table.php
│   ├── 2026_07_24_100003_create_disputes_table.php
│   ├── 2026_07_26_100001_create_barber_reviews_table.php
│   ├── 2026_07_26_100002_add_rating_columns_to_barber_profiles_table.php
│   ├── 2026_07_26_200001_create_memberships_table.php
│   └── 2026_07_26_200002_create_user_memberships_table.php
└── seeders/
    ├── CatalogSeeder.php
    ├── DatabaseSeeder.php
    └── MembershipSeeder.php
```

## 2. Penjelasan Layer Arsitektur (Controller-Tipis / Service-Gemuk)

- **Routes**: Pintu masuk utama. Semua interaksi dari aplikasi seluler masuk lewat api.php, sedangkan akses admin masuk lewat web.php.
- **Controllers**: Hanya bertugas menerima data masuk, memanggil fungsi dari Services, dan mengembalikan respons yang sesuai. Tidak ada perhitungan kompleks di sini.
- **Requests**: Bertugas mencegat data yang masuk dan memastikan formatnya benar sebelum diteruskan ke Controller.
- **Services**: Jantung operasional bisnis Cukon. Mengandung logika yang tebal. 
  - DispatchService: Mengontrol perpindahan status pesanan dan broadcast mencari barber.
  - PricingService: Menghitung tarif otomatis berdasarkan koordinat lokasi GPS.
  - FeeSettlementService: Mengelola perhitungan utang komisi platform barber dan sistem potong saldo otomatis.
- **Models**: Penghubung langsung ke database, mendefinisikan relasi (seperti Customer memiliki banyak Order).
- **Resources**: Membungkus keluaran data dari database ke dalam format tanggapan standar {success, data, message}.

## 3. Alur Kerja (Workflow) dan Flowchart

### A. Alur Pencarian Barber (Order Dispatch)

```text
[Aplikasi Customer] 
       |
       v
(POST /api/v1/orders) 
       |
       v
[Routes: api.php] ---> [OrderController]
                            |
                            v
                    [DispatchService]
                            |
      +---------------------+---------------------+
      |                     |                     |
      v                     v                     v
[Simpan pesanan      [Cari Barber aktif   [Broadcast WebSocket 
 ke database MySQL    di sistem Redis      via Laravel Reverb
 status 'searching']  Presence]            ke Barber terdekat]
```

### B. Alur Penerimaan Pesanan (Anti Race-Condition)

Sistem memastikan tidak ada dua Barber yang mengambil pesanan yang sama di detik yang sama.

```text
[Aplikasi Barber] (Menekan tombol Terima)
       |
       v
(POST /api/v1/barber/orders/accept)
       |
       v
[OrderController] ---> [DispatchService]
                            |
                            v
                  [Mencoba ambil Kunci Redis]
                  (Cache::lock('order-lock:ID'))
                            |
               +------------+------------+
               |                         |
          Kunci Didapat             Kunci Gagal (Barber lain lebih dulu)
               |                         |
               v                         v
       [Ubah status pesanan      [Tolak pesanan dan kembalikan 
        jadi 'accepted' di DB]    HTTP 409 Conflict]
               |
               v
       [Broadcast Reverb ke 
        Customer bahwa Barber 
        ditemukan]
```

### C. Alur Penyelesaian Transaksi dan Komisi

```text
[Aplikasi Barber] (Menekan tombol Selesai)
       |
       v
[OrderController] ---> [OrderService]
                            |
                            v
                  [Ubah status pesanan ke 'completed']
                            |
                            v
                  [FeeSettlementService]
                  (Hitung Platform Fee 20% dari harga layanan)
                            |
                            v
                  [Catat utang Barber ke tabel 
                   platform_fees di database]
```
