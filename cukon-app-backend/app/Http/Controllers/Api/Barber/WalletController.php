<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use App\Jobs\CalculatePlatformFeeJob;
use App\Models\Order;
use App\Models\PlatformFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        // Auto-sync pesanan completed yang fee-nya belum terhitung
        $existingOrderIds = PlatformFee::where('barber_id', $user->id)
            ->pluck('order_id')
            ->toArray();
        $unprocessedOrders = Order::where('barber_id', $user->id)
            ->where('status', 'completed')
            ->whereNotIn('id', $existingOrderIds)
            ->get();

        foreach ($unprocessedOrders as $unprocessedOrder) {
            CalculatePlatformFeeJob::dispatchSync($unprocessedOrder);
        }

        $unsettledFees = PlatformFee::where('barber_id', $user->id)
            ->where('status', 'unsettled')
            ->with('order')
            ->get();

        foreach ($unsettledFees as $platformFee) {
            $order = $platformFee->order;
            if (
                $order
                && $order->payment_method === 'cash'
                && (float) $platformFee->fee_amount !== (float) $order->total_price
            ) {
                $platformFee->update([
                    'service_price_base' => $order->service_price_subtotal,
                    'fee_amount' => $order->total_price,
                ]);
            }
        }

        $actualOutstanding = PlatformFee::where('barber_id', $user->id)
            ->where('status', 'unsettled')
            ->sum('fee_amount');

        $user->load('barberProfile');

        $profile = $user->barberProfile;
        if ($profile) {
            $profile->update(['outstanding_balance' => $actualOutstanding]);
        }

        $outstandingBalance = $profile?->outstanding_balance ?? 0;

        $platformFees = PlatformFee::where('barber_id', $user->id)
            ->with('order')
            ->orderByDesc('created_at')
            ->paginate(10);

        $totalFees = PlatformFee::where('barber_id', $user->id)->sum('fee_amount');
        $totalSettled = PlatformFee::where('barber_id', $user->id)
            ->where('status', 'settled')
            ->sum('fee_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'outstanding_balance' => $outstandingBalance,
                'total_fees' => $totalFees,
                'total_settled' => $totalSettled,
                'platform_fees' => $platformFees,
            ],
        ]);
    }
}
