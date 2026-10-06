<?php

namespace App\Http\Controllers\Api\Barber;

use App\Events\BarberLocationUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\ReportNoShowRequest;
use App\Http\Requests\UpdateBarberLocationRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\DispatchService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatchService,
        private readonly SettingsService $settingsService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['items.service', 'products.product', 'customer', 'review'])
            ->where('barber_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'message' => 'Daftar riwayat pesanan barber.',
        ]);
    }

    public function accept(int $orderId, Request $request): JsonResponse
    {
        try {
            $order = $this->dispatchService->acceptOrder($orderId, $request->user());
        } catch (RuntimeException $e) {
            $code = $e->getCode() === 409
                ? Response::HTTP_CONFLICT
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $code);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Order berhasil diambil.',
        ]);
    }

    public function pending(Request $request): JsonResponse
    {
        $orders = Order::with(['items', 'customer'])
            ->where('status', 'searching')
            ->latest()
            ->take(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'message' => 'Daftar order pending.',
        ]);
    }

    public function updateStatus(int $orderId, Request $request): JsonResponse
    {
        $rules = [
            'status' => 'required|in:on_the_way,in_progress,completed',
        ];

        if ($request->input('status') === 'on_the_way') {
            $rules['sop_agreed'] = 'required|accepted';
        }

        $messages = [
            'sop_agreed.required' => 'SOP persiapan perjalanan wajib disetujui.',
            'sop_agreed.accepted' => 'SOP persiapan perjalanan wajib disetujui (alat steril dan menolak cukur di kamar).',
        ];

        $request->validate($rules, $messages);

        $order = Order::with(['items', 'barber', 'barber.barberProfile'])->findOrFail($orderId);

        if ($order->barber_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan barber yang menangani order ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $order = $this->dispatchService->updateStatus($order, $request->status);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() === 422 ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Status pesanan berhasil diupdate.',
        ]);
    }

    public function reject(int $orderId, Request $request): JsonResponse
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'searching') {
            return response()->json([
                'success' => false,
                'message' => 'Order sudah diambil atau status berubah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Order ditolak.',
        ]);
    }

    public function cancel(int $orderId, CancelOrderRequest $request): JsonResponse
    {
        $order = Order::with(['items', 'barber'])->findOrFail($orderId);

        if ($order->barber_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan barber yang menangani order ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $order = $this->dispatchService->cancelOrder(
                $order,
                $request->user(),
                $request->validated()['reason'],
                'barber',
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() === 422 ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Pesanan berhasil dibatalkan.',
        ]);
    }

    public function noShow(int $orderId, ReportNoShowRequest $request): JsonResponse
    {
        $order = Order::with(['items', 'barber'])->findOrFail($orderId);

        if ($order->barber_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda bukan barber yang menangani order ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($order->status !== 'on_the_way') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya bisa melaporkan no-show untuk order on_the_way.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $noShowWaitSeconds = $this->settingsService->getNoShowWaitSeconds();
        $elapsed = $order->started_at ? $order->started_at->diffInSeconds(now()) : 0;

        if ($elapsed < $noShowWaitSeconds) {
            return response()->json([
                'success' => false,
                'message' => "Menunggu minimal {$noShowWaitSeconds} detik sebelum melaporkan no-show.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $order = $this->dispatchService->cancelOrder(
                $order,
                $request->user(),
                $request->validated()['note'] ?? 'Customer tidak ada di lokasi (no-show)',
                'barber',
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Customer tidak ditemukan di lokasi.',
        ]);
    }

    public function updateLocation(int $orderId, UpdateBarberLocationRequest $request): JsonResponse
    {
        $order = Order::where('barber_id', $request->user()->id)
            ->whereIn('status', ['accepted', 'on_the_way', 'in_progress'])
            ->findOrFail($orderId);

        // $barberProfile = $request->user()->barberProfile;

        // if ($barberProfile) {
        //     $barberProfile->update([
        //         'last_lat' => $request->lat,
        //         'last_lng' => $request->lng,
        //     ]);
        // }

        \Illuminate\Support\Facades\Redis::geoadd('barbers:locations', $request->lng, $request->lat, $request->user()->id);

        try {
            broadcast(new BarberLocationUpdated($order, $request->lat, $request->lng));
        } catch (\Throwable $e) {
            Log::warning('Broadcast BarberLocationUpdated failed: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Lokasi tercatat.',
        ]);
    }
}
