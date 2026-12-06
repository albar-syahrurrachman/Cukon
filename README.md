# CUKON

On-demand barbershop booking platform with a Laravel backend API/admin portal and a Flutter mobile application for customers and barbers.

<p>
  <img src="https://img.shields.io/badge/Flutter-Dart_3.9-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/Firebase-FCM-FFCA28?style=flat-square&logo=firebase&logoColor=black" alt="Firebase" />
  <img src="https://img.shields.io/badge/License-MIT-blue?style=flat-square" alt="License" />
</p>

## Key Features

- **Service & Barber Booking (`cukon-app-backend`):** Manage barbershop services, barber profiles, customer profiles, orders, order items, and status logs.
- **Products, Loyalty & Memberships:** Support for product orders, membership tiers (`Membership`, `UserMembership`), loyalty transactions, and reviews (`BarberReview`).
- **Wallet & Fee Settlement:** Built-in `Wallet`, `Transaction`, `PlatformFee`, `FeeSettlement`, `Dispute`, and `CancellationDebt` tracking plus PDF receipts (`barryvdh/laravel-dompdf`).
- **Real-Time & Push Notifications:** Laravel Reverb WebSocket support and Firebase Cloud Messaging (`firebase_messaging`) push notifications.
- **Mobile App (`cukon-app-mobile`):** Cross-platform Flutter app (`com.coglinetech.cukon`) integrated with centralized Hub Auth / SSO and TROLIA cross-app linking.

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.8`, Laravel Sanctum, Laravel Reverb, Predis, DomPDF
- **Mobile:** Flutter, Dart `^3.9.0`, `firebase_core`, `firebase_messaging`, `flutter_local_notifications`, `dio`

## Screenshots

![CUKON Web & Mobile Preview](docs/screenshots/web-landing.jpg)

## Installation & Running

### Backend (`cukon-app-backend`)
1. Clone the repository and enter the backend directory:
   ```bash
   git clone https://github.com/albar-syahrurrachman/Cukon.git
   cd Cukon/cukon-app-backend
   ```
2. Install dependencies and configure environment variables:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. Run migrations and start the server:
   ```bash
   php artisan migrate
   php artisan serve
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
├── cukon-app-backend/   # Laravel API, admin web & Reverb backend
├── cukon-app-mobile/    # Flutter mobile application (com.coglinetech.cukon)
├── assets/              # Shared visual assets
└── .gitignore
```

## License

**TODO:** `cukon-app-backend/composer.json` specifies `MIT`, but a `LICENSE` file has not been added to the repository root yet.
