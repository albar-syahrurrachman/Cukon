<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPushNotificationJob
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function handle(?FirebaseService $firebaseService = null): void
    {
        // 1. Simpan ke database in-app notification inbox agar muncul di halaman "Notifikasi"
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('push_notifications')) {
                $category = $this->data['category'] ?? 'order';
                $orderId = $this->data['order_id'] ?? null;
                $rawActionUrl = $this->data['action_url'] ?? null;
                // Hanya simpan action_url jika benar-benar URL web eksternal (http/https)
                $actionUrl = ($rawActionUrl && (str_starts_with($rawActionUrl, 'http://') || str_starts_with($rawActionUrl, 'https://')))
                    ? $rawActionUrl
                    : null;

                // Smart Deduplication: Cegah notifikasi dobel di inbox untuk pesanan yang sama
                $existing = null;
                if ($orderId) {
                    $existing = \App\Models\PushNotification::where('target', "user:{$this->user->id}")
                        ->where(function ($q) use ($orderId) {
                            $q->where('message', 'like', "%#%{$orderId}%")
                              ->orWhere('message', 'like', "%#%0{$orderId}%")
                              ->orWhere('title', 'like', "%#%{$orderId}%");
                        })
                        ->where(function ($q) {
                            $q->where('title', $this->title)
                              ->orWhere('title', 'like', '%Ditugaskan%')
                              ->orWhere('title', 'like', '%Penugasan%')
                              ->orWhere('title', 'like', '%Kapster%');
                        })
                        ->first();
                }

                if ($existing) {
                    $existing->update([
                        'title' => $this->title,
                        'message' => $this->body,
                        'category' => $category,
                        'action_url' => $actionUrl,
                        'status' => 'sent',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]);
                } else {
                    \App\Models\PushNotification::create([
                        'title' => $this->title,
                        'message' => $this->body,
                        'category' => $category,
                        'target' => "user:{$this->user->id}",
                        'recipient_count' => 1,
                        'action_url' => $actionUrl,
                        'status' => 'sent',
                        'sent_by' => null,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Failed saving in-app notification for user #{$this->user->id}: {$e->getMessage()}");
        }

        $firebaseService = $firebaseService ?? app(FirebaseService::class);
        $fcmToken = $this->user->fcm_token ?? User::where('id', $this->user->id)->value('fcm_token');

        if (! $fcmToken) {
            Log::info("Push notification skipped: User #{$this->user->id} has no FCM token in database.");
            return;
        }

        // 1. Try FCM HTTP v1 using FirebaseService (Modern & Recommended by Google)
        if ($firebaseService->isConfigured()) {
            $sent = $firebaseService->sendToToken($fcmToken, $this->title, $this->body, $this->data);
            if ($sent) {
                Log::info("Push notification (FCM v1) sent to user #{$this->user->id} [{$this->title}]");
                return;
            }
        }

        // 2. Fallback to Legacy HTTP FCM API if server_key configured
        $serverKey = config('services.fcm.server_key');
        if ($serverKey) {
            try {
                Http::withHeaders([
                    'Authorization' => 'key='.$serverKey,
                    'Content-Type' => 'application/json',
                ])->post('https://fcm.googleapis.com/fcm/send', [
                    'to' => $fcmToken,
                    'notification' => [
                        'title' => $this->title,
                        'body' => $this->body,
                    ],
                    'data' => $this->data,
                    'priority' => 'high',
                ]);

                Log::info("Push notification (Legacy) sent to user #{$this->user->id}");
            } catch (\Throwable $e) {
                Log::warning('Push notification legacy failed: '.$e->getMessage());
            }
        }
    }
}
