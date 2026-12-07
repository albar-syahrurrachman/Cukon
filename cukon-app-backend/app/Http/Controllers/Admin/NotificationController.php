<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        // Safe guard if table hasn't been migrated yet
        if (! Schema::hasTable('push_notifications')) {
            return view('admin.notifications', [
                'notifications' => collect(),
                'totalSent' => 0,
                'thisMonthCount' => 0,
                'activeDevicesCount' => 0,
                'totalUsersCount' => User::whereIn('role', ['customer', 'barber'])->count(),
                'customerCount' => User::where('role', 'customer')->count(),
                'barberCount' => User::where('role', 'barber')->count(),
            ]);
        }

        $query = PushNotification::with('sender')
            ->where(function ($q) {
                $q->whereNull('target')
                  ->orWhereIn('target', ['all', 'customer', 'barber']);
            })
            ->latest();

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('target') && $request->target !== 'all') {
            $query->where('target', $request->target);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->paginate(15)->withQueryString();

        $totalSent = PushNotification::whereIn('target', ['all', 'customer', 'barber'])->count();
        $thisMonthCount = PushNotification::whereIn('target', ['all', 'customer', 'barber'])
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $activeDevicesCount = User::whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->count();

        $totalUsersCount = User::whereIn('role', ['customer', 'barber'])->count();
        $customerCount = User::where('role', 'customer')->count();
        $barberCount = User::where('role', 'barber')->count();

        return view('admin.notifications', compact(
            'notifications',
            'totalSent',
            'thisMonthCount',
            'activeDevicesCount',
            'totalUsersCount',
            'customerCount',
            'barberCount'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'message' => 'required|string|max:1000',
            'category' => 'required|in:update,maintenance,announcement',
            'target' => 'required|in:all,customer,barber',
            'action_url' => 'nullable|string|max:255',
        ]);

        $usersQuery = User::query()->where(function ($q) {
            $q->where('status', 'active')
              ->orWhereNull('status')
              ->orWhere('status', '');
        });

        if ($validated['target'] === 'customer') {
            $usersQuery->where('role', 'customer');
        } elseif ($validated['target'] === 'barber') {
            $usersQuery->where('role', 'barber');
        } else {
            $usersQuery->whereIn('role', ['customer', 'barber']);
        }

        $totalAudience = (clone $usersQuery)->count();
        $fcmUsers = (clone $usersQuery)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->get()
            ->unique('fcm_token');

        $notification = PushNotification::create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'category' => $validated['category'],
            'target' => $validated['target'],
            'recipient_count' => $totalAudience > 0 ? $totalAudience : $fcmUsers->count(),
            'action_url' => $validated['action_url'] ?? null,
            'status' => 'sent',
            'sent_by' => auth()->id(),
        ]);

        // Send Push Notifications directly to active FCM devices
        $sentCount = 0;
        $firebaseService = app(\App\Services\FirebaseService::class);

        foreach ($fcmUsers as $user) {
            try {
                if (!empty($user->fcm_token)) {
                    $payload = [
                        'notification_id' => (string) $notification->id,
                        'category' => $validated['category'],
                        'action_url' => $validated['action_url'] ?? '',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ];

                    $isSent = false;
                    if ($firebaseService->isConfigured()) {
                        $isSent = $firebaseService->sendToToken(
                            $user->fcm_token,
                            $validated['title'],
                            $validated['message'],
                            $payload
                        );
                    }

                    if ($isSent) {
                        $sentCount++;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("FCM broadcast error for user #{$user->id}: " . $e->getMessage());
            }
        }

        $targetLabel = match ($validated['target']) {
            'customer' => 'Pelanggan',
            'barber' => 'Mitra Barber',
            default => 'Semua Pengguna',
        };

        if ($sentCount > 0) {
            $message = "Notifikasi berhasil disiarkan ke {$targetLabel} ({$sentCount} perangkat FCM menerima siaran).";
            return back()->with('success', $message);
        }

        if ($fcmUsers->isNotEmpty()) {
            $errDetail = $firebaseService->getLastError() ?: 'Periksa storage/firebase-service-account.json atau log server.';
            return back()->with('error', "Notifikasi tersimpan di riwayat, tetapi pengiriman FCM ke {$fcmUsers->count()} perangkat gagal: {$errDetail}");
        }

        $message = "Notifikasi berhasil disimpan ke riwayat. Belum ada perangkat {$targetLabel} dengan token FCM valid yang terhubung (0 perangkat terkirim). Pastikan pengguna sudah membuka aplikasi versi terbaru dan login.";
        return back()->with('success', $message);
    }

    public function destroy($id)
    {
        $notification = PushNotification::findOrFail($id);
        $notification->delete();

        return back()->with('success', 'Riwayat notifikasi berhasil dihapus.');
    }
}
