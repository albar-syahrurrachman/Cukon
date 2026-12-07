<?php

use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Barber\OrderController as BarberOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $services = \App\Models\Service::where('is_active', true)->get()->sort(function ($a, $b) {
        $priority = [
            'cukur reguler' => 1,
            'cukur + cuci' => 2,
            'cukur cuci' => 2,
            'cukur anak' => 3,
            'jenggot' => 4,
            'kumis' => 4,
            'styling' => 5,
            'pomade' => 5,
        ];
        $scoreA = 99;
        $scoreB = 99;
        $nameA = strtolower($a->name);
        $nameB = strtolower($b->name);
        foreach ($priority as $key => $p) {
            if (str_contains($nameA, $key)) { $scoreA = min($scoreA, $p); }
            if (str_contains($nameB, $key)) { $scoreB = min($scoreB, $p); }
        }
        if ($scoreA !== $scoreB) {
            return $scoreA <=> $scoreB;
        }
        return $a->price <=> $b->price;
    })->values();

    $products = \App\Models\Product::where('is_active', true)->orderBy('price', 'asc')->get();

    // Rating & Testimonials Logic (Real Database with Automatic Fallback to Curated Dummy)
    $averageRating = 4.9;
    $totalReviewCount = 0;
    $realTestimonials = collect([]);

    try {
        $realReviewCount = \App\Models\BarberReview::count();
        if ($realReviewCount > 0) {
            $averageRating = round(\App\Models\BarberReview::avg('rating') ?: 4.9, 1);
            $totalReviewCount = $realReviewCount;
            $realTestimonials = \App\Models\BarberReview::with([
                'customer.activeMembership',
                'barber',
                'order.items.service',
            ])
                ->whereNotNull('comment')
                ->where('comment', '!=', '')
                ->latest()
                ->take(6)
                ->get()
                ->map(function ($review) {
                    $serviceName = $review->order?->items?->first()?->service?->name ?? 'Layanan Pangkas Rambut';
                    $location = 'Panjalu & Sekitarnya';
                    $addrDetail = $review->order?->address_detail ?? '';
                    if (!empty($addrDetail)) {
                        if (stripos($addrDetail, 'panjalu') !== false) {
                            $location = 'Panjalu';
                        } elseif (stripos($addrDetail, 'ciamis') !== false) {
                            $location = 'Ciamis';
                        } elseif (stripos($addrDetail, 'tasik') !== false) {
                            $location = 'Tasikmalaya';
                        } else {
                            $parts = explode(',', $addrDetail);
                            $location = trim($parts[0]);
                            if (strlen($location) > 22) {
                                $location = substr($location, 0, 20) . '...';
                            }
                        }
                    }

                    $metaLine = $serviceName . ' • ' . $location;
                    $isPriority = !empty($review->customer?->activeMembership);

                    return (object) [
                        'rating' => $review->rating ?? 5,
                        'comment' => $review->comment,
                        'customer_name' => $review->customer?->name ?? 'Pelanggan CUKON',
                        'meta_line' => $metaLine,
                        'is_priority' => $isPriority,
                        'barber_name' => $review->barber?->name ?? null,
                    ];
                });
        }
    } catch (\Throwable $e) {
        // Fallback safely if table/connection is not ready
    }

    // Gallery Portfolio Items
    $galleryDefaults = [
        1 => [
            'id' => 1,
            'image' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop',
            'title' => 'Classic Taper Fade',
            'tag' => 'Potong Rambut',
        ],
        2 => [
            'id' => 2,
            'image' => 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?q=80&w=800&auto=format&fit=crop',
            'title' => 'Modern Textured Crop',
            'tag' => 'Gaya Rambut Kasual',
        ],
        3 => [
            'id' => 3,
            'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=800&auto=format&fit=crop',
            'title' => 'Side Part Pompadour',
            'tag' => 'Penataan Rambut',
        ],
        4 => [
            'id' => 4,
            'image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=800&auto=format&fit=crop',
            'title' => 'Cukur Jenggot & Kumis',
            'tag' => 'Perapian Kumis & Jenggot',
        ],
    ];

    $cmsSettings = \App\Models\CmsSetting::pluck('value', 'key')->toArray();
    if (!empty($cmsSettings['gallery_items'])) {
        $galleryItems = json_decode($cmsSettings['gallery_items'], true);
        if (is_array($galleryItems)) {
            foreach ($galleryItems as $gIdx => &$gItem) {
                $img = $gItem['image'] ?? '';
                if (!empty($img) && (str_starts_with($img, '/storage/') || str_starts_with($img, '/uploads/'))) {
                    $rel = preg_replace('#^/(storage|uploads)/#', '', $img);
                    $exists = file_exists(public_path('uploads/' . $rel))
                        || file_exists(public_path('uploads/cms/' . basename($rel)))
                        || file_exists(public_path('storage/' . $rel))
                        || file_exists(storage_path('app/public/' . $rel));
                    if (!$exists) {
                        $slot = ($gIdx % 4) + 1;
                        $gItem['image'] = $galleryDefaults[$slot]['image'];
                    }
                }
            }
            unset($gItem);
        }
    } else {
        $galleryItems = [];
        for ($g = 1; $g <= 4; $g++) {
            $galleryItems[] = [
                'id' => $g,
                'image' => !empty($cmsSettings["gallery_image_$g"]) ? $cmsSettings["gallery_image_$g"] : $galleryDefaults[$g]['image'],
                'title' => !empty($cmsSettings["gallery_title_$g"]) ? $cmsSettings["gallery_title_$g"] : $galleryDefaults[$g]['title'],
                'tag' => !empty($cmsSettings["gallery_tag_$g"]) ? $cmsSettings["gallery_tag_$g"] : $galleryDefaults[$g]['tag'],
            ];
        }
    }

    // Periksa juga popup_image dan about_image di $cmsSettings
    foreach (['popup_image', 'about_image'] as $cmsKey) {
        if (!empty($cmsSettings[$cmsKey]) && (str_starts_with($cmsSettings[$cmsKey], '/storage/') || str_starts_with($cmsSettings[$cmsKey], '/uploads/'))) {
            $rel = preg_replace('#^/(storage|uploads)/#', '', $cmsSettings[$cmsKey]);
            $exists = file_exists(public_path('uploads/' . $rel))
                || file_exists(public_path('uploads/cms/' . basename($rel)))
                || file_exists(public_path('storage/' . $rel))
                || file_exists(storage_path('app/public/' . $rel));
            if (!$exists) {
                $cmsSettings[$cmsKey] = 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';
            }
        }
    }

    return view('welcome', [
        'cms' => $cmsSettings,
        'services' => $services,
        'products' => $products,
        'averageRating' => $averageRating,
        'totalReviewCount' => $totalReviewCount,
        'realTestimonials' => $realTestimonials,
        'galleryItems' => $galleryItems,
    ]);
});

