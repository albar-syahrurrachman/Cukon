# CUKON

On-demand barbershop booking platform built with Laravel, Reverb, and Flutter.

<p>
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/Laravel_Reverb-1.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel Reverb" />
  <img src="https://img.shields.io/badge/Flutter-Dart_3.9-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/Firebase-FCM-FFCA28?style=flat-square&logo=firebase&logoColor=black" alt="Firebase" />
  <img src="https://img.shields.io/badge/License-TODO-lightgrey?style=flat-square" alt="License" />
</p>

## Key Features

- **Service & Barber Booking (`cukon-app-backend`):** Manage barbershop services (`Service`), barber profiles (`BarberProfile`), customer profiles (`CustomerProfile`), orders (`Order`, `OrderItem`), and status logs (`OrderStatusLog`).
- **Products, Loyalty & Memberships:** Support for product orders (`Product`, `OrderProduct`), membership tiers (`Membership`, `UserMembership`), loyalty transactions (`LoyaltyTransaction`), and barber reviews (`BarberReview`).
- **Wallet & Fee Settlement:** Built-in `Wallet`, `Transaction`, `PlatformFee`, `FeeSettlement`, `Dispute`, and `CancellationDebt` tracking plus PDF receipts (`barryvdh/laravel-dompdf`).
- **Real-Time & Push Notifications:** Laravel Reverb WebSocket server (`laravel/reverb`) and Firebase Cloud Messaging (`firebase_messaging`) push notifications.
- **Mobile App (`cukon-app-mobile`):** Cross-platform Flutter app (`com.coglinetech.cukon`) integrated with centralized Hub Auth / SSO and cross-app linking.

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.8`, Laravel Sanctum, Laravel Reverb, Predis, DomPDF
- **Mobile:** Flutter, Dart `^3.9.0`, `firebase_core`, `firebase_messaging`, `flutter_local_notifications`, `dio`
- **Database & Cache:** MySQL / MariaDB, Redis

## Screenshots

![CUKON Web & Mobile Preview](docs/screenshots/web-landing.jpg)

> **TODO:** Add additional screenshots in `docs/screenshots/*.png`.

## Getting Started

### Prerequisites

- PHP `>= 8.3`, Composer, MySQL/MariaDB, and Redis
- Node.js & npm (for frontend assets in `cukon-app-backend`)
- Flutter SDK (`Dart ^3.9.0`) and Android Studio / Xcode (for `cukon-app-mobile`)

### Backend (`cukon-app-backend`)

1. Clone the repository and enter the backend directory:
   ```bash
   git clone https://github.com/albar-syahrurrachman/Cukon.git
   cd Cukon/cukon-app-backend
   ```
2. Install dependencies:
   ```bash
   composer install
   npm install && npm run build
   ```
3. Configure environment variables:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update database, Redis, Reverb, Firebase credentials path, and Hub Auth settings in `.env`.
4. Run database migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
5. Start the Laravel server and Reverb WebSocket server:
   ```bash
   php artisan serve
   php artisan reverb:start
   ```

### Mobile (`cukon-app-mobile`)

1. Enter the mobile directory and place your `google-services.json` in `android/app/`:
   ```bash
   cd Cukon/cukon-app-mobile
   flutter pub get
   flutter run
   ```

## Project Structure

```text
cukon/
├── docs/
│   └── screenshots/     # Documentation screenshots
├── cukon-app-backend/   # Laravel API, admin web & Reverb backend
├── cukon-app-mobile/    # Flutter mobile application (com.coglinetech.cukon)
├── assets/              # Shared visual assets
└── .gitignore
```

## Author

- **Albar Syahrurrachman**
- Portfolio: https://albar-portofolio.netlify.app
- LinkedIn: https://www.linkedin.com/in/albar-syahrurrachman-3a4474454

## License

TODO: add a license
