<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\RedeemLoyaltyRequest;
use App\Services\LoyaltyService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LoyaltyController extends Controller
{
    public function __construct(
        private readonly LoyaltyService $loyaltyService,
        private readonly SettingsService $settingsService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $points = $this->loyaltyService->getBalance($request->user());
        $pointValueIdr = $this->settingsService->getLoyaltyPointValueIdr();
        $history = $this->loyaltyService->getHistory($request->user(), 15);

        return response()->json([
            'success' => true,
            'data' => [
                'points' => $points,
                'point_value_idr' => $pointValueIdr,
                'history' => $history->items(),
            ],
            'message' => 'Saldo loyalitas.',
        ]);
    }

    public function redeem(RedeemLoyaltyRequest $request): JsonResponse
    {
        try {
            $result = $this->loyaltyService->redeem(
                $request->user(),
                $request->validated()['points_redeemed'],
            );
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
            'message' => 'Poin berhasil ditukarkan.',
        ]);
    }
}
