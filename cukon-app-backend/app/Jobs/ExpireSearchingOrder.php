<?php

namespace App\Jobs;

use App\Events\OrderStatusUpdated;
use App\Jobs\SendPushNotificationJob;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExpireSearchingOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 30;

    public int $tries = 1;

    public function handle(): void
    {
        $timeoutSeconds = Setting::getInt('order_accept_timeout_seconds', 120);

        $overdueOrders = Order::where('status', 'searching')
            ->where('created_at', '<', now()->subSeconds($timeoutSeconds))
            ->get();

        foreach ($overdueOrders as $order) {
            $order->update([
                'status' => 'expired',
                'canceled_by' => 'system',
                'cancel_reason' => 'Order tidak diterima dalam waktu yang ditentukan.',
                'canceled_at' => now(),
            ]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => 'searching',
                'to_status' => 'expired',
                'changed_by' => null,
                'note' => 'Auto-expired after '.$timeoutSeconds.'s timeout',
            ]);

            try {
                broadcast(new OrderStatusUpdated($order->fresh(['items', 'barber'])));
            } catch (\Throwable $e) {
                Log::warning('Broadcast OrderStatusUpdated (expired) failed: '.$e->getMessage());
            }

            // Push notification to Customer
            try {
                $customer = $order->customer;
                if ($customer && !empty($customer->fcm_token)) {
                    SendPushNotificationJob::dispatch(
                        $customer,
                        'Pesanan Dibatalkan',
                        'Mohon maaf, saat ini belum ada kapster yang dapat menerima pesanan Anda. Anda dapat melakukan pemesanan ulang melalui aplikasi CUKON.',
                        [
                            'order_id' => (string) $order->id,
                            'type' => 'order_expired',
                        ]
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Push notification expired order failed: '.$e->getMessage());
            }

            Log::info('Expired searching order: #'.$order->id);
        }
    }
}
