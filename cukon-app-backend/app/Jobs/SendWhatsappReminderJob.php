<?php

namespace App\Jobs;

use App\Contracts\WhatsAppProviderInterface;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsappReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 15;

    public int $tries = 3;

    public bool $afterCommit = true;

    public function __construct(
        public Order $order,
    ) {}

    public function handle(WhatsAppProviderInterface $whatsappProvider): void
    {
        $this->order->load(['customer', 'barber']);

        $customer = $this->order->customer;
        $barber = $this->order->barber;

        if (! $customer || ! $customer->phone) {
            return;
        }

        $message = "Halo {$customer->name}, pesanan #{$this->order->id} telah diterima. "
            ."{$barber->name} sedang menuju lokasi Anda.";

        try {
            $whatsappProvider->sendReminder($customer->phone, $message);
            Log::info("WhatsApp reminder sent for order #{$this->order->id}");
        } catch (\Throwable $e) {
            Log::warning('WhatsApp reminder failed: '.$e->getMessage());
        }
    }
}
