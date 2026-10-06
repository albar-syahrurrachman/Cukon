<?php

namespace App\Services;

use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LoyaltyService
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {}

    public function earn(User $customer, Order $order): void
    {
        $pointsPerIdr = $this->settingsService->getLoyaltyPointsPerIdr();
        $serviceSubtotal = (float) $order->service_price_subtotal;
        $points = (int) floor($serviceSubtotal * $pointsPerIdr);

        if ($points <= 0) {
            return;
        }

        $profile = $customer->customerProfile;

        if (! $profile) {
            return;
        }

        DB::transaction(function () use ($customer, $order, $points, $profile) {
            $profile->increment('loyalty_points', $points);

            LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'order_id' => $order->id,
                'points' => $points,
                'type' => 'earn',
                'description' => 'Poin dari order #'.$order->id,
            ]);
        });
    }

    public function redeem(User $customer, int $points): array
    {
        $profile = $customer->customerProfile;

        if (! $profile) {
            throw new RuntimeException('Customer profile tidak ditemukan.', 404);
        }

        if ($points <= 0) {
            throw new RuntimeException('Jumlah poin harus lebih dari 0.', 422);
        }

        if ($points > $profile->loyalty_points) {
            throw new RuntimeException(
                "Poin tidak cukup. Saldo Anda: {$profile->loyalty_points} poin.",
                422,
            );
        }

        $pointValueIdr = $this->settingsService->getLoyaltyPointValueIdr();
        $valueIdr = $points * $pointValueIdr;

        return DB::transaction(function () use ($customer, $profile, $points, $valueIdr) {
            $profile->decrement('loyalty_points', $points);

            LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'order_id' => null,
                'points' => -$points,
                'type' => 'redeem',
                'description' => 'Tukar '.$points.' poin (Rp '.number_format($valueIdr, 0, ',', '.').')',
            ]);

            return [
                'points_redeemed' => $points,
                'value_idr' => $valueIdr,
                'remaining_points' => $profile->fresh()->loyalty_points,
            ];
        });
    }

    public function getBalance(User $customer): int
    {
        return $customer->customerProfile?->loyalty_points ?? 0;
    }

    public function getHistory(User $customer, int $perPage = 20): LengthAwarePaginator
    {
        return LoyaltyTransaction::where('customer_id', $customer->id)
            ->with('order:id,status')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
