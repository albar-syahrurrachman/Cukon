<?php

namespace App\Services;

use App\Contracts\WhatsAppProviderInterface;
use App\Http\Resources\UserResource;
use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly WhatsAppProviderInterface $whatsAppProvider,
        private readonly HubAuthService $hubAuthService,
    ) {}

    public function register(array $data): array
    {
        $hubResult = $this->hubAuthService->register([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);

        if (! $hubResult['success']) {
            if (! empty($hubResult['already_registered'])) {
                throw new \RuntimeException('Email atau nomor HP ini sudah terdaftar di ekosistem TROLIA, CUKON, DMOVE, atau BONCENGIN. Silakan login menggunakan akun yang sama.');
            }

            throw new \RuntimeException('Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti.');
        }

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'uuid' => $hubResult['uuid'],
            'role' => 'customer',
            'status' => 'active',
            'otp_verified_at' => now(),
        ]);

        CustomerProfile::create([
            'user_id' => $user->id,
            'loyalty_points' => 0,
        ]);

        return $this->tokenResponse($user);
    }

    public function verifyOtp(string $phone, string $code): array
    {
        $this->otpService->verify($phone, $code);
        $user = User::where('phone', $phone)->firstOrFail();
        $user->update(['otp_verified_at' => now()]);

        return $this->tokenResponse($user);
    }

    public function registerEmail(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'customer',
            'status' => 'active',
        ]);

        CustomerProfile::create([
            'user_id' => $user->id,
            'loyalty_points' => 0,
        ]);

        return $this->tokenResponse($user);
    }

    public function login(array $data): array
    {
        $identifier = ! empty($data['email']) ? $data['email'] : $data['phone'];
        $user = ! empty($data['email'])
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->first();

        if ($user && in_array($user->role, ['barber', 'admin'], true)) {
            if (! Hash::check($data['password'], $user->password)) {
                throw new \RuntimeException('Email/Phone atau password salah.');
            }
        } else {
            $hubResult = $this->hubAuthService->login($identifier, $data['password']);

            if (! $hubResult['success']) {
                if (($hubResult['reason'] ?? null) === 'user_not_found') {
                    throw new \RuntimeException($hubResult['message'] ?? 'Email atau nomor HP belum terdaftar. Silakan daftar terlebih dahulu.');
                }

                if (($hubResult['reason'] ?? null) === 'invalid_credentials') {
                    if ($user && $user->uuid) {
                        $profileCheck = $this->hubAuthService->getProfileByUuid($user->uuid);
                        if (($profileCheck['status'] ?? null) === Response::HTTP_NOT_FOUND) {
                            $user->tokens()->delete();
                            if ($user->customerProfile) {
                                $user->customerProfile->delete();
                            }
                            $user->delete();

                            throw new \RuntimeException('Akun tidak ditemukan atau telah dihapus.');
                        }
                    }

                    throw new \RuntimeException($hubResult['message'] ?? 'Kata sandi yang Anda masukkan salah.');
                }

                throw new \RuntimeException($hubResult['message'] ?? 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti.');
            }

            $temporaryHubToken = $hubResult['data']['token'] ?? null;
            $hubUser = $hubResult['data'];
            $hubUuid = $hubUser['user_uuid'] ?? null;
            $foundByHubUuid = false;
            if (! $user && $hubUuid) {
                $user = User::where('uuid', $hubUuid)->first();
                $foundByHubUuid = $user !== null;
            }

            if (! $user) {
                $user = User::create([
                    'uuid' => $hubUser['user_uuid'],
                    'name' => $hubUser['name'],
                    'email' => $hubUser['email'] ?? null,
                    'phone' => $hubUser['phone'] ?? null,
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'customer',
                    'status' => 'active',
                ]);

                CustomerProfile::create([
                    'user_id' => $user->id,
                    'loyalty_points' => 0,
                ]);
            } else {
                if ($foundByHubUuid) {
                    $user->email = $hubUser['email'] ?? $user->email;
                    $user->phone = $hubUser['phone'] ?? $user->phone;
                }

                if (! empty($hubUser['name'])) {
                    $user->name = $hubUser['name'];
                }
                if (! empty($hubUser['avatar']) && $user->role !== 'barber') {
                    $user->photo_url = $hubUser['avatar'];
                }

                $user->save();
            }

            if (! empty($temporaryHubToken) && is_string($temporaryHubToken)) {
                $this->hubAuthService->revokeToken($temporaryHubToken);
            }
        }

        // Reset flag jika sebelumnya ada sisa status must_change_password
        if ($user->must_change_password) {
            $user->update(['must_change_password' => false]);
        }

        $deviceName = $data['device_name'] ?? 'Perangkat Mobile';

        return $this->tokenResponse($user, $deviceName);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function logoutAll(User $user): void
    {
        if (! empty($user->uuid)) {
            $this->hubAuthService->logoutAll($user->uuid);
        }
        $user->tokens()->delete();
    }

    public function loginViaSsoTicket(string $ticket): array
    {
        $hubResult = $this->hubAuthService->validateSsoTicket($ticket);

        if (! $hubResult['success']) {
            throw new \RuntimeException($hubResult['message'] ?? 'Tiket SSO tidak valid atau sudah kedaluwarsa.');
        }

        $payload = $hubResult['data'];
        $hubUser = $payload['user'] ?? [];
        $hubUuid = $hubUser['uuid'] ?? null;
        $temporaryHubToken = $payload['token'] ?? null;

        if (empty($hubUuid)) {
            throw new \RuntimeException('Data pengguna dari tiket SSO tidak valid.');
        }

        $user = User::where('uuid', $hubUuid)->first();

        if (! $user && ! empty($hubUser['email'])) {
            $user = User::where('email', $hubUser['email'])->first();
        }
        if (! $user && ! empty($hubUser['phone'])) {
            $user = User::where('phone', $hubUser['phone'])->first();
        }

        if (! $user) {
            $user = User::create([
                'uuid' => $hubUuid,
                'name' => $hubUser['name'] ?? 'Pengguna Cukon',
                'email' => $hubUser['email'] ?? null,
                'phone' => $hubUser['phone'] ?? null,
                'password' => Hash::make(Str::random(32)),
                'role' => 'customer',
                'status' => 'active',
            ]);

            CustomerProfile::create([
                'user_id' => $user->id,
                'loyalty_points' => 0,
            ]);
        } else {
            $user->uuid = $hubUuid;
            if (! empty($hubUser['name'])) {
                $user->name = $hubUser['name'];
            }
            if (! empty($hubUser['email'])) {
                $user->email = $hubUser['email'];
            }
            if (! empty($hubUser['phone'])) {
                $user->phone = $hubUser['phone'];
            }
            if (! empty($hubUser['avatar']) && $user->role !== 'barber') {
                $user->photo_url = $hubUser['avatar'];
            }
            $user->save();
        }

        if (! empty($temporaryHubToken) && is_string($temporaryHubToken)) {
            $this->hubAuthService->revokeToken($temporaryHubToken);
        }

        return $this->tokenResponse($user);
    }

    public function forgotPassword(string $email): string
    {
        $result = $this->hubAuthService->forgotPasswordEmail($email);

        if (! $result['success']) {
            throw new \RuntimeException($result['message']);
        }

        return Password::RESET_LINK_SENT;
    }

    public function requestPasswordResetOtp(string $phone): void
    {
        $result = $this->hubAuthService->forgotPasswordPhone($phone);

        if (! $result['success']) {
            throw new \RuntimeException($result['message']);
        }
    }

    public function resetPasswordViaPhone(array $data): void
    {
        $user = User::where('phone', $data['phone'])->first();
        if ($user && Hash::check($data['password'], $user->password)) {
            throw new \RuntimeException('Password baru tidak boleh sama dengan password sebelumnya.');
        }

        $result = $this->hubAuthService->resetPasswordPhone(
            $data['phone'],
            $data['otp_code'],
            $data['password'],
        );

        if (! $result['success']) {
            throw new \RuntimeException($result['message']);
        }

        if ($user) {
            $user->update(['password' => $data['password']]);
        }
    }

    public function resetPassword(array $data): void
    {
        $user = User::where('email', $data['email'])->first();
        if ($user && Hash::check($data['password'], $user->password)) {
            throw new \RuntimeException('Password baru tidak boleh sama dengan password sebelumnya.');
        }

        $result = $this->hubAuthService->resetPasswordEmail($data);

        if (! $result['success']) {
            throw new \RuntimeException($result['message']);
        }

        if ($user) {
            $user->update(['password' => $data['password']]);
        }
    }

    public function enforceChangePassword(array $data): array
    {
        $identifier = null;
        if (! empty($data['identifier'])) {
            $identifier = $data['identifier'];
        } elseif (! empty($data['email'])) {
            $identifier = $data['email'];
        } elseif (! empty($data['phone'])) {
            $identifier = $data['phone'];
        }
        $user = null;
        if (! empty($identifier)) {
            $user = User::where('email', $identifier)->orWhere('phone', $identifier)->first();
        }

        if (! $user || ! $user->must_change_password) {
            throw new \RuntimeException('Akun tidak ditemukan atau tidak diwajibkan mengganti password.');
        }

        if (! Hash::check($data['current_password'], $user->password)) {
            throw new \RuntimeException('Password saat ini salah.');
        }

        if (Hash::check($data['password'], $user->password)) {
            throw new \RuntimeException('Password baru tidak boleh sama dengan password lama.');
        }

        $user->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);

        return $this->tokenResponse($user);
    }

    private function tokenResponse(User $user, string $tokenName = 'Perangkat Mobile'): array
    {
        if ($tokenName !== 'Perangkat Mobile') {
            $user->tokens()->where('name', $tokenName)->delete();
        }

        $token = $user->createToken($tokenName)->plainTextToken;

        $freshUser = $user->fresh(['customerProfile', 'barberProfile']);

        return [
            'token' => $token,
            'user' => (new UserResource($freshUser))->resolve(),
        ];
    }
}
