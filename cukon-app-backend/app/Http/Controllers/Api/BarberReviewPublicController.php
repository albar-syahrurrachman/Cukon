<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BarberReviewResource;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberReviewPublicController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    public function index(Request $request, int $barberId): JsonResponse
    {
        $barber = User::where('id', $barberId)
            ->where('role', 'barber')
            ->firstOrFail();

        $perPage = (int) $request->query('per_page', 15);
        $reviews = $this->reviewService->getBarberReviews($barber, $perPage);

        return response()->json([
            'success' => true,
            'data' => BarberReviewResource::collection($reviews->items()),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
            'message' => 'Daftar ulasan pegawai barber.',
        ]);
    }
}