Route::get('/clear-view-cache', function () {
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    try {
        \Illuminate\Support\Facades\DB::table('services')->where('category', 'Haircut')->update(['category' => 'Potong Rambut']);
        \Illuminate\Support\Facades\DB::table('services')->where('category', 'Shaving')->update(['category' => 'Cukur Kumis & Jenggot']);
        \Illuminate\Support\Facades\DB::table('services')->where('category', 'Styling')->update(['category' => 'Penataan Rambut']);

        \Illuminate\Support\Facades\DB::table('services')->where('name', 'like', '%Hair Styling%')->update(['name' => 'Penataan Rambut + Pomade']);
        \Illuminate\Support\Facades\DB::table('services')->where('name', 'like', '%Hair Wash%')->update(['name' => 'Cukur + Cuci Rambut']);

        // Auto update WhatsApp number in CMS settings
        \Illuminate\Support\Facades\DB::table('cms_settings')
            ->where('value', 'like', '%6281990608817%')
            ->update([
                'value' => \Illuminate\Support\Facades\DB::raw("REPLACE(value, '6281990608817', '628976385872')")
            ]);
        \Illuminate\Support\Facades\DB::table('cms_settings')
            ->where('value', 'like', '%819-9060-8817%')
            ->update([
                'value' => \Illuminate\Support\Facades\DB::raw("REPLACE(value, '819-9060-8817', '897-6385-872')")
            ]);

        // Auto create push_notifications table if not exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('push_notifications')) {
            \Illuminate\Support\Facades\Schema::create('push_notifications', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('message');
                $table->string('category')->default('announcement');
                $table->string('target')->default('all');
                $table->unsignedInteger('recipient_count')->default(0);
                $table->string('action_url')->nullable();
                $table->string('status')->default('sent');
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    } catch (\Throwable $e) {
        // Silently continue
    }

    // Sync storage files to public/storage for shared hosting environments
    $syncCount = 0;
    try {
        $pubStorage = public_path('storage');
        if (is_file($pubStorage) && !is_link($pubStorage)) {
            @unlink($pubStorage);
        }
        $sourceDir = storage_path('app/public/cms');
        $targetDir = public_path('storage/cms');
        if (is_dir($sourceDir)) {
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $files = scandir($sourceDir);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    if (@copy($sourceDir . '/' . $file, $targetDir . '/' . $file)) {
                        $syncCount++;
                    }
                }
            }
        }
    } catch (\Throwable $e) {
        // Silently continue
    }

    return response('<h1>Cache, Kategori & Storage Berhasil Diperbarui!</h1><p>Kategori layanan telah disinkronkan. <b>' . $syncCount . ' foto CMS</b> berhasil disinkronkan ke direktori publik.</p><p><a href="/">Halaman Depan Website</a> | <a href="/admin/cms">Halaman Admin CMS</a></p>');
});

