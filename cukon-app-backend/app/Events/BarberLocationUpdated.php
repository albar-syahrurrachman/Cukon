<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BarberLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public float $lat,
        public float $lng,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("private-order.{$this->order->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'BarberLocationUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'latitude' => $this->lat,
            'longitude' => $this->lng,
            'timestamp' => now()->toISOString(),
        ];
    }
}
