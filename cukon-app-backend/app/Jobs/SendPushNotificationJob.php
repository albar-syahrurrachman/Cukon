<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 10;

    public int $tries = 3;

    public bool $afterCommit = true;

    public function __construct(
        public User $user,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function handle(FirebaseService $firebaseService): void
    {
        $fcmToken = $this->user->fcm_token;

        if (! $fcmToken) {
            return;
        }

        // 1. Try FCM HTTP v1 using FirebaseService (Modern & Recommended by Google)
        if ($firebaseService->isConfigured()) {
            $sent = $firebaseService->sendToToken($fcmToken, $this->title, $this->body, $this->data);
            if ($sent) {
                Log::info("Push notification (FCM v1) sent to user #{$this->user->id}");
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
