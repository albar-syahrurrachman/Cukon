<?php

namespace App\Services;

use App\Events\OrderCreated;
use App\Events\OrderStatusUpdated;
use App\Jobs\CalculatePlatformFeeJob;
use App\Models\CancellationDebt;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use RuntimeException;

class DispatchService
{
    public function __construct(
        protected WalletService $walletService
    ) {}

    public function transitionToSearching(Order $order): void
    {
        $this->markSearching($order);
        $this->broadcastSearching($order);
    }

    // DB write + status log; call inside the create-order transaction
    public function markSearching(Order $order): void
    {
        $order->update(['status' => 'searching']);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => 'created',
            'to_status' => 'searching',
            'changed_by' => null,
            'note' => 'transisi otomatis sistem',
        ]);
    }

    // Broadcasts; call after the create-order transaction commits
    public function broadcastSearching(Order $order): void
    {
        try {
            broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
        } catch (\Throwable $e) {
            Log::warning('Broadcast OrderStatusUpdated (searching) failed: '.$e->getMessage());
        }

        $barberIds = $this->getOnlineBarberIds($order);

        if (! empty($barberIds)) {
            try {
                $orderWithItems = $order->fresh(['items.service', 'customer']);
                broadcast(new OrderCreated($orderWithItems, $barberIds));
            } catch (\Throwable $e) {
                Log::warning('Broadcast OrderCreated failed: '.$e->getMessage());
            }
        }
    }

    public function acceptOrder(int $orderId, User $barber): Order
    {
        $lockKey = "order-lock:{$orderId}";

        $lock = Cache::lock($lockKey, 5);

        if (! $lock->get()) {
            throw new RuntimeException('Order sedang diproses. Silakan coba lagi.', 409);
        }

        try {
            $order = DB::transaction(function () use ($orderId, $barber) {
                $order = Order::with(['items.service', 'customer', 'barber'])
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->status !== 'searching') {
                    throw new RuntimeException('Order sudah diambil barber lain atau status berubah.', 409);
                }
                if ($order->barber_id !== null && (int) $order->barber_id !== (int) $barber->id) {
                    throw new RuntimeException('Order ini ditugaskan kepada barber lain.', 409);
                }

                $order->update([
                    'status' => 'accepted',
                    'barber_id' => $barber->id,
                    'accepted_at' => now(),
                ]);
                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => 'searching',
                    'to_status' => 'accepted',
                    'changed_by' => $barber->id,
                    'note' => null,
                ]);

                return $order->fresh(['items.service', 'customer', 'barber']);
            });

            try {
                broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
            } catch (\Throwable $e) {
                Log::warning('Broadcast OrderStatusUpdated failed: '.$e->getMessage());
            }

            return $order;
        } finally {
            $lock->release();
        }
    }

    public function updateStatus(Order $order, string $newStatus): Order
    {
        $fromStatus = $order->status;

        $this->validateTransition($fromStatus, $newStatus);

        DB::transaction(function () use ($order, $newStatus, $fromStatus) {
            $fields = ['status' => $newStatus];

            if ($newStatus === 'on_the_way') {
                $fields['started_at'] = now();
            }

            if ($newStatus === 'completed') {
                $fields['completed_at'] = now();
                $fields['payment_status'] = 'paid';
            }

            $updated = Order::whereKey($order->id)
                ->where('status', $fromStatus)
                ->update($fields);

            if ($updated === 0) {
                throw new RuntimeException('Status pesanan sudah berubah, silakan muat ulang.', 409);
            }

            $order->refresh();

            if ($newStatus === 'completed' && $order->payment_method === 'wallet') {
                $this->walletService->payoutOrder($order);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'changed_by' => auth()->id(),
                'note' => null,
            ]);
        });

        if ($newStatus === 'completed') {
            CalculatePlatformFeeJob::dispatchSync($order);
        }

        $order->load('barber');

        try {
            broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
        } catch (\Throwable) {
            // broadcast failure doesn't block
        }

        return $order;
    }

    public function cancelOrder(Order $order, User $canceledBy, string $reason, string $cancelType): Order
    {
        $fromStatus = $order->status;

        if ($cancelType === 'customer') {
            return $this->cancelByCustomer($order, $canceledBy, $reason, $fromStatus);
        }

        return $this->cancelByBarber($order, $canceledBy, $reason, $fromStatus);
    }

    private function cancelByCustomer(Order $order, User $customer, string $reason, string $fromStatus): Order
    {
        $lockKey = "order-lock:{$order->id}";
        $lock = Cache::lock($lockKey, 5);

        if (! $lock->get()) {
            throw new RuntimeException('Order sedang diproses. Silakan coba lagi.', 409);
        }

        try {
            if (! in_array($fromStatus, ['searching', 'accepted', 'on_the_way'])) {
                throw new RuntimeException(
                    "Tidak bisa membatalkan order dengan status '{$fromStatus}'.",
                    422,
                );
            }

            $cancellationFee = 0;

            if ($fromStatus === 'on_the_way') {
                $travelFee = (float) $order->travel_fee;

                if ($travelFee > 0) {
                    $cancellationFee = $travelFee;
                } else {
                    $cancellationFee = 10000;
                }
            }

            DB::transaction(function () use ($order, $fromStatus, $customer, $reason, $cancellationFee) {
                $updated = Order::whereKey($order->id)
                    ->where('status', $fromStatus)
                    ->update([
                        'status' => 'canceled',
                        'canceled_by' => 'customer',
                        'cancel_reason' => $reason,
                        'canceled_at' => now(),
                        'cancellation_fee_owed' => $cancellationFee,
                    ]);

                if ($updated === 0) {
                    throw new RuntimeException('Status pesanan sudah berubah, silakan muat ulang.', 409);
                }

                if ($order->payment_method === 'wallet') {
                    $this->walletService->cancelOrder($order);
                }

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'canceled',
                    'changed_by' => $customer->id,
                    'note' => $reason,
                ]);

                if ($cancellationFee > 0 && $order->barber_id && $order->payment_method !== 'wallet') {
                    CancellationDebt::create([
                        'customer_id' => $order->customer_id,
                        'original_order_id' => $order->id,
                        'aggrieved_barber_id' => $order->barber_id,
                        'amount' => $cancellationFee,
                        'is_settled' => false,
                    ]);
                }
            });
        } finally {
            $lock->release();
        }

        try {
            broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
        } catch (\Throwable) {
            // broadcast failure doesn't block
        }

        return $order;
    }

    private function cancelByBarber(Order $order, User $barber, string $reason, string $fromStatus): Order
    {
        if ($fromStatus !== 'accepted') {
            throw new RuntimeException(
                "Barber hanya bisa membatalkan order dengan status 'accepted'.",
                422,
            );
        }

        DB::transaction(function () use ($order, $barber, $reason, $fromStatus) {
            $updated = Order::whereKey($order->id)
                ->where('status', $fromStatus)
                ->update([
                    'status' => 'canceled',
                    'canceled_by' => 'barber',
                    'cancel_reason' => $reason,
                    'canceled_at' => now(),
                    'cancellation_fee_owed' => 0,
                ]);

            if ($updated === 0) {
                throw new RuntimeException('Status pesanan sudah berubah, silakan muat ulang.', 409);
            }

            if ($order->payment_method === 'wallet') {
                $this->walletService->cancelOrder($order);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => 'canceled',
                'changed_by' => $barber->id,
                'note' => $reason,
            ]);
        });

        try {
            broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
        } catch (\Throwable) {
            // broadcast failure doesn't block
        }

        return $order;
    }

    private function validateTransition(string $from, string $to): void
    {
        $allowed = [
            'on_the_way' => ['accepted'],
            'in_progress' => ['on_the_way'],
            'completed' => ['in_progress'],
        ];

        $validFrom = $allowed[$to] ?? [];

        if (! in_array($from, $validFrom)) {
            throw new RuntimeException(
                "Status tidak valid: tidak bisa dari '{$from}' ke '{$to}'.",
                422,
            );
        }
    }

    private function getOnlineBarberIds(Order $order): array
    {
        try {
            if (!$order->address_lat || !$order->address_lng) {
                return Redis::smembers('barbers:online');
            }

            $nearbyBarbers = Redis::georadius(
                'barbers:locations',
                $order->address_lng,
                $order->address_lat,
                10,
                'km'
            );

            $onlineBarbers = Redis::smembers('barbers:online');
            
            return array_values(array_intersect($nearbyBarbers, $onlineBarbers));
        } catch (\Throwable $e) {
            Log::error('Georadius dispatch failed: '.$e->getMessage());
            return [];
        }
    }
}
