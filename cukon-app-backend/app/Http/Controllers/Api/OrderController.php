<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\DispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatchService,
    ) {}

    public function cancel(int $orderId, CancelOrderRequest $request): JsonResponse
    {
        $order = Order::findOrFail($orderId);
        $user = $request->user();

        $isCustomer = $order->customer_id === $user->id;
        $isBarber = $order->barber_id === $user->id;

        if (! $isCustomer && ! $isBarber) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke order ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $cancelType = $isCustomer ? 'customer' : 'barber';

        try {
            $order = $this->dispatchService->cancelOrder(
                $order,
                $user,
                $request->input('reason', 'Dibatalkan oleh pengguna'),
                $cancelType,
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() === 409
                ? Response::HTTP_CONFLICT
                : Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Pesanan berhasil dibatalkan.',
        ]);
    }
}
