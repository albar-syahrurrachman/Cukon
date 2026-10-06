<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\PlatformFee;
use App\Services\LoyaltyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalculatePlatformFeeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 15;

    public int $tries = 3;

    public function __construct(
        public Order $order,
    ) {}

    public function handle(): void
    {
        $this->order->load(['barber.barberProfile', 'customer.customerProfile']);

        $barberProfile = $this->order->barber?->barberProfile;

        $feeRate = $barberProfile?->platform_fee_rate ?? 0.20;

        $servicePriceBase = (float) $this->order->service_price_subtotal;
        $feeAmount = $servicePriceBase * $feeRate;

        DB::transaction(function () use ($servicePriceBase, $feeRate, $feeAmount, $barberProfile) {
            PlatformFee::create([
                'order_id' => $this->order->id,
                'barber_id' => $this->order->barber_id,
                'service_price_base' => $servicePriceBase,
                'fee_rate' => $feeRate,
                'fee_amount' => $feeAmount,
                'status' => 'unsettled',
            ]);

            if ($barberProfile) {
                $barberProfile->increment('outstanding_balance', $feeAmount);
            }

            $this->processLoyaltyPoints();
        });

        Log::info("Platform fee calculated for order #{$this->order->id}: Rp {$feeAmount}");
    }

    private function processLoyaltyPoints(): void
    {
        if ($this->order->customer) {
            app(LoyaltyService::class)->earn($this->order->customer, $this->order);
        }
    }
}
