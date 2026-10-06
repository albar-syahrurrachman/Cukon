<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class OtpService
{
    private const CACHE_PREFIX = 'otp:';

    private const RATE_PREFIX = 'otp_rate:';

    private const TTL_MINUTES = 5;

    private const RATE_LIMIT = 3;

    private const RATE_WINDOW_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function generate(string $phone, string $purpose = 'registration'): string
    {
        $rateKey = self::RATE_PREFIX.$purpose.':'.$phone;

        if (RateLimiter::tooManyAttempts($rateKey, self::RATE_LIMIT)) {
            throw new RuntimeException('Terlalu banyak permintaan OTP. Silakan coba lagi nanti.');
        }
        RateLimiter::hit($rateKey, self::RATE_WINDOW_SECONDS);

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        if ($purpose === 'password_reset') {
            DB::table('phone_otps')->where([
                'phone' => $phone,
                'purpose' => $purpose,
            ])->delete();

            DB::table('phone_otps')->insert([
                'phone' => $phone,
                'purpose' => $purpose,
                'otp_hash' => Hash::make($otpCode),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $otpCode;
        }

        $cacheKey = self::CACHE_PREFIX.$purpose.':'.$phone;
        Cache::put($cacheKey, [
            'hash' => Hash::make($otpCode),
            'attempts' => 0,
        ], now()->addMinutes(self::TTL_MINUTES));

        return $otpCode;
    }

    public function verify(string $phone, string $code, string $purpose = 'registration'): bool
    {
        $cacheKey = self::CACHE_PREFIX.$purpose.':'.$phone;
        $data = Cache::get($cacheKey);

        if (! $data) {
            throw new RuntimeException('Kode OTP sudah kadaluarsa. Silakan minta kode baru.');
        }

        if ($data['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($cacheKey);
            throw new RuntimeException('Terlalu banyak percobaan. Silakan minta kode OTP baru.');
        }

        if (! Hash::check($code, $data['hash'])) {
            $data['attempts']++;
            Cache::put($cacheKey, $data, now()->addMinutes(self::TTL_MINUTES));
            throw new RuntimeException('Kode OTP tidak valid.');
        }

        Cache::forget($cacheKey);

        return true;
    }

    public function verifyAndConsume(string $phone, string $otp): bool
    {
        $otpRecord = DB::table('phone_otps')
            ->where('phone', $phone)
            ->where('purpose', 'password_reset')
            ->latest('id')
            ->lockForUpdate()
            ->first();

        if (! $otpRecord || now()->greaterThanOrEqualTo($otpRecord->expires_at)) {
            throw new RuntimeException('Kode OTP sudah kadaluarsa. Silakan minta kode baru.');
        }

        if ($otpRecord->attempts >= self::MAX_ATTEMPTS) {
            throw new RuntimeException('Terlalu banyak percobaan. Silakan minta kode OTP baru.');
        }

        if (! Hash::check($otp, $otpRecord->otp_hash)) {
            DB::table('phone_otps')
                ->where('id', $otpRecord->id)
                ->increment('attempts');

            return false;
        }

        DB::table('phone_otps')->where('id', $otpRecord->id)->delete();

        return true;
    }
}
