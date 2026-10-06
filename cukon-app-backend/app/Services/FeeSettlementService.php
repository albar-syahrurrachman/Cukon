<?php

namespace App\Services;

use App\Models\FeeSettlement;
use App\Models\PlatformFee;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FeeSettlementService
{
    public function recordSettlement(
        User $barber,
        float $amount,
        string $method,
        User $admin,
        ?string $note = null,
    ): FeeSettlement {
        $profile = $barber->barberProfile;

        if (! $profile) {
            throw new RuntimeException('Barber profile tidak ditemukan.', 404);
        }

        if ($amount <= 0) {
            throw new RuntimeException('Jumlah setoran harus lebih dari 0.', 422);
        }

        if ($amount > (float) $profile->outstanding_balance) {
            throw new RuntimeException(
                'Jumlah setoran (Rp '.number_format($amount, 0, ',', '.').') melebihi outstanding balance (Rp '.number_format((float) $profile->outstanding_balance, 0, ',', '.').').',
                422,
            );
        }

        return DB::transaction(function () use ($barber, $amount, $method, $admin, $note, $profile) {
            $settlement = FeeSettlement::create([
                'barber_id' => $barber->id,
                'amount' => $amount,
                'method' => $method,
                'settled_at' => now(),
                'confirmed_by' => $admin->id,
                'note' => $note,
            ]);

            $profile->decrement('outstanding_balance', $amount);

            $unsettledFees = PlatformFee::where('barber_id', $barber->id)
                ->where('status', 'unsettled')
                ->orderBy('created_at', 'asc')
                ->get();

            $remainingAmount = $amount;

            foreach ($unsettledFees as $fee) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $feeAmount = (float) $fee->fee_amount;

                if ($remainingAmount >= $feeAmount) {
                    $fee->update(['status' => 'settled']);
                    $remainingAmount -= $feeAmount;
                } else {
                    // Split the fee for partial settlement
                    $settledAmount = $remainingAmount;
                    $newUnsettledAmount = $feeAmount - $settledAmount;

                    // Update current record to be the settled portion
                    $fee->update([
                        'fee_amount' => $settledAmount,
                        'status' => 'settled',
                    ]);

                    // Create a new record for the remaining unsettled portion
                    PlatformFee::create([
                        'order_id' => $fee->order_id,
                        'barber_id' => $fee->barber_id,
                        'service_price_base' => $fee->service_price_base,
                        'fee_rate' => $fee->fee_rate,
                        'fee_amount' => $newUnsettledAmount,
                        'status' => 'unsettled',
                    ]);

                    $remainingAmount = 0;
                }
            }

            return $settlement;
        });
    }

    public function getSettlementHistory(int $barberId, int $perPage = 20): LengthAwarePaginator
    {
        return FeeSettlement::where('barber_id', $barberId)
            ->with('confirmedBy:id,name')
            ->orderBy('settled_at', 'desc')
            ->paginate($perPage);
    }
}
