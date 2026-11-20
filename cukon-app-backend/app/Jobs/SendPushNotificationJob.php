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
