<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class HubAuthService
{
    public function getProfile(string $token): array
    {
        try {
            $response = Http::timeout(10)
                ->withToken($token)
                ->get($this->endpoint('/api/v1/customer/profile'));

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json('data'),
                ];
            }

            $message = $response->json('message') ?? 'Hub Auth profile request failed.';
            $this->logFailure('Hub Auth profile verification failed.', $response->status(), $message);

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            Log::error('Hub Auth profile verification exception.', [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'status' => 0,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function register(array $data): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/register'), [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'password_confirmation' => $data['password'],
                'app_code' => 'cukon',
            ]);

            if ($response->status() === 201) {
                return [
                    'success' => true,
                    'uuid' => $response->json('data.user_uuid'),
                ];
            }

            $message = $response->json('message') ?? '';
            if ($response->status() === 422 && str_contains($message, 'sudah terdaftar')) {
                return [
                    'success' => false,
                    'already_registered' => true,
                    'message' => $message,
                ];
            }

            $this->logFailure('Hub Auth registration failed.', $response->status(), $message);
        } catch (Throwable $exception) {
            Log::error('Hub Auth registration exception.', [
                'exception' => $exception,
            ]);
        }

        return [
            'success' => false,
            'already_registered' => false,
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
        ];
    }

    public function login(string $emailOrPhone, string $password): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/login'), [
                'email_or_phone' => $emailOrPhone,
                'password' => $password,
                'app_code' => 'cukon',
            ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'data' => $response->json('data'),
                ];
            }

            if ($response->status() === 401) {
                return [
                    'success' => false,
                    'reason' => 'invalid_credentials',
                ];
            }

            $this->logFailure('Hub Auth login failed.', $response->status(), $response->json('message'));
        } catch (Throwable $exception) {
            Log::error('Hub Auth login exception.', [
                'exception' => $exception,
            ]);
        }

        return [
            'success' => false,
            'reason' => 'service_unavailable',
        ];
    }

    public function forgotPasswordEmail(string $email): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/forgot-password/email'), [
                'email' => $email,
            ]);

            if ($response->status() === 200) {
                return ['success' => true];
            }

            $this->logFailure(
                'Hub Auth email password reset request failed.',
                $response->status(),
                $response->json('message'),
            );
        } catch (Throwable $exception) {
            Log::error('Hub Auth email password reset request exception.', [
                'exception' => $exception,
            ]);
        }

        return [
            'success' => false,
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
        ];
    }

    public function resetPasswordEmail(array $data): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/reset-password/email'), [
                'email' => $data['email'],
                'otp' => $data['otp'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
            ]);

            if ($response->status() === 200) {
                return ['success' => true];
            }

            if ($response->status() === 422) {
                return [
                    'success' => false,
                    'message' => $response->json('message'),
                ];
            }

            $this->logFailure(
                'Hub Auth email password reset failed.',
                $response->status(),
                $response->json('message'),
            );
        } catch (Throwable $exception) {
            Log::error('Hub Auth email password reset exception.', [
                'exception' => $exception,
            ]);
        }

        return [
            'success' => false,
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
        ];
    }

    public function forgotPasswordPhone(string $phone): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/forgot-password/phone'), [
                'phone' => $phone,
            ]);

            if ($response->status() === 200) {
                return ['success' => true];
            }

            $this->logFailure(
                'Hub Auth phone password reset request failed.',
                $response->status(),
                $response->json('message'),
            );
        } catch (Throwable $exception) {
            Log::error('Hub Auth phone password reset request exception.', [
                'exception' => $exception,
            ]);
        }

        return [
            'success' => false,
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
        ];
    }

    public function resetPasswordPhone(string $phone, string $otpCode, string $password): array
    {
        try {
            $verifyResponse = Http::timeout(10)->post($this->endpoint('/api/v1/verify-otp'), [
                'phone' => $phone,
                'otp' => $otpCode,
            ]);

            if ($verifyResponse->status() !== 200) {
                return [
                    'success' => false,
                    'message' => $verifyResponse->json('message'),
                ];
            }

            $resetToken = $verifyResponse->json('data.reset_token');
            $resetResponse = Http::timeout(10)->post($this->endpoint('/api/v1/reset-password/phone'), [
                'phone' => $phone,
                'reset_token' => $resetToken,
                'password' => $password,
                'password_confirmation' => $password,
            ]);

            if ($resetResponse->status() === 200) {
                return ['success' => true];
            }

            return [
                'success' => false,
                'message' => $resetResponse->json('message'),
            ];
        } catch (Throwable $exception) {
            Log::error('Hub Auth phone password reset exception.', [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function requestEmailChange(string $identifier, string $password, string $newEmail): array
    {
        return $this->internalChangeRequest(
            '/api/v1/internal/request-email-change',
            [
                'identifier' => $identifier,
                'password' => $password,
                'new_email' => $newEmail,
            ],
            'Hub Auth email change request failed.',
        );
    }

    public function confirmEmailChange(string $identifier, string $newEmail, string $otp): array
    {
        return $this->internalChangeRequest(
            '/api/v1/internal/confirm-email-change',
            [
                'identifier' => $identifier,
                'new_email' => $newEmail,
                'otp' => $otp,
            ],
            'Hub Auth email change confirmation failed.',
        );
    }

    public function requestPhoneChange(string $identifier, string $password, string $newPhone): array
    {
        return $this->internalChangeRequest(
            '/api/v1/internal/request-phone-change',
            [
                'identifier' => $identifier,
                'password' => $password,
                'new_phone' => $newPhone,
            ],
            'Hub Auth phone change request failed.',
        );
    }

    public function confirmPhoneChange(string $identifier, string $newPhone, string $otp): array
    {
        return $this->internalChangeRequest(
            '/api/v1/internal/confirm-phone-change',
            [
                'identifier' => $identifier,
                'new_phone' => $newPhone,
                'otp' => $otp,
            ],
            'Hub Auth phone change confirmation failed.',
        );
    }

    public function updateProfile(
        string $uuid,
        array $fields,
        ?string $verificationToken = null,
    ): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            Log::error('Hub Auth profile update is not configured: internal secret is missing.');

            return [
                'success' => false,
                'status' => 500,
                'message' => 'Konfigurasi secret internal Hub Auth belum diatur.',
            ];
        }

        $payload = $this->normalizeProfileFields($fields);
        $payload = array_intersect_key($payload, array_flip([
            'name',
            'date_of_birth',
            'gender',
            'marital_status',
        ]));
        $payload['user_uuid'] = $uuid;

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Internal-Secret' => $secret,
                ])
                ->post($this->endpoint('/api/v1/internal/update-profile'), $payload);

            $responseBody = $response->json();
            if ($response->successful() && (! is_array($responseBody) || ($responseBody['success'] ?? true) !== false)) {
                Log::info('Hub Auth profile update response.', [
                    'status' => $response->status(),
                    'submitted_fields' => array_keys($payload),
                    'response_body' => $this->sanitizeProfileUpdateLogValue(
                        $responseBody ?? $response->body(),
                    ),
                ]);

                if ($verificationToken !== null) {
                    $verification = $this->getProfile($verificationToken);
                    if (! $verification['success']) {
                        return [
                            'success' => false,
                            'status' => $verification['status'] === 401
                                ? 401
                                : 502,
                            'message' => 'Hub Auth menerima update, tetapi profil terbaru tidak dapat diverifikasi.',
                        ];
                    }

                    $verifiedProfile = $this->flattenProfileData($verification['data']);
                    $mismatchedFields = [];
                    foreach ($payload as $key => $expectedValue) {
                        if ($key === 'user_uuid') {
                            continue;
                        }
                        if (
                            ! array_key_exists($key, $verifiedProfile)
                            || $this->normalizeComparableProfileValue($key, $verifiedProfile[$key])
                                !== $this->normalizeComparableProfileValue($key, $expectedValue)
                        ) {
                            $mismatchedFields[] = $key;
                        }
                    }

                    if ($mismatchedFields !== []) {
                        Log::error('Hub Auth profile update was not reflected by profile read.', [
                            'status' => 502,
                            'mismatched_fields' => $mismatchedFields,
                            'response_body' => $this->sanitizeProfileUpdateLogValue(
                                $verification['data'],
                            ),
                        ]);

                        return [
                            'success' => false,
                            'status' => 502,
                            'message' => 'Hub Auth tidak mengonfirmasi pembaruan field: '
                                .implode(', ', $mismatchedFields).'.',
                        ];
                    }
                }

                return [
                    'success' => true,
                    'data' => is_array($responseBody)
                        ? ($responseBody['data'] ?? null)
                        : null,
                ];
            }

            $message = is_array($responseBody) && isset($responseBody['message'])
                ? (string) $responseBody['message']
                : 'Layanan autentikasi terpusat sedang tidak tersedia';
            $status = $response->status();
            if ($status < 400 || $status > 499) {
                $status = 502;
            }
            Log::error('Hub Auth profile update failed.', [
                'status' => $response->status(),
                'submitted_fields' => array_keys($payload),
                'response_body' => $this->sanitizeProfileUpdateLogValue(
                    $responseBody ?? $response->body(),
                ),
            ]);

            $result = [
                'success' => false,
                'status' => $status,
                'message' => $message,
            ];
            if (is_array($responseBody) && isset($responseBody['errors'])) {
                $result['errors'] = $responseBody['errors'];
            }

            return $result;
        } catch (Throwable $exception) {
            Log::error('Hub Auth profile update exception.', [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'status' => 502,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function normalizeProfileFields(array $fields): array
    {
        if (array_key_exists('gender', $fields) && $fields['gender'] !== null) {
            $normalized = $this->normalizeProfileOption($fields['gender']);
            $fields['gender'] = match ($normalized) {
                'male', 'laki', 'lakilaki', 'pria' => 'male',
                'female', 'perempuan', 'wanita' => 'female',
                default => $fields['gender'],
            };
        }

        if (array_key_exists('marital_status', $fields) && $fields['marital_status'] !== null) {
            $normalized = $this->normalizeProfileOption($fields['marital_status']);
            $fields['marital_status'] = match ($normalized) {
                'single', 'belummenikah', 'belummenikahbelumpernahmenikah' => 'single',
                'married', 'sudahmenikah', 'menikah', 'kawin' => 'married',
                'divorced', 'cerai', 'bercerai' => 'divorced',
                'widowed', 'ceraimati', 'janda', 'duda' => 'widowed',
                default => $fields['marital_status'],
            };
        }

        if (array_key_exists('date_of_birth', $fields) && $fields['date_of_birth'] !== null) {
            $fields['date_of_birth'] = $this->normalizeDateOfBirth($fields['date_of_birth']);
        }

        return $fields;
    }

    private function flattenProfileData(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $profile = [];
        foreach (['data', 'user', 'profile', 'customer', 'customer_profile'] as $key) {
            if (isset($value[$key]) && is_array($value[$key])) {
                $profile = array_merge($profile, $this->flattenProfileData($value[$key]));
            }
        }

        foreach ($value as $key => $item) {
            if (! in_array($key, ['data', 'user', 'profile', 'customer', 'customer_profile'], true)) {
                $profile[$key] = $item;
            }
        }

        return $profile;
    }

    private function normalizeComparableProfileValue(string $key, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($key === 'date_of_birth') {
            return $this->normalizeDateOfBirth($value);
        }

        if ($key === 'gender' || $key === 'marital_status') {
            return $this->normalizeProfileFields([$key => $value])[$key];
        }

        return $value;
    }

    private function normalizeProfileOption(mixed $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $value))) ?? '';
    }

    private function normalizeDateOfBirth(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if (
                $date !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $date->format(substr($format, 1)) === $value
            ) {
                return $date->format('Y-m-d');
            }
        }

        return $value;
    }

    private function sanitizeProfileUpdateLogValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                if (preg_match('/token|secret|password|authorization|email|phone|uuid|name/i', (string) $key)) {
                    $sanitized[$key] = '[REDACTED]';
                } else {
                    $sanitized[$key] = $this->sanitizeProfileUpdateLogValue($item);
                }
            }

            return $sanitized;
        }

        if (is_string($value) && strlen($value) > 4000) {
            return substr($value, 0, 4000).'...[truncated]';
        }

        return $value;
    }

    public function updateAvatar(string $uuid, \Illuminate\Http\UploadedFile $file): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Internal-Secret' => (string) config('services.hub_auth.internal_secret'),
                ])
                ->attach('photo', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post($this->endpoint('/api/v1/internal/update-avatar'), [
                    'user_uuid' => $uuid,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json('data'),
                ];
            }

            $message = $response->json('message') ?? 'Layanan autentikasi terpusat sedang tidak tersedia';
            $this->logFailure('Hub Auth avatar update failed.', $response->status(), $message);

            return [
                'success' => false,
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            Log::error('Hub Auth avatar update exception.', [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    private function internalChangeRequest(string $path, array $data, string $failureMessage): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Internal-Secret' => (string) config('services.hub_auth.internal_secret'),
                ])
                ->post($this->endpoint($path), $data);

            if ($response->successful()) {
                $result = [
                    'success' => true,
                    'message' => $response->json('message'),
                ];
                $uuid = $response->json('data.user_uuid') ?? $response->json('data.uuid');
                if ($uuid !== null) {
                    $result['uuid'] = $uuid;
                }

                return $result;
            }

            $message = $response->json('message') ?? 'Layanan autentikasi terpusat sedang tidak tersedia';
            $this->logFailure($failureMessage, $response->status(), $message);

            return [
                'success' => false,
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            Log::error($failureMessage, [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) config('services.hub_auth.base_url'), '/').$path;
    }

    private function logFailure(string $message, int $status, mixed $responseMessage): void
    {
        Log::error($message, [
            'status' => $status,
            'response_message' => $responseMessage,
        ]);
    }
}