Route::get('/storage/{path}', function ($path) {
    $candidates = [
        public_path('uploads/' . $path),
        public_path('uploads/cms/' . basename($path)),
        public_path('storage/' . $path),
        storage_path('app/public/' . $path),
    ];

    foreach ($candidates as $filePath) {
        if (file_exists($filePath) && ! is_dir($filePath)) {
            return response()->file($filePath);
        }
    }

    // Jika file CMS / gambar promo tidak ditemukan di disk, sajikan fallback HD luxury barbershop image
    if (str_contains($path, 'cms') || str_contains($path, 'popup') || str_contains($path, 'slide') || str_contains($path, 'gallery')) {
        return redirect('https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop');
    }

    abort(404, 'File storage tidak ditemukan.');
})->where('path', '.*')->name('storage.file');

Route::get('/uploads/{path}', function ($path) {
    $candidates = [
        public_path('uploads/' . $path),
        storage_path('app/public/' . $path),
        public_path('storage/' . $path),
        public_path('uploads/profile-photos/' . basename($path)),
        storage_path('app/public/profile-photos/' . basename($path)),
    ];

    foreach ($candidates as $filePath) {
        if (file_exists($filePath) && ! is_dir($filePath)) {
            return response()->file($filePath);
        }
    }

    abort(404, 'File upload tidak ditemukan.');
})->where('path', '.*')->name('uploads.file');

