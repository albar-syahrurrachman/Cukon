<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\PlatformFee;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalculatePlatformFeeJob
{
    use Dispatchable;

    public function __construct(
        public Order $order,
    ) {}

    public function handle(): void
    {
        $this->order->load(['barber.barberProfile', 'customer.customerProfile']);

        $barberProfile = $this->order->barber?->barberProfile;

        $feeRate = $barberProfile?->platform_fee_rate ?? 0.20;

        $servicePriceBase = (float) $this->order->service_price_subtotal;
        $feeAmount = $this->order->payment_method === 'cash'
            ? (float) $this->order->total_price
            : $servicePriceBase * $feeRate;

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
