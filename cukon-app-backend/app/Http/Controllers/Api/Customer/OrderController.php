<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\EstimateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\DistanceService;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PricingService $pricingService,
        private readonly DistanceService $distanceService,
    ) {}

    /**
     * Estimate order price before creating.
     * This allows the customer to see travel fee + total before committing.
     */
    public function estimate(EstimateOrderRequest $request): JsonResponse
    {
        try {
            $breakdown = $this->pricingService->estimate($request->validated(), $request->user());

            if (! $breakdown['within_radius']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lokasi Anda di luar jangkauan layanan. Jarak maksimal '.$breakdown['max_radius_km'].' km.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return response()->json([
                'success' => true,
                'data' => $breakdown,
                'message' => 'Estimasi harga berhasil dihitung.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createOrder(
                $request->validated(),
                $request->user(),
            );
        } catch (RuntimeException $e) {
            $code = $e->getCode() === 409
                ? Response::HTTP_CONFLICT
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $code);
        } catch (\DomainException $e) {
            $message = match ($e->getMessage()) {
                'Insufficient funds' => 'Saldo wallet tidak mencukupi untuk membuat pesanan. Silakan isi saldo terlebih dahulu.',
                'Customer wallet not found' => 'Dompet (wallet) pelanggan tidak ditemukan. Harap hubungi bantuan.',
                default => $e->getMessage(),
            };

            return response()->json([
                'success' => false,
                'message' => $message,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Pesanan berhasil dibuat.',
        ], Response::HTTP_CREATED);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items.service', 'products.product', 'barber'])
            ->where('customer_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
            'message' => 'Daftar pesanan.',
        ]);
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $order = Order::with(['items.service', 'products.product', 'barber.barberProfile', 'statusLogs'])
            ->where('customer_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Detail pesanan.',
        ]);
    }

    public function track(int $id, Request $request): JsonResponse
    {
        $order = Order::with(['barber.barberProfile', 'items.service'])
            ->where('customer_id', $request->user()->id)
            ->findOrFail($id);

        if (! in_array($order->status, ['accepted', 'on_the_way', 'in_progress'])) {
            return response()->json([
                'success' => false,
                'message' => 'Order tidak dalam status tracking.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $barberLat = $order->barber_lat ?? $order->barber?->barberProfile?->last_lat ?? -7.134823;
        $barberLng = $order->barber_lng ?? $order->barber?->barberProfile?->last_lng ?? 108.2732828;

        $etaMinutes = null;
        if ($barberLat && $barberLng && $order->address_lat && $order->address_lng) {
            $distanceKm = $this->distanceService->haversineDistance(
                $barberLat,
                $barberLng,
                $order->address_lat,
                $order->address_lng,
            );
            $etaMinutes = (int) ceil($distanceKm / 30 * 60);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'order' => new OrderResource($order),
                'barber_lat' => $barberLat ? (float) $barberLat : null,
                'barber_lng' => $barberLng ? (float) $barberLng : null,
                'eta_minutes' => $etaMinutes,
            ],
            'message' => 'Posisi barber.',
        ]);
    }
}
