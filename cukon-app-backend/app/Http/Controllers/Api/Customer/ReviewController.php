<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitReviewRequest;
use App\Http\Resources\BarberReviewResource;
use App\Models\Order;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    public function store(SubmitReviewRequest $request, int $orderId): JsonResponse
    {
        $order = Order::findOrFail($orderId);

        if ($order->customer_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Order ini bukan milik Anda.',
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $review = $this->reviewService->createReview(
                $request->user(),
                $order,
                (int) $request->validated()['rating'],
                $request->validated()['comment'] ?? null,
            );
        } catch (\RuntimeException $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $code);
        }

        return response()->json([
            'success' => true,
            'data' => new BarberReviewResource($review->load(['customer', 'order'])),
            'message' => 'Ulasan berhasil disimpan.',
        ], Response::HTTP_CREATED);
    }
}
