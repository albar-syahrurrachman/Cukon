<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use App\Services\AuthService;
use App\Services\HubAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly HubAuthService $hubAuthService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (is_string($user->uuid) && trim($user->uuid) !== '') {
            $cacheKey = 'hub-profile-sync:'.$user->id;
            try {
                $cacheAllowsSync = Cache::add($cacheKey, true, now()->addSeconds(20));
                $shouldSync = (string) $request->query('refresh') === '1'
                    || $cacheAllowsSync;
                if ($shouldSync) {
                    $this->hubAuthService->syncLocalUser($user);
                }
            } catch (\Throwable $exception) {
                Log::warning('Hub Auth profile sync failed; serving local profile.', [
                    'user_id' => $user->id,
                    'exception' => $exception,
                ]);
            }
        }
        $user->load('customerProfile');

        $loyaltyTransactions = LoyaltyTransaction::where('customer_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'date_of_birth' => $user->date_of_birth?->toDateString(),
                'gender' => $user->gender,
                'marital_status' => $user->marital_status,
                'role' => $user->role,
                'status' => $user->status,
                'photo_url' => $user->photo_url,
                'loyalty_points' => $user->customerProfile?->loyalty_points ?? 0,
                'loyalty_transactions' => $loyaltyTransactions,
            ],
        ]);
    }

    public function getDevices(Request $request): JsonResponse
    {
        $currentTokenId = $request->user()->currentAccessToken()?->id;
        $request->user()->tokens()
            ->where('id', '!=', $currentTokenId)
            ->whereIn('name', ['default', 'Perangkat Mobile'])
            ->delete();

        $tokens = $request->user()->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get();

        $uniqueTokens = [];
        foreach ($tokens as $token) {
            $deviceName = $token->name ?: 'Perangkat Mobile';
            $existingToken = $uniqueTokens[$deviceName] ?? null;

            if ($existingToken === null) {
                $uniqueTokens[$deviceName] = $token;

                continue;
            }

            if (
                $token->id === $currentTokenId
                && $existingToken->id !== $currentTokenId
            ) {
                $existingToken->delete();
                $uniqueTokens[$deviceName] = $token;

                continue;
            }

            if ($token->id !== $currentTokenId) {
                $token->delete();
            }
        }

        $devices = collect(array_values($uniqueTokens))
            ->map(fn ($token) => [
                'id' => $token->id,
                'device_name' => $token->name ?: 'Perangkat Mobile',
                'is_current' => $token->id === $currentTokenId,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $devices,
        ]);
    }

    public function revokeDevice(Request $request, int $id): JsonResponse
    {
        $currentTokenId = $request->user()->currentAccessToken()?->id;
        if ($id === $currentTokenId) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengeluarkan perangkat ini dari daftar. Gunakan tombol keluar akun.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $deleted = $request->user()->tokens()->where('id', $id)->delete();
        if ($deleted === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'message' => 'Perangkat berhasil dikeluarkan.',
        ]);
    }

    public function updateFromHubAuth(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'Token Hub Auth tidak ditemukan.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $hubProfile = $this->hubAuthService->getProfile($token);
        if (! $hubProfile['success']) {
            $status = $hubProfile['status'] === Response::HTTP_UNAUTHORIZED
                || $hubProfile['status'] === Response::HTTP_FORBIDDEN
                ? Response::HTTP_UNAUTHORIZED
                : Response::HTTP_BAD_GATEWAY;

            return response()->json([
                'success' => false,
                'message' => $status === Response::HTTP_UNAUTHORIZED
                    ? 'Sesi Hub Auth tidak valid atau telah berakhir.'
                    : 'Layanan autentikasi terpusat sedang tidak tersedia.',
            ], $status);
        }

        $profile = $hubProfile['data'];
        if (! is_array($profile)) {
            return response()->json([
                'success' => false,
                'message' => 'Format profil Hub Auth tidak valid.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        $userUuid = null;
        foreach ([
            $profile,
            $profile['user'] ?? null,
            $profile['profile'] ?? null,
            $profile['customer'] ?? null,
            $profile['customer_profile'] ?? null,
        ] as $identity) {
            if (! is_array($identity)) {
                continue;
            }

            $candidate = $identity['uuid'] ?? $identity['user_uuid'] ?? null;
            if (is_string($candidate) && trim($candidate) !== '') {
                $userUuid = $candidate;
                break;
            }
        }

        if (! is_string($userUuid) || trim($userUuid) === '') {
            return response()->json([
                'success' => false,
                'message' => 'UUID pengguna tidak ditemukan di profil Hub Auth.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        $request->merge($this->hubAuthService->normalizeProfileFields(
            $request->only(['date_of_birth', 'gender', 'marital_status']),
        ));
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'date_of_birth' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['sometimes', 'nullable', 'in:male,female'],
            'marital_status' => ['sometimes', 'nullable', 'in:single,married,divorced,widowed'],
            'photo' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ]);
        $profileFields = array_intersect_key($validated, array_flip([
            'name',
            'date_of_birth',
            'gender',
            'marital_status',
        ]));

        $profileData = null;
        if ($profileFields !== []) {
            $result = $this->hubAuthService->updateProfile(
                $userUuid,
                $profileFields,
                $token,
            );
            if (! $result['success']) {
                $body = [
                    'success' => false,
                    'message' => $result['message'],
                ];
                if (isset($result['errors'])) {
                    $body['errors'] = $result['errors'];
                }

                return response()->json($body, $result['status'] ?? Response::HTTP_BAD_GATEWAY);
            }
            $profileData = $result['data'] ?? $profileFields;
        }

        $localUser = User::where('uuid', $userUuid)->first();
        if ($localUser !== null && $profileFields !== []) {
            $localUser->fill($profileFields);
            if (array_key_exists('name', $profileFields)) {
                $localUser->name = $profileData['name'] ?? $profileFields['name'];
            }
            $localUser->save();
        }

        $avatarData = null;
        if ($request->hasFile('photo')) {
            $avatarResult = $this->hubAuthService->updateAvatar(
                $userUuid,
                $request->file('photo'),
            );
            if (! $avatarResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $avatarResult['message'],
                ], $avatarResult['status'] ?? Response::HTTP_BAD_GATEWAY);
            }

            $avatarData = $avatarResult['data'] ?? [];
            $photoUrl = $avatarData['profile_photo_url']
                ?? $avatarData['avatar']
                ?? $avatarData['avatar_url']
                ?? $avatarData['photo_url']
                ?? null;
            if ($localUser !== null && is_string($photoUrl)) {
                $localUser->photo_url = $photoUrl;
                $localUser->save();
            }
            if (is_string($photoUrl)) {
                $avatarData['photo_url'] = $photoUrl;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $avatarData !== null
                ? 'Foto profil berhasil diperbarui.'
                : 'Profil berhasil diperbarui.',
            'data' => $avatarData ?? ($profileData ?? $profileFields),
        ]);
    }

    public function changePasswordViaHubAuth(Request $request): JsonResponse
    {
        $sanctumUser = $request->user('sanctum');
        $user = $sanctumUser ?? auth('sanctum')->user();
        $identifier = null;
        if (is_string($user?->uuid) && trim($user->uuid) !== '') {
            try {
                $hubProfile = $this->hubAuthService->getProfileByUuid($user->uuid);
                if (($hubProfile['success'] ?? false) && is_array($hubProfile['data'] ?? null)) {
                    $hubEmail = $hubProfile['data']['email'] ?? null;
                    $hubPhone = $hubProfile['data']['phone'] ?? null;
                    if (is_string($hubEmail) && trim($hubEmail) !== '') {
                        $identifier = trim($hubEmail);
                    } elseif (is_string($hubPhone) && trim($hubPhone) !== '') {
                        $identifier = trim($hubPhone);
                    }
                }
            } catch (\Throwable $exception) {
                Log::warning('Hub Auth profile lookup failed before password change; using local identifier.', [
                    'user_id' => $user->id,
                    'exception' => $exception,
                ]);
            }
        }
        if ($identifier === null) {
            foreach ([
                $user?->email,
                $user?->phone,
                $request->input('identifier'),
                $request->input('email'),
                $request->input('phone'),
            ] as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    $identifier = trim($candidate);
                    break;
                }
            }
        }
        $bearerToken = $sanctumUser === null ? $request->bearerToken() : null;
        if ($identifier === null) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau nomor telepon akun tidak ditemukan.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validated['old_password'] === $validated['new_password']) {
            return response()->json([
                'success' => false,
                'message' => 'Password baru tidak boleh sama dengan password lama.',
            ], 422);
        }

        $passwordPayload = [
            'identifier' => $identifier,
            'old_password' => $validated['old_password'],
            'new_password' => $validated['new_password'],
            'new_password_confirmation' => $request->input('new_password_confirmation'),
        ];

        try {
            $result = $this->hubAuthService->changePassword(
                $identifier,
                $passwordPayload,
                $bearerToken,
            );
        } catch (\Throwable $exception) {
            Log::error('Customer password proxy failed unexpectedly.', [
                'user_id' => $user?->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan autentikasi. Silakan coba lagi.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        if (! ($result['success'] ?? false)) {
            Log::error('Customer password proxy request failed.', [
                'user_id' => $user?->id,
                'upstream_status' => $result['status'] ?? null,
                'upstream_message' => $result['message'] ?? null,
            ]);
            $body = [
                'success' => false,
                'message' => $result['message'] ?? 'Gagal memperbarui kata sandi melalui Hub Auth.',
            ];
            if (isset($result['errors'])) {
                $body['errors'] = $result['errors'];
            }

            $status = in_array($result['status'] ?? null, [400, 422], true)
                ? $result['status']
                : Response::HTTP_BAD_GATEWAY;

            return response()->json($body, $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ], Response::HTTP_OK);
    }

    public function update(Request $request): JsonResponse
    {
        $request->merge($this->hubAuthService->normalizeProfileFields(
            $request->only(['date_of_birth', 'gender', 'marital_status']),
        ));
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'date_of_birth' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['sometimes', 'nullable', 'in:male,female'],
            'marital_status' => ['sometimes', 'nullable', 'in:single,married,divorced,widowed'],
            'photo' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ]);

        $user = $request->user();
        $profileFields = array_intersect_key($validated, array_flip([
            'name',
            'date_of_birth',
            'gender',
            'marital_status',
        ]));

        if (! empty($user->uuid)) {
            if ($profileFields !== []) {
                $result = $this->hubAuthService->updateProfile($user->uuid, $profileFields);

                if (! $result['success']) {
                    $body = [
                        'success' => false,
                        'message' => $result['message'],
                    ];
                    if (isset($result['errors'])) {
                        $body['errors'] = $result['errors'];
                    }

                    return response()->json(
                        $body,
                        $result['status'] ?? Response::HTTP_BAD_GATEWAY,
                    );
                }

                $user->fill($profileFields);
                if (array_key_exists('name', $profileFields)) {
                    $user->name = $result['data']['name'] ?? $profileFields['name'];
                }
                $user->save();
            }

            if ($request->hasFile('photo')) {
                $result = $this->hubAuthService->updateAvatarInternally(
                    $user->uuid,
                    $request->file('photo'),
                );

                if (! $result['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => $result['message'],
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }

                $user->photo_url = $result['data']['avatar'];
                $user->save();
            }
        } else {
            $user->fill($profileFields);
            if ($request->hasFile('photo')) {
                try {
                    $storedPhotoPath = $request->file('photo')->store(
                        'profile-photos',
                        'public',
                    );
                    Log::info('Profile photo store result.', [
                        'result' => $storedPhotoPath,
                        'result_type' => get_debug_type($storedPhotoPath),
                    ]);
                    $validated['photo_url'] = $storedPhotoPath;
                    $user->photo_url = $storedPhotoPath;
                } catch (\Throwable $exception) {
                    Log::error('Profile photo store threw an exception.', [
                        'exception_class' => get_class($exception),
                        'exception_message' => $exception->getMessage(),
                    ]);
                    throw $exception;
                }
                unset($validated['photo']);
            }

            Log::info('Profile update validated input after photo storage.', [
                'validated' => $this->profileUpdateLogValues($validated),
            ]);

            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->profileData($user->fresh()),
        ]);
    }

    private function profileUpdateLogValues(array $validated): array
    {
        if (isset($validated['photo']) && $validated['photo'] instanceof \Illuminate\Http\UploadedFile) {
            $photo = $validated['photo'];
            $validated['photo'] = [
                'original_name' => $photo->getClientOriginalName(),
                'client_mime_type' => $photo->getClientMimeType(),
                'size' => $photo->getSize(),
            ];
        }

        return $validated;
    }

    public function requestEmailChange(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'password' => ['required', 'string'],
        ]);

        if (! empty($user->uuid)) {
            $result = $this->hubAuthService->requestEmailChange(
                $user->email,
                $validated['password'],
                $validated['email'],
                $user->uuid,
            );

            if (! $result['success']) {
                $status = $result['status'] ?? Response::HTTP_UNPROCESSABLE_ENTITY;
                if (in_array($status, [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN], true)) {
                    $status = Response::HTTP_UNPROCESSABLE_ENTITY;
                }

                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], $status);
            }

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP telah dikirim ke email baru',
            ]);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update(['email' => $validated['email']]);

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui.',
            'data' => $this->profileData($user->fresh()),
        ]);
    }

    public function confirmEmailChange(Request $request): JsonResponse
    {
        $user = $request->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada proses ganti email yang perlu dikonfirmasi',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);
        $result = $this->hubAuthService->confirmEmailChange(
            $user->email,
            $validated['email'],
            $validated['otp'],
            $user->uuid,
        );

        if (! $result['success']) {
            $status = $result['status'] ?? Response::HTTP_UNPROCESSABLE_ENTITY;
            if (in_array($status, [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN], true)) {
                $status = Response::HTTP_UNPROCESSABLE_ENTITY;
            }

            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $status);
        }

        $user->update(['email' => $validated['email']]);

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui.',
            'data' => $this->profileData($user->fresh()),
        ]);
    }

    public function requestPhoneChange(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:50', 'unique:users,phone,'.$user->id],
            'password' => ['required', 'string'],
        ]);

        if (! empty($user->uuid)) {
            $result = $this->hubAuthService->requestPhoneChange(
                $user->phone ?: $user->email,
                $validated['password'],
                $validated['phone'],
                $user->uuid,
            );

            if (! $result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP telah dikirim ke nomor HP baru',
            ]);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update(['phone' => $validated['phone']]);

        return response()->json([
            'success' => true,
            'message' => 'Nomor HP berhasil diperbarui.',
            'data' => $this->profileData($user->fresh()),
        ]);
    }

    public function confirmPhoneChange(Request $request): JsonResponse
    {
        $user = $request->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada proses ganti nomor HP yang perlu dikonfirmasi',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:50'],
            'otp' => ['required', 'string', 'size:6'],
        ]);
        $result = $this->hubAuthService->confirmPhoneChange(
            $user->phone ?: $user->email,
            $validated['phone'],
            $validated['otp'],
            $user->uuid,
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update(['phone' => $validated['phone']]);

        return response()->json([
            'success' => true,
            'message' => 'Nomor HP berhasil diperbarui.',
            'data' => $this->profileData($user->fresh()),
        ]);
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);
        $user = $request->user();

        if ($user->uuid) {
            $result = $this->hubAuthService->deleteAccount($user->uuid, $validated['password']);

            if (! $result['success']) {
                $status = $result['status'] ?? Response::HTTP_UNPROCESSABLE_ENTITY;
                if (in_array($status, [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN], true)) {
                    $status = Response::HTTP_UNPROCESSABLE_ENTITY;
                }

                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], $status);
            }
        } elseif (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi yang Anda masukkan salah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->tokens()->delete();
        if ($user->customerProfile) {
            $user->customerProfile->delete();
        }
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun CUKON Anda telah berhasil dihapus secara permanen.',
        ]);
    }

    public function logoutAll(AuthService $authService): JsonResponse
    {
        $authService->logoutAll(auth()->user());

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Berhasil keluar dari semua perangkat.',
        ]);
    }

    private function profileData(User $user): array
    {
        return $user->only([
            'id',
            'name',
            'email',
            'phone',
            'date_of_birth',
            'gender',
            'marital_status',
            'role',
            'status',
            'photo_url',
        ]);
    }
}
