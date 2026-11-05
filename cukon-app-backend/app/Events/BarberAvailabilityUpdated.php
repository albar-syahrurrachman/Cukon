<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BarberAvailabilityUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $barberId,
        public string $name,
        public string $availabilityStatus,
        public float|string|null $lat,
        public float|string|null $lng,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin.dashboard'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'BarberAvailabilityUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'barber_id' => $this->barberId,
            'name' => $this->name,
            'availability_status' => $this->availabilityStatus,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ];
    }
}
