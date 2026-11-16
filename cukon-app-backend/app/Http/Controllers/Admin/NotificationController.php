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

        $query = PushNotification::with('sender')->latest();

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

        $totalSent = PushNotification::count();
        $thisMonthCount = PushNotification::whereMonth('created_at', now()->month)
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
            'category' => 'required|in:update,maintenance,promo,announcement',
            'target' => 'required|in:all,customer,barber',
            'action_url' => 'nullable|string|max:255',
        ]);

        $usersQuery = User::query()->where('status', 'active');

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
            ->get();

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

        // Dispatch FCM Push Notification job to devices with registered tokens
        foreach ($fcmUsers as $user) {
            SendPushNotificationJob::dispatch(
                $user,
                $validated['title'],
                $validated['message'],
                [
                    'notification_id' => (string) $notification->id,
                    'category' => $validated['category'],
                    'target' => $validated['target'],
                    'action_url' => $validated['action_url'] ?? '',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]
            );
        }

        $fcmCount = $fcmUsers->count();
        $targetLabel = match ($validated['target']) {
            'customer' => 'Pelanggan',
            'barber' => 'Mitra Barber',
            default => 'Semua Pengguna',
        };

        return back()->with('success', "Notifikasi berhasil disiarkan ke {$targetLabel} ({$fcmCount} perangkat FCM aktif terhubung).");
    }

    public function destroy($id)
    {
        $notification = PushNotification::findOrFail($id);
        $notification->delete();

        return back()->with('success', 'Riwayat notifikasi berhasil dihapus.');
    }
}
