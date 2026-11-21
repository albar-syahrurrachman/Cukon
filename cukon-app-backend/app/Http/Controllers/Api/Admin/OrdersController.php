<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Events\OrderCreated;
use App\Http\Resources\OrderResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\Order;
use App\Models\PlatformFee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrdersController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['customer', 'barber', 'items.service', 'products.product']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search by customer or barber name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })->orWhereHas('barber', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Filter by date range
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => [
                'orders' => OrderResource::collection($orders),
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                ],
            ],
            'message' => 'Daftar pesanan berhasil dimuat.',
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::with([
            'customer.barberProfile',
            'barber.barberProfile',
            'items.service',
            'products.product',
            'statusLogs',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
            'message' => 'Detail pesanan.',
        ]);
    }

    public function dashboard(): JsonResponse
    {
        $today = now()->startOfDay();

        // KPI: Pendapatan hari ini (completed orders total)
        $todayRevenue = Order::where('status', 'completed')
            ->whereDate('completed_at', $today)
            ->sum('total_price');

        // KPI: Jumlah pesanan hari ini
        $todayOrders = Order::where(function ($q) use ($today) {
            $q->whereDate('created_at', $today)
                ->orWhereDate('completed_at', $today);
        })->count();

        // KPI: Pesanan aktif (tidak completed/canceled/expired)
        $activeOrders = Order::whereNotIn('status', ['completed', 'canceled', 'expired'])->count();

        // KPI: Fee belum disetor
        $unsettledFee = PlatformFee::where('status', 'unsettled')->sum('fee_amount');

        // Status summary
        $statusCounts = Order::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Barber online count
        $barbersOnline = User::where('role', 'barber')
            ->whereHas('barberProfile', function ($q) {
                $q->where('availability_status', 'online');
            })
            ->count();

        $onlineBarbers = User::where('role', 'barber')
            ->whereHas('barberProfile', function ($q) {
                $q->where('availability_status', 'online');
            })
            ->with('barberProfile')
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'lat' => $b->barberProfile?->last_lat,
                    'lng' => $b->barberProfile?->last_lng,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'kpi' => [
                    'today_revenue' => (float) $todayRevenue,
                    'today_orders' => $todayOrders,
                    'active_orders' => $activeOrders,
                    'unsettled_fee' => (float) $unsettledFee,
                ],
                'status_summary' => [
                    'searching' => (int) ($statusCounts['searching'] ?? 0),
                    'accepted' => (int) ($statusCounts['accepted'] ?? 0),
                    'on_the_way' => (int) ($statusCounts['on_the_way'] ?? 0),
                    'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
                    'completed' => (int) ($statusCounts['completed'] ?? 0),
                    'canceled' => (int) ($statusCounts['canceled'] ?? 0),
                    'expired' => (int) ($statusCounts['expired'] ?? 0),
                ],
                'barbers_online' => $barbersOnline,
                'online_barbers' => $onlineBarbers,
                'recent_orders' => OrderResource::collection(
                    Order::with(['customer', 'barber', 'items.service'])
                        ->orderBy('created_at', 'desc')
                        ->take(10)
                        ->get()
                ),
            ],
            'message' => 'Data dashboard berhasil dimuat.',
        ]);
    }

    public function cancelOrder(int $id, Request $request): JsonResponse
    {
        $order = Order::findOrFail($id);

        if (in_array($order->status, ['completed', 'canceled', 'expired'])) {
            return response()->json([
                'success' => false,
                'message' => "Tidak bisa membatalkan order dengan status '{$order->status}'.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $order->update([
            'status' => 'canceled',
            'canceled_by' => 'admin',
            'cancel_reason' => $request->reason ?? 'Dibatalkan oleh admin',
            'canceled_at' => now(),
        ]);

        $order->load(['customer', 'barber']);

        if ($order->customer && !empty($order->customer->fcm_token)) {
            try {
                SendPushNotificationJob::dispatch(
                    $order->customer,
                    'Pesanan Dibatalkan',
                    'Mohon maaf, pesanan Anda dibatalkan oleh Admin. Anda dapat melakukan pemesanan ulang melalui aplikasi CUKON.',
                    ['order_id' => (string) $order->id, 'type' => 'order_canceled']
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification admin cancelOrder to customer failed: '.$e->getMessage());
            }
        }

        if ($order->barber && !empty($order->barber->fcm_token)) {
            try {
                SendPushNotificationJob::dispatch(
                    $order->barber,
                    'Pesanan Dibatalkan',
                    'Pesanan telah dibatalkan oleh Admin. Anda kini kembali berstatus online dan siap menerima pesanan berikutnya.',
                    ['order_id' => (string) $order->id, 'type' => 'order_canceled']
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification admin cancelOrder to barber failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order->fresh()),
            'message' => 'Pesanan berhasil dibatalkan oleh admin.',
        ]);
    }

    public function reassign(Request $request, $id): JsonResponse
    {
        $request->validate([
            'barber_id' => 'required|exists:users,id',
        ]);

        $orderId = is_numeric($id) ? (int) $id : (int) $request->route('id', $request->route('order', $id));
        $barber = User::where('role', 'barber')
            ->with('barberProfile')
            ->findOrFail((int) $request->barber_id);

        if ($barber->barberProfile?->availability_status !== 'online') {
            $totalBarbers = User::where('role', 'barber')->count();
            $message = $totalBarbers > 1
                ? "Barber {$barber->name} sedang offline dan tidak dapat ditugaskan, Silahkan pilh Barber lain yang sedang Online."
                : "Barber {$barber->name} sedang offline dan tidak dapat ditugaskan.";

            return response()->json([
                'success' => false,
                'message' => $message,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $assignment = DB::transaction(function () use ($orderId, $barber, $request) {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'searching' || $order->barber_id !== null) {
                return [
                    'status' => $order->status,
                    'barber_id' => $order->barber_id,
                ];
            }

            $order->update([
                'barber_id' => $barber->id,
            ]);

            $order->statusLogs()->create([
                'from_status' => 'searching',
                'to_status' => 'searching',
                'changed_by' => auth()->id() ?? $request->user()?->id,
                'note' => 'Ditugaskan oleh Admin ke '.$barber->name.' (Menunggu Konfirmasi)',
            ]);

            return true;
        });

        if ($assignment !== true) {
            if ($assignment['status'] !== 'searching') {
                $message = "Pesanan tidak dapat ditugaskan karena statusnya sudah '{$assignment['status']}'.";
            } else {
                $message = 'Pesanan sudah ditugaskan dan sedang menunggu konfirmasi barber.';
            }

            return response()->json([
                'success' => false,
                'message' => $message,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $orderWithItems = Order::with(['items.service', 'customer', 'barber'])->findOrFail($orderId);
            broadcast(new OrderCreated($orderWithItems, [$barber->id]));
        } catch (\Throwable $e) {
            Log::warning('Broadcast OrderCreated failed: '.$e->getMessage());
        }

        $orderNum = '#' . str_pad($orderId, 7, '0', STR_PAD_LEFT);
        $custName = $orderWithItems->customer?->name ?? 'Pelanggan';
        $serviceName = $orderWithItems->items->first()?->service?->name ?? 'Layanan Cukur';

        // 1. Push notification to the ASSIGNED barber only
        if ($barber && !empty($barber->fcm_token)) {
            try {
                SendPushNotificationJob::dispatch(
                    $barber,
                    'Penugasan Pesanan Baru',
                    "Admin telah menugaskan Anda untuk pesanan {$orderNum} dari {$custName} ({$serviceName}). Silakan buka CUKON untuk melihat detail dan konfirmasi pesanan.",
                    ['order_id' => (string) $orderId, 'type' => 'new_order']
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification admin reassign to barber failed: '.$e->getMessage());
            }
        }

        // 2. Push notification to Customer (Memberitahu bahwa kapster telah ditugaskan oleh admin)
        if ($orderWithItems->customer && !empty($orderWithItems->customer->fcm_token)) {
            try {
                SendPushNotificationJob::dispatch(
                    $orderWithItems->customer,
                    'Kapster Telah Ditugaskan',
                    "Admin telah menugaskan Kapster {$barber->name} untuk pesanan Anda {$orderNum}. Menunggu konfirmasi kapster.",
                    ['order_id' => (string) $orderId, 'type' => 'barber_assigned']
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification admin reassign to customer failed: '.$e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'data' => new OrderResource(Order::with(['customer', 'barber', 'items.service', 'statusLogs'])->findOrFail($orderId)),
            'message' => "Pesanan berhasil ditugaskan ke {$barber->name}. Menunggu konfirmasi barber.",
        ]);
    }
}
