<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeeSettlementRequest;
use App\Models\BarberProfile;
use App\Models\FeeSettlement;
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

    public function allSettlements(Request $request): JsonResponse
    {
        $query = FeeSettlement::with([
            'barber:id,name,phone,photo_url',
            'confirmedBy:id,name',
        ])->orderByDesc('settled_at');

        if ($request->filled('barber_id')) {
            $query->where('barber_id', $request->input('barber_id'));
        }

        if ($request->filled('method')) {
            $query->where('method', $request->input('method'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('barber', fn ($barberQuery) => $barberQuery->where('name', 'like', "%{$search}%"));
        }

        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);
        $settlements = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'settlements' => $settlements->items(),
                'summary' => [
                    'total_outstanding' => (float) BarberProfile::sum('outstanding_balance'),
                    'total_settled' => (float) FeeSettlement::sum('amount'),
                    'total_barbers' => (int) User::where('role', 'barber')->count(),
                ],
                'pagination' => [
                    'current_page' => $settlements->currentPage(),
                    'last_page' => $settlements->lastPage(),
                    'per_page' => $settlements->perPage(),
                    'total' => $settlements->total(),
                ],
            ],
            'message' => 'Daftar riwayat setoran kas kantor berhasil dimuat.',
        ]);
    }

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
