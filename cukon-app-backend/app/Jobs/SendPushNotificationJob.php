<?php

namespace App\Jobs;

use App\Models\User;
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

    public function handle(): void
    {
        $fcmToken = $this->user->fcm_token;

        if (! $fcmToken) {
            return;
        }

        $projectId = config('services.fcm.project_id');

        if (! $projectId) {
            Log::warning('FCM project_id not configured');

            return;
        }

        try {
            $serverKey = config('services.fcm.server_key');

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

            Log::info("Push notification sent to user #{$this->user->id}");
        } catch (\Throwable $e) {
            Log::warning('Push notification failed: '.$e->getMessage());
        }
    }
}
