<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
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
                $profile = $response->json('data');
                if (is_array($profile)) {
                    $photoUrl = $this->extractProfilePhotoUrl($profile);
                    if ($photoUrl !== null) {
                        $profile['photo_url'] = $photoUrl;
                    }
                }

                return [
                    'success' => true,
                    'data' => $profile,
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

    public function getProfileByUuid(string $uuid): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            $this->logFailure(
                'Hub Auth internal profile lookup is not configured.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'Internal secret is missing.',
            );

            return [
                'success' => false,
                'status' => Response::HTTP_INTERNAL_SERVER_ERROR,
                'message' => 'Konfigurasi secret internal Hub Auth belum diatur.',
            ];
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Internal-Secret' => $secret,
                ])
                ->get($this->endpoint('/api/v1/internal/users/'.rawurlencode($uuid)));

            if ($response->successful() && is_array($response->json('data'))) {
                return [
                    'success' => true,
                    'data' => $response->json('data'),
                ];
            }

            $message = $response->json('message') ?? 'Hub Auth profile lookup failed.';
            $this->logFailure(
                'Hub Auth internal profile lookup failed.',
                $response->status(),
                $message,
            );

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            $this->logFailure(
                'Hub Auth internal profile lookup exception.',
                0,
                $exception->getMessage(),
            );

            return [
                'success' => false,
                'status' => 0,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function syncLocalUser(User $user, ?array $payload = null): bool
    {
        if (! is_string($user->uuid) || trim($user->uuid) === '') {
            return false;
        }

        if ($payload === null) {
            $profileResult = $this->getProfileByUuid($user->uuid);
            if (! ($profileResult['success'] ?? false) || ! is_array($profileResult['data'] ?? null)) {
                return false;
            }
            $payload = $profileResult['data'];
        }

        $attributes = [];
        foreach (['name', 'email', 'phone'] as $field) {
            $value = $payload[$field] ?? null;
            if (! is_string($value) || trim($value) === '') {
                continue;
            }
            $value = trim($value);

            if (in_array($field, ['email', 'phone'], true)) {
                $conflictingUser = User::query()
                    ->where($field, $value)
                    ->where('id', '!=', $user->id)
                    ->first(['id']);
                if ($conflictingUser !== null) {
                    Log::warning('Hub Auth profile sync skipped a conflicting unique field.', [
                        'user_id' => $user->id,
                        'conflicting_user_id' => $conflictingUser->id,
                        'field' => $field,
                    ]);
                    continue;
                }
            }

            $attributes[$field] = $value;
        }

        // Never overwrite a barber's locally uploaded photo from Hub Auth sync
        $avatar = $payload['avatar'] ?? null;
        if ($user->role !== 'barber' && is_string($avatar) && trim($avatar) !== '' && mb_strlen(trim($avatar)) <= 255) {
            $attributes['photo_url'] = trim($avatar);
        }

        $fieldsToNormalize = [];
        foreach ([
            'date_of_birth' => ['date_of_birth', 'tanggal_lahir'],
            'gender' => ['gender', 'jenis_kelamin'],
            'marital_status' => ['marital_status', 'status_pernikahan'],
        ] as $field => $aliases) {
            foreach ($aliases as $alias) {
                if (isset($payload[$alias]) && is_string($payload[$alias])) {
                    $fieldsToNormalize[$field] = $payload[$alias];
                    break;
                }
            }
        }
        $normalizedFields = $this->normalizeProfileFields($fieldsToNormalize);

        $dateOfBirth = $normalizedFields['date_of_birth'] ?? null;
        if (is_string($dateOfBirth) && $this->isValidProfileDate($dateOfBirth)) {
            $attributes['date_of_birth'] = $dateOfBirth;
        }

        $gender = $normalizedFields['gender'] ?? null;
        if (in_array($gender, ['male', 'female'], true)) {
            $attributes['gender'] = $gender;
        }

        $maritalStatus = $normalizedFields['marital_status'] ?? null;
        if (in_array($maritalStatus, ['single', 'married', 'divorced', 'widowed'], true)) {
            $attributes['marital_status'] = $maritalStatus;
        }

        if ($attributes === []) {
            return true;
        }

        $user->fill($attributes);
        if ($user->isDirty()) {
            $user->save();
        }

        return true;
    }

    private function isValidProfileDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    public function changePassword(
        ?string $emailOrPhone,
        array $payload,
        ?string $bearerToken = null,
    ): array {
        $identifier = $payload['identifier'] ?? null;
        if (! is_string($identifier) || trim($identifier) === '') {
            $identifier = $emailOrPhone;
        }
        if (! is_string($identifier) || trim($identifier) === '') {
            return [
                'success' => false,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'Identifier wajib diisi untuk mengubah kata sandi di Hub Auth.',
            ];
        }
        $payload['identifier'] = trim($identifier);

        $temporaryToken = null;
        try {
            if (is_string($bearerToken) && $bearerToken !== '') {
                $directResult = $this->sendPasswordChange($bearerToken, $payload);
                if (($directResult['success'] ?? false)
                    || ($directResult['status'] ?? null) !== Response::HTTP_UNAUTHORIZED) {
                    return $directResult;
                }
            }

            $loginResult = $this->login($payload['identifier'], $payload['old_password']);
            $temporaryToken = is_array($loginResult['data'] ?? null)
                ? ($loginResult['data']['token'] ?? null)
                : null;
            if (! ($loginResult['success'] ?? false)
                || ! is_string($temporaryToken)
                || $temporaryToken === '') {
                if (($loginResult['reason'] ?? null) === 'invalid_credentials') {
                    return [
                        'success' => false,
                        'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                        'message' => $loginResult['message'] ?? 'Kata sandi lama tidak sesuai.',
                    ];
                }

                $loginStatus = $loginResult['status'] ?? null;
                $status = in_array($loginStatus, [400, 422], true)
                    ? $loginStatus
                    : Response::HTTP_BAD_GATEWAY;
                Log::error('Hub Auth login failed before password update.', [
                    'url' => $this->endpoint('/api/v1/login'),
                    'upstream_status' => $loginStatus,
                    'upstream_message' => $loginResult['message'] ?? null,
                ]);

                return [
                    'success' => false,
                    'status' => $status,
                    'message' => $loginResult['message'] ?? 'Gagal mengautentikasi ke layanan Hub Auth.',
                ];
            }

            $result = $this->sendPasswordChange($temporaryToken, $payload);
            if (($result['status'] ?? null) === Response::HTTP_UNAUTHORIZED) {
                return [
                    'success' => false,
                    'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                    'message' => $result['message'] ?? 'Hub Auth menolak autentikasi untuk perubahan kata sandi.',
                ];
            }

            return $result;
        } catch (Throwable $exception) {
            Log::error('Hub Auth password update exception.', [
                'url' => $this->endpoint('/api/v1/change-password'),
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'status' => 502,
                'message' => 'Gagal menghubungi layanan Hub Auth saat mengubah kata sandi.',
            ];
        } finally {
            if (is_string($temporaryToken) && $temporaryToken !== '') {
                $this->revokeToken($temporaryToken);
            }
        }
    }

    private function sendPasswordChange(string $token, array $payload): array
    {
        try {
            $url = $this->endpoint('/api/v1/change-password');
            $response = Http::timeout(10)
                ->withToken($token)
                ->post($url, $payload);

            $responseData = $response->json();
            if ($response->successful()
                && (! is_array($responseData) || ($responseData['success'] ?? true) !== false)) {
                return [
                    'success' => true,
                    'message' => is_array($responseData)
                        ? ($responseData['message'] ?? 'Kata sandi berhasil diperbarui.')
                        : 'Kata sandi berhasil diperbarui.',
                ];
            }

            $upstreamStatus = $response->status();
            if ($upstreamStatus === Response::HTTP_NOT_FOUND) {
                $status = Response::HTTP_BAD_GATEWAY;
                $message = 'Endpoint perubahan kata sandi Hub Auth tidak ditemukan. Pastikan route POST /api/v1/change-password tersedia dan konfigurasi HUB_AUTH_BASE_URL hanya berisi base URL.';
            } else {
                $status = in_array($upstreamStatus, [400, 422], true)
                    ? $upstreamStatus
                    : ($upstreamStatus === Response::HTTP_UNAUTHORIZED
                        ? Response::HTTP_UNAUTHORIZED
                        : Response::HTTP_BAD_GATEWAY);
                $message = is_array($responseData)
                    ? ($responseData['message'] ?? 'Hub Auth menolak permintaan perubahan kata sandi.')
                    : 'Hub Auth mengembalikan respons yang tidak valid saat mengubah kata sandi.';
            }

            Log::error('Hub Auth password change request failed.', [
                'url' => $url,
                'upstream_status' => $upstreamStatus,
                'upstream_message' => $upstreamStatus === Response::HTTP_NOT_FOUND
                    ? 'Endpoint tidak ditemukan.'
                    : $message,
                'upstream_errors' => is_array($responseData)
                    ? ($responseData['errors'] ?? null)
                    : null,
            ]);

            $result = [
                'success' => false,
                'status' => $status,
                'message' => $message,
            ];
            if (is_array($responseData) && isset($responseData['errors'])) {
                $result['errors'] = $responseData['errors'];
            }

            return $result;
        } catch (Throwable $exception) {
            Log::error('Hub Auth password change HTTP request failed.', [
                'url' => $this->endpoint('/api/v1/change-password'),
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'status' => Response::HTTP_BAD_GATEWAY,
                'message' => 'Gagal menghubungi layanan Hub Auth saat mengubah kata sandi.',
            ];
        }
    }

    public function revokeToken(?string $token): void
    {
        if ($token === null || $token === '') {
            return;
        }

        try {
            $response = Http::timeout(10)
                ->withToken($token)
                ->post($this->endpoint('/api/v1/logout'));

            if (! $response->successful()) {
                Log::warning('Temporary Hub Auth token could not be revoked.', [
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('Temporary Hub Auth token revocation failed.', [
                'exception' => $exception,
            ]);
        }
    }

    private function extractProfilePhotoUrl(array $profile): ?string
    {
        foreach (['profile_photo_url', 'avatar', 'avatar_url', 'photo_url'] as $key) {
            $value = $profile[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        foreach (['data', 'user', 'profile', 'customer', 'customer_profile', 'user_data'] as $key) {
            if (is_array($profile[$key] ?? null)) {
                $photoUrl = $this->extractProfilePhotoUrl($profile[$key]);
                if ($photoUrl !== null) {
                    return $photoUrl;
                }
            }
        }

        return null;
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

            if ($response->status() === 404) {
                $message = $response->json('message') ?? 'Email atau nomor HP belum terdaftar.';

                return [
                    'success' => false,
                    'reason' => 'user_not_found',
                    'status' => 404,
                    'message' => $message,
                ];
            }

            if ($response->status() === 401) {
                $message = $response->json('message') ?? 'Email/No HP atau password salah.';
                Log::error('Hub Auth login rejected password change credentials.', [
                    'url' => $this->endpoint('/api/v1/login'),
                    'upstream_status' => $response->status(),
                    'upstream_message' => $message,
                ]);

                return [
                    'success' => false,
                    'reason' => 'invalid_credentials',
                    'status' => 401,
                    'message' => $message,
                ];
            }

            $message = $response->json('message')
                ?? 'Hub Auth gagal memproses autentikasi untuk perubahan kata sandi.';
            Log::error('Hub Auth login failed.', [
                'url' => $this->endpoint('/api/v1/login'),
                'upstream_status' => $response->status(),
                'upstream_message' => $message,
                'upstream_errors' => $response->json('errors'),
            ]);

            return [
                'success' => false,
                'reason' => 'service_unavailable',
                'status' => $response->status(),
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            Log::error('Hub Auth login exception.', [
                'url' => $this->endpoint('/api/v1/login'),
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'reason' => 'service_unavailable',
                'status' => 0,
                'message' => 'Gagal menghubungi Hub Auth saat autentikasi.',
            ];
        }

        return [
            'success' => false,
            'reason' => 'service_unavailable',
            'status' => 502,
            'message' => 'Hub Auth gagal memproses autentikasi.',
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

    public function requestEmailChange(
        string $identifier,
        string $password,
        string $newEmail,
        ?string $userUuid = null,
    ): array
    {
        $payload = [
            'identifier' => $identifier,
            'password' => $password,
            'new_email' => $newEmail,
        ];
        if ($userUuid !== null && trim($userUuid) !== '') {
            $payload['user_uuid'] = $userUuid;
        }

        return $this->internalChangeRequest(
            '/api/v1/internal/request-email-change',
            $payload,
            'Hub Auth email change request failed.',
        );
    }

    public function confirmEmailChange(
        string $identifier,
        string $newEmail,
        string $otp,
        ?string $userUuid = null,
    ): array
    {
        $payload = [
            'identifier' => $identifier,
            'new_email' => $newEmail,
            'otp' => $otp,
        ];
        if ($userUuid !== null && trim($userUuid) !== '') {
            $payload['user_uuid'] = $userUuid;
        }

        return $this->internalChangeRequest(
            '/api/v1/internal/confirm-email-change',
            $payload,
            'Hub Auth email change confirmation failed.',
        );
    }

    public function requestPhoneChange(
        string $identifier,
        string $password,
        string $newPhone,
        ?string $userUuid = null,
    ): array
    {
        $payload = [
            'identifier' => $identifier,
            'password' => $password,
            'new_phone' => $newPhone,
        ];
        if ($userUuid !== null && trim($userUuid) !== '') {
            $payload['user_uuid'] = $userUuid;
        }

        return $this->internalChangeRequest(
            '/api/v1/internal/request-phone-change',
            $payload,
            'Hub Auth phone change request failed.',
        );
    }

    public function confirmPhoneChange(
        string $identifier,
        string $newPhone,
        string $otp,
        ?string $userUuid = null,
    ): array
    {
        $payload = [
            'identifier' => $identifier,
            'new_phone' => $newPhone,
            'otp' => $otp,
        ];
        if ($userUuid !== null && trim($userUuid) !== '') {
            $payload['user_uuid'] = $userUuid;
        }

        return $this->internalChangeRequest(
            '/api/v1/internal/confirm-phone-change',
            $payload,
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
            'email',
            'phone',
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
                'status' => $response->status(),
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

    public function updateAvatarInternally(string $uuid, \Illuminate\Http\UploadedFile $file): array
    {
        return $this->updateAvatar($uuid, $file);
    }

    public function deleteAccount(string $uuid, string $password): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->internalHeaders())
                ->post($this->endpoint('/api/v1/internal/delete-account'), [
                    'uuid' => $uuid,
                    'password' => $password,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Gagal menghapus akun di Hub Auth.',
            ];
        } catch (\Throwable $e) {
            Log::error('HubAuthService deleteAccount failed: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function logoutAll(string $uuid): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->internalHeaders())
                ->post($this->endpoint('/api/v1/internal/logout-all'), [
                    'uuid' => $uuid,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Gagal logout all di Hub Auth.',
            ];
        } catch (\Throwable $e) {
            Log::error('HubAuthService logoutAll failed: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function createSsoTicket(string $uuid): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->internalHeaders())
                ->post($this->endpoint('/api/v1/internal/sso/create-ticket'), [
                    'uuid' => $uuid,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'ticket' => $response->json('ticket'),
                'expires_in' => $response->json('expires_in', 120),
                'message' => $response->json('message') ?? 'Gagal membuat tiket SSO.',
            ];
        } catch (\Throwable $e) {
            Log::error('HubAuthService createSsoTicket failed: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function validateSsoTicket(string $ticket): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->internalHeaders())
                ->post($this->endpoint('/api/v1/internal/sso/validate-ticket'), [
                    'ticket' => $ticket,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'data' => $response->json(),
                'message' => $response->json('message') ?? 'Tiket SSO tidak valid atau sudah kedaluwarsa.',
            ];
        } catch (\Throwable $e) {
            Log::error('HubAuthService validateSsoTicket failed: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    private function internalChangeRequest(
        string $path,
        array $data,
        string $failureMessage,
    ): array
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
                'status' => $response->status(),
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            Log::error($failureMessage, [
                'exception' => $exception,
            ]);

            return [
                'success' => false,
                'status' => Response::HTTP_BAD_GATEWAY,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    private function internalHeaders(): array
    {
        return [
            'X-Internal-Secret' => (string) config('services.hub_auth.internal_secret'),
        ];
    }

    private function endpoint(string $path): string
    {
        $baseUrl = rtrim((string) config('services.hub_auth.base_url'), '/');
        if (str_ends_with($baseUrl, '/api/v1') && str_starts_with($path, '/api/v1/')) {
            $path = substr($path, strlen('/api/v1'));
        }

        return $baseUrl.$path;
    }

    private function logFailure(string $message, int $status, mixed $responseMessage): void
    {
        Log::error($message, [
            'status' => $status,
            'response_message' => $responseMessage,
        ]);
    }

    public function updateCustomerPassword(string $uuid, string $newPassword): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            Log::error('Hub Auth password update is not configured: internal secret is missing.');
            return [
                'success' => false,
                'message' => 'Konfigurasi secret internal Hub Auth belum diatur.',
            ];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-Internal-Secret' => $secret,
                ])
                ->post($this->endpoint('/api/v1/internal/update-password'), [
                    'user_uuid' => $uuid,
                    'password' => $newPassword,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => $response->json('message') ?? 'Password berhasil diperbarui di Hub Auth.',
                ];
            }

            return [
                'success' => false,
                'message' => $response->json('message') ?? 'Gagal memperbarui password di Hub Auth.',
            ];
        } catch (Throwable $e) {
            Log::error('updateCustomerPassword exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function registerCustomer(array $data): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (is_string($secret) && trim($secret) !== '') {
            try {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'X-Internal-Secret' => $secret,
                    ])
                    ->post($this->endpoint('/api/v1/internal/register-existing'), [
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'password_hash' => Hash::make($data['password']),
                        'app_code' => 'cukon',
                    ]);

                $userUuid = $response->json('user_uuid') ?? $response->json('data.user_uuid');
                if ($response->successful() && $userUuid) {
                    return [
                        'success' => true,
                        'uuid' => $userUuid,
                        'message' => $response->json('message') ?? 'Registrasi Hub Auth berhasil.',
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('register-existing via internal failed, falling back to standard register: ' . $e->getMessage());
            }
        }

        return $this->register($data);
    }

    public function getUserAddresses(string $uuid): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            return ['success' => false, 'message' => 'Internal secret missing', 'data' => []];
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-Internal-Secret' => $secret])
                ->get($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses'));

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json('data') ?? [],
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Failed to fetch addresses from Hub Auth',
                'data' => [],
            ];
        } catch (Throwable $e) {
            Log::warning('HubAuth getUserAddresses exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    public function syncUserAddress(string $uuid, array $addressData): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            return ['success' => false, 'message' => 'Internal secret missing'];
        }

        try {
            $payload = array_merge($addressData, [
                'source_app' => 'cukon',
            ]);

            $response = Http::timeout(5)
                ->withHeaders(['X-Internal-Secret' => $secret])
                ->post($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses'), $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json('data') ?? [],
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Failed to sync address to Hub Auth',
            ];
        } catch (Throwable $e) {
            Log::warning('HubAuth syncUserAddress exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteUserAddress(string $uuid, int $hubAddressId): array
    {
        $secret = config('services.hub_auth.internal_secret');
        if (! is_string($secret) || trim($secret) === '') {
            return ['success' => false, 'message' => 'Internal secret missing'];
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-Internal-Secret' => $secret])
                ->delete($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses/' . $hubAddressId));

            if ($response->successful()) {
                return ['success' => true];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Failed to delete address from Hub Auth',
            ];
        } catch (Throwable $e) {
            Log::warning('HubAuth deleteUserAddress exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
