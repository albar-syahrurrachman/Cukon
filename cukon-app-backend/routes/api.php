<?php

use App\Http\Controllers\Api\Admin\BarberController;
use App\Http\Controllers\Api\Admin\BarbersController;
use App\Http\Controllers\Api\Admin\CustomersController;
use App\Http\Controllers\Api\Admin\DisputeController;
use App\Http\Controllers\Api\Admin\FeeSettlementController;
use App\Http\Controllers\Api\Admin\MembershipsController;
use App\Http\Controllers\Api\Admin\OrdersController;
use App\Http\Controllers\Api\Admin\ProductsController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\ServicesController;
use App\Http\Controllers\Api\Admin\SettingsController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Barber\AvailabilityController;
use App\Http\Controllers\Api\Barber\BarberProfileController;
use App\Http\Controllers\Api\Barber\BarberLocationController;
use App\Http\Controllers\Api\Barber\OrderController as BarberOrderController;
use App\Http\Controllers\Api\Barber\WalletController;
use App\Http\Controllers\Api\BarberReviewPublicController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\CatalogController;
use App\Http\Controllers\Api\Customer\LoyaltyController;
use App\Http\Controllers\Api\Customer\MembershipController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\Customer\ProfileController;
use App\Http\Controllers\Api\Customer\ReviewController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('internal/purge-user', [AuthController::class, 'purgeUserInternal']);

    // ── Public Barber Reviews ─────────────────────────────
    Route::get('barbers/{barber}/reviews', [BarberReviewPublicController::class, 'index'])->whereNumber('barber');

    // ── Auth ──────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('register-email', [AuthController::class, 'registerEmail']);
        Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('sso/exchange', [AuthController::class, 'loginViaSso']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
        Route::post('forgot-password-phone', [AuthController::class, 'forgotPasswordPhone']);
        Route::post('reset-password-phone', [AuthController::class, 'resetPasswordPhone']);
        Route::post('enforce-change-password', [AuthController::class, 'enforceChangePassword']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('logout-all', [AuthController::class, 'logoutAll']);
            Route::post('sso/create-ticket', [AuthController::class, 'createSsoTicket']);
        });
    });

    // ── Universal FCM Token Registration (Any Authenticated User) ──
    Route::middleware('auth:sanctum')->post('fcm-token', function (\Illuminate\Http\Request $request) {
        $request->validate(['fcm_token' => 'required|string']);
        \App\Models\User::where('fcm_token', $request->fcm_token)
            ->where('id', '!=', auth()->id())
            ->update(['fcm_token' => null]);
        \App\Models\User::where('id', auth()->id())->update(['fcm_token' => $request->fcm_token]);
        \Illuminate\Support\Facades\Log::info("FCM token registered for User #" . auth()->id() . " (" . (auth()->user()?->role ?? 'unknown') . ")");
        return response()->json(['success' => true, 'message' => 'FCM token berhasil diperbarui']);
    });

    // ── Universal Notifications List & Read Sync (Any Authenticated User) ──
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    });

    // ── Customer ──────────────────────────────────────────
    Route::put('customer/profile/hub-auth', [ProfileController::class, 'updateFromHubAuth']);
    Route::post('customer/profile/hub-auth', [ProfileController::class, 'updateFromHubAuth']);
    Route::post('change-password', [ProfileController::class, 'changePasswordViaHubAuth']);
    Route::post('customer/profile/change-password', [ProfileController::class, 'changePasswordViaHubAuth']);

    Route::prefix('customer')->middleware('auth:sanctum')->group(function () {
        Route::get('addresses', [AddressController::class, 'index']);
        Route::post('addresses', [AddressController::class, 'store']);
        Route::delete('addresses/{id}', [AddressController::class, 'destroy'])->whereNumber('id');

        Route::get('devices', [ProfileController::class, 'getDevices']);
        Route::delete('devices/{id}', [ProfileController::class, 'revokeDevice'])->whereNumber('id');

        Route::get('services', [CatalogController::class, 'index']);
        Route::get('products', [CatalogController::class, 'products']);

        Route::get('orders', [CustomerOrderController::class, 'index']);
        Route::get('orders/{id}', [CustomerOrderController::class, 'show'])->whereNumber('id');
        Route::get('orders/{id}/track', [CustomerOrderController::class, 'track'])->whereNumber('id');
        Route::post('orders/estimate', [CustomerOrderController::class, 'estimate']);
        Route::post('orders', [CustomerOrderController::class, 'store']);
        Route::post('orders/{order}/review', [ReviewController::class, 'store'])->whereNumber('order');
        Route::post('orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');

        Route::get('loyalty', [LoyaltyController::class, 'show']);
        Route::post('loyalty/redeem', [LoyaltyController::class, 'redeem']);

        Route::get('memberships', [MembershipController::class, 'index']);
        Route::get('memberships/my', [MembershipController::class, 'myMembership']);
        Route::post('memberships/{id}/subscribe', [MembershipController::class, 'subscribe'])->whereNumber('id');

        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::post('profile/delete-account', [ProfileController::class, 'deleteAccount']);
        Route::post('profile/logout-all', [ProfileController::class, 'logoutAll']);
        Route::post('profile/email/request', [ProfileController::class, 'requestEmailChange']);
        Route::post('profile/email/confirm', [ProfileController::class, 'confirmEmailChange']);
        Route::post('profile/phone/request', [ProfileController::class, 'requestPhoneChange']);
        Route::post('profile/phone/confirm', [ProfileController::class, 'confirmPhoneChange']);
        Route::post('fcm-token', function (\Illuminate\Http\Request $request) {
            $request->validate(['fcm_token' => 'required|string']);
            \App\Models\User::where('fcm_token', $request->fcm_token)
                ->where('id', '!=', auth()->id())
                ->update(['fcm_token' => null]);
            \App\Models\User::where('id', auth()->id())->update(['fcm_token' => $request->fcm_token]);
            \Illuminate\Support\Facades\Log::info("FCM token registered for Customer #" . auth()->id());
            return response()->json(['success' => true, 'message' => 'FCM token berhasil diperbarui']);
        });
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    });

    // ── Barber ────────────────────────────────────────────
    Route::prefix('barber')->middleware(['auth:sanctum', 'role:barber'])->group(function () {
        Route::post('fcm-token', function (\Illuminate\Http\Request $request) {
            $request->validate(['fcm_token' => 'required|string']);
            \App\Models\User::where('fcm_token', $request->fcm_token)
                ->where('id', '!=', auth()->id())
                ->update(['fcm_token' => null]);
            \App\Models\User::where('id', auth()->id())->update(['fcm_token' => $request->fcm_token]);
            \Illuminate\Support\Facades\Log::info("FCM token registered for Barber #" . auth()->id());
            return response()->json(['success' => true, 'message' => 'FCM token berhasil diperbarui']);
        });
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
        Route::post('availability', [AvailabilityController::class, 'toggle']);
        Route::post('location/sync', [BarberLocationController::class, 'sync']);

        Route::get('orders', [BarberOrderController::class, 'index']);
        Route::get('orders/pending', [BarberOrderController::class, 'pending']);
        Route::post('orders/{id}/accept', [BarberOrderController::class, 'accept'])->whereNumber('id');
        Route::post('orders/{id}/reject', [BarberOrderController::class, 'reject'])->whereNumber('id');
        Route::patch('orders/{id}/status', [BarberOrderController::class, 'updateStatus'])->whereNumber('id');
        Route::post('orders/{id}/cancel', [BarberOrderController::class, 'cancel'])->whereNumber('id');
        Route::post('orders/{id}/no-show', [BarberOrderController::class, 'noShow'])->whereNumber('id');
        Route::post('orders/{id}/location', [BarberOrderController::class, 'updateLocation'])->whereNumber('id');

        Route::get('wallet', [WalletController::class, 'show']);
        Route::get('profile', [BarberProfileController::class, 'show']);
        Route::post('profile/photo', [BarberProfileController::class, 'updatePhoto']);
        Route::post('profile', [BarberProfileController::class, 'update']);
        Route::put('profile', [BarberProfileController::class, 'update']);
    });

    // ── Admin ─────────────────────────────────────────────
    Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
        // Barber management
        Route::post('barbers/invite', [BarberController::class, 'invite']);
        Route::get('barbers', [BarbersController::class, 'index']);
        Route::get('barbers/{user}', [BarbersController::class, 'show']);
        Route::put('barbers/{user}', [BarbersController::class, 'update']);
        Route::post('barbers/{user}/toggle-status', [BarbersController::class, 'toggleStatus']);
        Route::delete('barbers/{user}', [BarbersController::class, 'destroy']);

        // Fee settlements
        Route::get('fee-settlements', [FeeSettlementController::class, 'allSettlements']);
        Route::get('barbers/{barberId}/fee-settlements', [FeeSettlementController::class, 'index'])->whereNumber('barberId');
        Route::post('barbers/{barberId}/fee-settlements', [FeeSettlementController::class, 'store'])->whereNumber('barberId');

        // Customers management
        Route::get('customers', [CustomersController::class, 'index']);
        Route::post('customers', [CustomersController::class, 'store']);
        Route::get('customers/{id}', [CustomersController::class, 'show'])->whereNumber('id');
        Route::put('customers/{id}', [CustomersController::class, 'update'])->whereNumber('id');
        Route::post('customers/{id}/adjust-points', [CustomersController::class, 'adjustPoints'])->whereNumber('id');
        Route::post('customers/{id}/toggle-status', [CustomersController::class, 'toggleStatus'])->whereNumber('id');
        Route::delete('customers/{id}', [CustomersController::class, 'destroy'])->whereNumber('id');

        // Services management
        Route::get('services', [ServicesController::class, 'index']);
        Route::post('services', [ServicesController::class, 'store']);
        Route::get('services/{service}', [ServicesController::class, 'show']);
        Route::put('services/{service}', [ServicesController::class, 'update']);
        Route::delete('services/{service}', [ServicesController::class, 'destroy']);

        // Products management
        Route::get('products', [ProductsController::class, 'index']);
        Route::post('products', [ProductsController::class, 'store']);
        Route::get('products/{product}', [ProductsController::class, 'show']);
        Route::put('products/{product}', [ProductsController::class, 'update']);
        Route::delete('products/{product}', [ProductsController::class, 'destroy']);

        // Orders monitoring
        Route::get('orders/dashboard', [OrdersController::class, 'dashboard']);
        Route::get('orders', [OrdersController::class, 'index']);
        Route::get('orders/{id}', [OrdersController::class, 'show'])->whereNumber('id');
        Route::post('orders/{id}/cancel', [OrdersController::class, 'cancelOrder'])->whereNumber('id');
        Route::post('orders/{id}/reassign', [OrdersController::class, 'reassign'])->whereNumber('id');

        // Disputes
        Route::get('disputes', [DisputeController::class, 'index']);
        Route::get('disputes/{dispute}', [DisputeController::class, 'show'])->whereNumber('dispute');
        Route::post('disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->whereNumber('dispute');

        // Reports
        Route::get('reports/transactions', [ReportController::class, 'transactions']);
        Route::get('reports/transactions/export', [ReportController::class, 'exportTransactions']);

        // Loyalty
        Route::get('loyalty', [App\Http\Controllers\Api\Admin\LoyaltyController::class, 'index']);

        // Memberships
        Route::get('memberships/subscribers', [MembershipsController::class, 'subscribers']);
        Route::get('memberships', [MembershipsController::class, 'index']);
        Route::post('memberships', [MembershipsController::class, 'store']);
        Route::get('memberships/{membership}', [MembershipsController::class, 'show'])->whereNumber('membership');
        Route::put('memberships/{membership}', [MembershipsController::class, 'update'])->whereNumber('membership');
        Route::delete('memberships/{membership}', [MembershipsController::class, 'destroy'])->whereNumber('membership');

        // Settings
        Route::get('settings', [SettingsController::class, 'index']);
        Route::put('settings', [SettingsController::class, 'update']);
    });
});
