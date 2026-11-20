<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    /**
     * Ensure notification_reads table exists
     */
    private function ensureTableExists(): void
    {
        if (!Schema::hasTable('notification_reads')) {
            Schema::create('notification_reads', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('notification_id');
                $table->timestamp('read_at')->useCurrent();
                $table->unique(['user_id', 'notification_id']);
                $table->index('user_id');
            });
        }
    }

    /**
     * Get notifications list with is_read status for current user
     */
    public function index(Request $request): JsonResponse
    {
        if (!Schema::hasTable('push_notifications')) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $this->ensureTableExists();

        $user = auth()->user();
        $userId = $user?->id ?? 0;
        $role = $user?->role ?? 'customer';

        $readIds = DB::table('notification_reads')
            ->where('user_id', $userId)
            ->pluck('notification_id')
            ->map(fn($id) => (int)$id)
            ->toArray();

        $notifications = PushNotification::where(function ($q) use ($role, $userId) {
                $q->whereIn('target', ['all', $role])
                  ->orWhere('target', "user:{$userId}");
            })
            ->latest()
            ->take(50)
            ->get()
            ->makeHidden(['recipient_count', 'sent_by'])
            ->map(function ($notif) use ($readIds) {
                $notifArray = $notif->toArray();
                $notifArray['is_read'] = in_array((int)$notif->id, $readIds, true);
                return $notifArray;
            });

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Mark a single notification as read
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $this->ensureTableExists();

        DB::table('notification_reads')->insertOrIgnore([
            'user_id' => auth()->id(),
            'notification_id' => $id,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai dibaca',
        ]);
    }

    /**
     * Mark all notifications as read for current user
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        if (Schema::hasTable('push_notifications')) {
            $user = auth()->user();
            $role = $user?->role ?? 'customer';
            $userId = $user?->id ?? 0;
            $notifIds = PushNotification::where(function ($q) use ($role, $userId) {
                    $q->whereIn('target', ['all', $role])
                      ->orWhere('target', "user:{$userId}");
                })
                ->pluck('id');

            $rows = [];
            $userId = auth()->id();
            $now = now();
            foreach ($notifIds as $nid) {
                $rows[] = [
                    'user_id' => $userId,
                    'notification_id' => (int) $nid,
                    'read_at' => $now,
                ];
            }

            if (!empty($rows)) {
                DB::table('notification_reads')->insertOrIgnore($rows);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai dibaca',
        ]);
    }
}
