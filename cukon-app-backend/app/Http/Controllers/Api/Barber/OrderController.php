<?php

namespace App\Http\Controllers\Api\Barber;

use App\Events\BarberLocationUpdated;
use App\Events\OrderStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\ReportNoShowRequest;
use App\Http\Requests\UpdateBarberLocationRequest;
use App\Http\Resources\OrderResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\Order;
use App\Services\DispatchService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
            ->where('status', '!=', 'searching')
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
        $user = $request->user();

        // 1. Jika barber offline, tidak boleh menerima pesanan pending
        if ($user->barberProfile?->availability_status !== 'online') {
            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Barber sedang offline.',
            ]);
        }

        // 2. Hanya ambil pesanan searching yang sedang ditugaskan kepada barber ini
        $orders = Order::with(['items.service', 'customer'])
            ->where('status', 'searching')
            ->where('barber_id', $user->id)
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
            'status' => 'required|in:on_the_way,arrived,in_progress,completed',
        ];

        if ($request->input('status') === 'on_the_way') {
            $rules['sop_agreed'] = 'required|accepted';
        }

        $messages = [
            'sop_agreed.required' => 'SOP persiapan perjalanan wajib disetujui.',
            'sop_agreed.accepted' => 'SOP persiapan perjalanan wajib disetujui (alat steril dan menolak cukur di kamar).',
        ];

        $request->validate($rules, $messages);

        try {
            static $orderStatusColumnEnsured = false;
            if (!$orderStatusColumnEnsured) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE orders MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'created'");
                $orderStatusColumnEnsured = true;
            }
        } catch (\Throwable) {
            $orderStatusColumnEnsured = true;
        }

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
        $result = DB::transaction(function () use ($orderId, $request) {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'searching') {
                return ['error' => 'status'];
            }
            if ((int) $order->barber_id !== (int) $request->user()->id) {
                return ['error' => 'assignment'];
            }

            $barberName = $request->user()->name;
            $order->update(['barber_id' => null]);
            $order->statusLogs()->create([
                'from_status' => 'searching',
                'to_status' => 'searching',
                'changed_by' => $request->user()->id,
                'note' => "Penugasan ditolak oleh Barber {$barberName}",
            ]);

            return ['order_id' => $order->id, 'barber_name' => $barberName];
        });

        if (isset($result['error']) && $result['error'] === 'status') {
            return response()->json([
                'success' => false,
                'message' => 'Order sudah diproses atau status telah berubah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (isset($result['error']) && $result['error'] === 'assignment') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini tidak ditugaskan kepada Anda.',
            ], Response::HTTP_FORBIDDEN);
        }

        // 1. Bersihkan notifikasi penugasan pesanan ini dari inbox barber yang menolak
        try {
            \App\Models\PushNotification::where('target', "user:{$request->user()->id}")
                ->where(function ($q) use ($orderId) {
                    $q->where('action_url', "/orders/{$orderId}")
                      ->orWhere('message', 'like', "%#%{$orderId}%");
                })
                ->delete();
        } catch (\Throwable $e) {
            Log::warning('Cleanup barber notification on reject failed: '.$e->getMessage());
        }

        $order = Order::with(['customer', 'items.service', 'statusLogs'])->findOrFail($result['order_id']);

        // 2. Perbarui notifikasi di inbox pelanggan agar mengalihkan ke pencarian kapster pengganti (tanpa pesan kasar)
        try {
            $orderNum = '#' . str_pad($order->id, 7, '0', STR_PAD_LEFT);
            if ($order->customer_id) {
                \App\Models\PushNotification::where('target', "user:{$order->customer_id}")
                    ->where(function ($q) use ($orderId) {
                        $q->where('action_url', "/orders/{$orderId}")
                          ->orWhere('message', 'like', "%#%{$orderId}%");
                    })
                    ->where(function ($q) {
                        $q->where('title', 'like', '%Ditugaskan%')
                          ->orWhere('title', 'like', '%Kapster%');
                    })
                    ->update([
                        'title' => 'Mencari Kapster Pengganti',
                        'message' => "Admin sedang mencarikan kapster terbaik lainnya untuk pesanan Anda {$orderNum}.",
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]);

                // Kirim push notifikasi ke HP pelanggan agar notifikasi di drawer status bar Android
                // langsung tergantikan (replace) oleh notifikasi pencarian kapster pengganti
                if ($order->customer && !empty($order->customer->fcm_token)) {
                    SendPushNotificationJob::dispatch(
                        $order->customer,
                        'Mencari Kapster Pengganti',
                        "Admin sedang mencarikan kapster terbaik lainnya untuk pesanan Anda {$orderNum}.",
                        [
                            'order_id' => (string) $order->id,
                            'type' => 'assignment_searching',
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Update customer notification on reject failed: '.$e->getMessage());
        }

        try {
            broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber']), $result['barber_name'] ?? null));
        } catch (\Throwable $e) {
            Log::warning('Broadcast OrderStatusUpdated after barber rejection failed: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Pesanan telah ditolak dan dikembalikan ke antrean admin.',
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

        $order->update([
            'barber_lat' => $request->lat,
            'barber_lng' => $request->lng,
        ]);

        $barberProfile = $request->user()->barberProfile;
        if ($barberProfile) {
            $barberProfile->update([
                'last_lat' => $request->lat,
                'last_lng' => $request->lng,
            ]);
        }

        try {
            \Illuminate\Support\Facades\Redis::geoadd('barbers:locations', (float) $request->lng, (float) $request->lat, $request->user()->id);
        } catch (\Throwable) {}

        try {
            broadcast(new BarberLocationUpdated($order, (float) $request->lat, (float) $request->lng));
        } catch (\Throwable $e) {
            Log::warning('Broadcast BarberLocationUpdated failed: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Lokasi tercatat.',
        ]);
    }
}
