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
            app_path('../storage/firebase-service-account.json'),
            dirname(__DIR__, 2) . '/storage/firebase-service-account.json',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                $this->serviceAccount = json_decode(file_get_contents($path), true);
                break;
            }
        }
    }

    protected static ?string $cachedToken = null;
    protected static int $tokenExpiresAt = 0;
    protected ?string $lastError = null;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function isConfigured(): bool
    {
        return !empty($this->serviceAccount) && !empty($this->serviceAccount['private_key']);
    }

    public function getAccessToken(): ?string
    {
        $this->lastError = null;
        if (!$this->isConfigured()) {
            $this->lastError = 'File firebase-service-account.json tidak ditemukan atau private_key kosong.';
            Log::warning("FCM serviceAccount not configured or missing private_key");
            return null;
        }

        // 1. In-memory static cache
        if (self::$cachedToken && time() < self::$tokenExpiresAt) {
            return self::$cachedToken;
        }

        // 2. File-based cache (independent of DB/Cache driver)
        $cacheFile = storage_path('app/fcm_v1_token.json');
        if (file_exists($cacheFile)) {
            $cached = @json_decode(file_get_contents($cacheFile), true);
            if (!empty($cached['token']) && !empty($cached['expires_at']) && time() < ($cached['expires_at'] - 60)) {
                self::$cachedToken = $cached['token'];
                self::$tokenExpiresAt = (int) $cached['expires_at'];
                return self::$cachedToken;
            }
        }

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

            $response = Http::withOptions(['verify' => false])
                ->asForm()
                ->post("https://oauth2.googleapis.com/token", [
                    "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
                    "assertion" => $assertion,
                ]);

            if ($response->successful()) {
                $token = $response->json("access_token");
                $expiresIn = (int) $response->json("expires_in", 3600);
                self::$cachedToken = $token;
                self::$tokenExpiresAt = time() + $expiresIn;

                @file_put_contents($cacheFile, json_encode([
                    'token' => $token,
                    'expires_at' => self::$tokenExpiresAt,
                ]));

                return $token;
            }

            $this->lastError = 'FCM OAuth2 Error: ' . $response->body();
            Log::error("FCM OAuth2 Token Error: " . $response->body());
            return null;
        } catch (\Throwable $e) {
            $this->lastError = 'FCM OAuth2 Exception: ' . $e->getMessage();
            Log::error("FCM OAuth2 Exception: " . $e->getMessage());
            return null;
        }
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

        $orderId = $data['order_id'] ?? null;
        if (!$orderId && preg_match('/#(\d+)/', $title . ' ' . $body, $m)) {
            $orderId = (int) $m[1];
        }
        $notifId = $data['notification_id'] ?? null;

        $androidNotification = [
            'channel_id' => 'cukon_notifications',
            'sound' => 'default',
            'notification_priority' => 'PRIORITY_HIGH',
            'default_sound' => true,
            'default_vibrate_timings' => true,
        ];
        if ($orderId) {
            $normalizedOrderId = (int) $orderId;
            $androidNotification['tag'] = "order_{$normalizedOrderId}";
        } elseif ($notifId) {
            $normalizedNotifId = (int) $notifId;
            $androidNotification['tag'] = "notif_{$normalizedNotifId}";
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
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
                            'notification' => $androidNotification,
                        ],
                    ],
                ]);

            if ($response->successful()) {
                Log::info("FCM v1 push sent successfully: " . $response->body());
                return true;
            } else {
                $bodyStr = $response->body();
                $this->lastError = "FCM v1 HTTP {$response->status()}: {$bodyStr}";
                Log::warning("FCM v1 push failed [{$response->status()}]: " . $bodyStr);
                if ($response->status() === 404 || str_contains($bodyStr, 'UNREGISTERED')) {
                    // Clean up stale token so database stays accurate
                    \App\Models\User::where('fcm_token', $fcmToken)->update(['fcm_token' => null]);
                    Log::info("Cleaned up expired/unregistered FCM token from database.");
                }
                return false;
            }
        } catch (\Throwable $e) {
            $this->lastError = "FCM v1 Exception: " . $e->getMessage();
            Log::error("FCM v1 Exception: " . $e->getMessage());
            return false;
        }
    }
}
