<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeeSettlementRequest;
use App\Models\User;
use App\Services\FeeSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class FeeSettlementController extends Controller
{
    public function __construct(
        private readonly FeeSettlementService $feeSettlementService,
    ) {}

    public function index(int $barberId, Request $request): JsonResponse
    {
        $barber = User::findOrFail($barberId);

        $settlements = $this->feeSettlementService->getSettlementHistory(
            $barberId,
            $request->per_page ?? 20,
        );

        return response()->json([
            'success' => true,
            'data' => [
                'settlements' => $settlements->items(),
                'pagination' => [
                    'current_page' => $settlements->currentPage(),
                    'last_page' => $settlements->lastPage(),
                    'per_page' => $settlements->perPage(),
                    'total' => $settlements->total(),
                ],
            ],
            'message' => 'Riwayat setoran fee.',
        ]);
    }

    public function store(int $barberId, StoreFeeSettlementRequest $request): JsonResponse
    {
        $barber = User::findOrFail($barberId);

        try {
            $settlement = $this->feeSettlementService->recordSettlement(
                $barber,
                $request->validated()['amount'],
                $request->validated()['method'],
                $request->user(),
                $request->validated()['note'] ?? null,
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $barber->load('barberProfile');

        return response()->json([
            'success' => true,
            'data' => [
                'settlement' => $settlement,
                'outstanding_balance' => (float) $barber->barberProfile->outstanding_balance,
            ],
            'message' => 'Setoran tercatat.',
        ], Response::HTTP_CREATED);
    }
}
