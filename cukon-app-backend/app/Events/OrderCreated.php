<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order,
        public array $barberIds,
    ) {}

    public function broadcastOn(): array
    {
        return collect($this->barberIds)
            ->map(fn (int $id) => new Channel("private-barber.{$id}"))
            ->push(new PrivateChannel('admin.dashboard'))
            ->toArray();
    }

    public function broadcastAs(): string
    {
        return 'OrderCreated';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'customer' => [
                'name' => $this->order->customer?->name,
                'phone' => $this->order->customer?->phone,
                'photo_url' => $this->order->customer?->photo_url,
            ],
            'address_detail' => $this->order->address_detail,
            'address_lat' => $this->order->address_lat,
            'address_lng' => $this->order->address_lng,
            'total_price' => $this->order->total_price,
            'service_price_subtotal' => $this->order->service_price_subtotal,
            'items' => $this->order->items->map(fn ($i) => [
                'service_id' => $i->service_id,
                'service_name' => $i->service->name ?? null,
                'price_at_order' => $i->price_at_order,
            ]),
        ];
    }
}
