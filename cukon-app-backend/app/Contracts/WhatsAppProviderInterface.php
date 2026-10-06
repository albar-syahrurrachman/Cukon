<?php

namespace App\Contracts;

interface WhatsAppProviderInterface
{
    public function sendOtp(string $phone, string $otpCode): bool;

    public function sendReminder(string $phone, string $message): bool;
}
