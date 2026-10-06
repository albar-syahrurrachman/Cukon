<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use App\Models\PlatformFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberProfile');

        $profile = $user->barberProfile;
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
