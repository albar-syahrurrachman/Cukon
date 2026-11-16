<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    protected ?array $serviceAccount = null;

    public function __construct()
    {
        $candidates = [
            storage_path('firebase-service-account.json'),
            base_path('storage/firebase-service-account.json'),
            storage_path('app/firebase-service-account.json'),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                $this->serviceAccount = json_decode(file_get_contents($path), true);
                break;
            }
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->serviceAccount) && !empty($this->serviceAccount['private_key']);
    }

    public function getAccessToken(): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        return Cache::remember('fcm_v1_access_token', 3500, function () {
            try {
                $sa = $this->serviceAccount;
                $header = rtrim(strtr(base64_encode(json_encode(["alg" => "RS256", "typ" => "JWT"])), "+/", "-_"), "=");
                $now = time();
                $claims = [
                    "iss" => $sa["client_email"],
                    "scope" => "https://www.googleapis.com/auth/firebase.messaging",
                    "aud" => "https://oauth2.googleapis.com/token",
                    "exp" => $now + 3600,
                    "iat" => $now,
                ];
                $payload = rtrim(strtr(base64_encode(json_encode($claims)), "+/", "-_"), "=");
                $toSign = $header . "." . $payload;
                openssl_sign($toSign, $sig, $sa["private_key"], OPENSSL_ALGO_SHA256);
                $assertion = $toSign . "." . rtrim(strtr(base64_encode($sig), "+/", "-_"), "=");

                $response = Http::asForm()->post("https://oauth2.googleapis.com/token", [
                    "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
                    "assertion" => $assertion,
                ]);

                if ($response->successful()) {
                    return $response->json("access_token");
                }

                Log::error("FCM OAuth2 Token Error: " . $response->body());
                return null;
            } catch (\Throwable $e) {
                Log::error("FCM OAuth2 Exception: " . $e->getMessage());
                return null;
            }
        });
    }

    public function sendToToken(string $fcmToken, string $title, string $body, array $data = []): bool
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            Log::warning("FCM cannot send: No access token available");
            return false;
        }

        $projectId = $this->serviceAccount['project_id'] ?? 'cukon-b3d18';
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // Stringify all data values for FCM v1 specification
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
        }

        try {
            $response = Http::withToken($accessToken)
                ->post($url, [
                    'message' => [
                        'token' => $fcmToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => (object) $stringData,
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'cukon_notifications',
                                'sound' => 'default',
                                'notification_priority' => 'PRIORITY_HIGH',
                                'default_sound' => true,
                                'default_vibrate_timings' => true,
                            ],
                        ],
                    ],
                ]);

            if ($response->successful()) {
                Log::info("FCM v1 push sent successfully: " . $response->body());
                return true;
            } else {
                Log::warning("FCM v1 push failed [{$response->status()}]: " . $response->body());
                return false;
            }
        } catch (\Throwable $e) {
            Log::error("FCM v1 Exception: " . $e->getMessage());
            return false;
        }
    }
}