Route::get('/assets/{path}', function ($path) {
    $candidates = [
        public_path('assets/' . $path),
        storage_path('app/public/mockups/' . $path),
        base_path('public/assets/' . $path),
        base_path('cukon-app-backend/public/assets/' . $path),
        dirname(base_path()) . '/cukon-app-backend/public/assets/' . $path,
    ];
    foreach ($candidates as $filePath) {
        if (file_exists($filePath)) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $mimes = [
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'svg'  => 'image/svg+xml',
                'webp' => 'image/webp',
            ];
            $contentType = $mimes[$ext] ?? 'application/octet-stream';
            return response()->file($filePath, [
                'Content-Type'  => $contentType,
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }
    abort(404, 'Asset tidak ditemukan.');
})->where('path', '.*');

Route::get('/download-apk', function () {
    $filePath = public_path('downloads/Cukon.apk');
    if (!file_exists($filePath)) {
        abort(404, 'File APK CUKON belum tersedia.');
    }

    return response()->download($filePath, 'Cukon.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Content-Disposition' => 'attachment; filename="Cukon.apk"',
    ]);
})->name('download.apk');

Route::get('/delete-account', function () {
    return view('delete-account');
})->name('delete-account');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::get('/google6c013d9685b701c4.html', function () {
    return response("google-site-verification: google6c013d9685b701c4.html\n", 200)
        ->header('Content-Type', 'text/html; charset=utf-8');
});

Route::get('/sitemap.xml', function () {
    $baseUrl = rtrim(url('/'), '/');
    $lastmod = now()->toAtomString();
    $urls = [
        ['loc' => $baseUrl . '/', 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => $baseUrl . '/privacy-policy', 'priority' => '0.5', 'changefreq' => 'monthly'],
        ['loc' => $baseUrl . '/delete-account', 'priority' => '0.4', 'changefreq' => 'monthly'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)
        ->header('Content-Type', 'application/xml; charset=utf-8')
        ->header('Cache-Control', 'public, max-age=3600');
})->withoutMiddleware(['web'])->name('sitemap');

Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// Customer & Barber Authenticated Routes
Route::middleware(['auth'])->group(function () {
    // Customer Wallet & Orders
    Route::get('/customer/wallet/topup', [WalletController::class, 'showTopUp'])->name('customer.wallet.topup');
    Route::post('/customer/wallet/topup', [WalletController::class, 'storeTopUp'])->name('customer.wallet.topup.store');

    Route::get('/customer/order/create', [OrderController::class, 'create'])->name('customer.order.create');
    Route::get('/customer/orders/create', [OrderController::class, 'create'])->name('customer.orders.create');
    Route::post('/customer/order', [OrderController::class, 'store'])->name('customer.order.store');
    Route::post('/customer/orders', [OrderController::class, 'store'])->name('customer.orders.store');

    // Barber Orders & Pre-Trip Checklist
    Route::get('/barber/order/{order}', [BarberOrderController::class, 'show'])->name('barber.order.show');
    Route::get('/barber/orders/{order}', [BarberOrderController::class, 'show'])->name('barber.orders.show');
    Route::post('/barber/order/{order}/start-trip', [BarberOrderController::class, 'startTrip'])->name('barber.order.start-trip');
    Route::post('/barber/orders/{order}/start-trip', [BarberOrderController::class, 'startTrip'])->name('barber.orders.start-trip');
    Route::post('/barber/order/{order}/status', [BarberOrderController::class, 'updateStatus'])->name('barber.order.status');
    Route::post('/barber/orders/{order}/status', [BarberOrderController::class, 'updateStatus'])->name('barber.orders.status');
    Route::patch('/barber/order/{order}/status', [BarberOrderController::class, 'updateStatus']);
    Route::patch('/barber/orders/{order}/status', [BarberOrderController::class, 'updateStatus']);
});

// Admin Login
Route::get('/admin/login', function () {
    if (auth()->check() && auth()->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }
    return view('admin.login', ['cms' => \App\Models\CmsSetting::pluck('value', 'key')]);
})->name('admin.login');

Route::post('/admin/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);
    $remember = $request->boolean('remember');
    if (Auth::attempt($credentials, $remember)) {
        if (auth()->user()->role !== 'admin') {
            auth()->logout();

            return back()->withErrors(['email' => 'Akses ditolak. Hanya admin yang bisa masuk.']);
        }
        $token = auth()->user()->createToken('admin')->plainTextToken;

        return redirect()->route('admin.dashboard')->with('admin_token', $token)->with('admin_user', auth()->user());
    }

    return back()->withErrors(['email' => 'Login gagal. Periksa email dan password.']);
});

// Admin Panel (Blade) — server-side cookie check + JS localStorage token check
Route::prefix('admin')->name('admin.')->middleware('admin.token')->group(function () {
    Route::get('/', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::get('/clear-cache', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        if ($request->has('reset')) {
            \App\Models\BarberProfile::query()->update(['availability_status' => 'offline']);
        }

        $allBarbers = \App\Models\User::where('role', 'barber')
            ->with('barberProfile')
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'status' => $u->status,
                    'availability_status' => $u->barberProfile?->availability_status,
                    'last_lat' => $u->barberProfile?->last_lat,
                    'last_lng' => $u->barberProfile?->last_lng,
                ];
            });

        $onlineCount = \App\Models\User::where('role', 'barber')
            ->whereHas('barberProfile', fn ($q) => $q->where('availability_status', 'online'))
            ->count();

        $activeOrders = \App\Models\Order::whereNotIn('status', ['completed', 'canceled', 'expired'])->count();

        return response()->json([
            'status' => 'Cache server dibersihkan!',
            'barber_online_terhitung' => $onlineCount,
            'pesanan_aktif' => $activeOrders,
            'daftar_pegawai_barber' => $allBarbers,
        ]);
    })->name('clear.cache');

    Route::get('/services', function () {
        return view('admin.services');
    })->name('services');

    Route::get('/products', function () {
        return view('admin.products');
    })->name('products');

    Route::get('/barbers', function () {
        return view('admin.barbers');
    })->name('barbers');

    Route::get('/customers', function () {
        return view('admin.customers');
    })->name('customers');

    Route::get('/memberships', function () {
        return view('admin.memberships');
    })->name('memberships');

    Route::get('/orders', function () {
        return view('admin.orders');
    })->name('orders');

    Route::get('/orders/{id}', function () {
        return view('admin.orders');
    })->name('orders.detail')->whereNumber('id');

    Route::get('/fees', function () {
        return view('admin.fees');
    })->name('fees');

    Route::get('/settings', function () {
        return view('admin.settings');
    })->name('settings');

    Route::get('/cms', [\App\Http\Controllers\Admin\CmsController::class, 'index'])->name('cms');
    Route::post('/cms', [\App\Http\Controllers\Admin\CmsController::class, 'update'])->name('cms.update');
    Route::post('/cms/delete-slide', [\App\Http\Controllers\Admin\CmsController::class, 'deleteSlide'])->name('cms.delete_slide');

    // Notifications Management
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications', [NotificationController::class, 'store'])->name('notifications.store');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/loyalty', function () {
        return view('admin.loyalty');
    })->name('loyalty');

    Route::get('/disputes', function () {
        return view('admin.disputes');
    })->name('disputes');

    Route::get('/reports', function () {
        return view('admin.reports');
    })->name('reports');

    // Wallet Verification
    Route::get('/wallet', [AdminWalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/topup/{transaction}/approve', [AdminWalletController::class, 'approve'])->name('wallet.topup.approve');
    Route::post('/wallet/topup/{transaction}/reject', [AdminWalletController::class, 'reject'])->name('wallet.topup.reject');

    Route::post('/profile/update', function (Request $request) {
        $user = auth()->user();
        if (! $user || $user->role !== 'admin') {
            return back()->withErrors(['error' => 'Akses ditolak.']);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'required|string|max:20|unique:users,phone,'.$user->id,
            'password' => 'nullable|string|min:6|confirmed',
        ], [
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.unique' => 'Nomor HP ini sudah digunakan oleh akun lain.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];
        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }
        $user->update($data);

        return back()->with('success', 'Profil admin (email, nomor HP, dan password) berhasil diperbarui!');
    })->name('profile.update');

    Route::post('/logout', function () {
        if (auth()->check()) {
            auth()->user()->tokens()->delete();
        }
        auth()->logout();
        session()->flush();

        return redirect()->route('admin.login');
    })->name('logout');
});
