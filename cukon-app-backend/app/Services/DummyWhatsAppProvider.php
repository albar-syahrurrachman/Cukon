<?php

namespace App\Services;

use App\Contracts\WhatsAppProviderInterface;
use Illuminate\Support\Facades\Log;

class DummyWhatsAppProvider implements WhatsAppProviderInterface
{
    public function sendOtp(string $phone, string $otpCode): bool
    {
        Log::info("WhatsApp OTP for {$phone}: {$otpCode}");

        return true;
    }

    public function sendReminder(string $phone, string $message): bool
    {
        Log::info("WhatsApp Reminder for {$phone}: {$message}");

        return true;
    }
}
