<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'barber_id' => $this->barber_id,
            'customer' => new UserResource($this->whenLoaded('customer')),
            'barber' => new BarberResource($this->whenLoaded('barber')),
            'review' => new BarberReviewResource($this->whenLoaded('review')),
            'is_reviewed' => $this->relationLoaded('review') ? $this->review !== null : $this->review()->exists(),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'products' => OrderProductResource::collection($this->whenLoaded('products')),
            'address_lat' => $this->address_lat,
            'address_lng' => $this->address_lng,
            'address_detail' => $this->address_detail,
            'barber_lat' => $this->barber_lat ?? $this->barber?->barberProfile?->last_lat,
            'barber_lng' => $this->barber_lng ?? $this->barber?->barberProfile?->last_lng,
            'service_price_subtotal' => $this->service_price_subtotal,
            'travel_fee' => $this->travel_fee,
            'total_price' => $this->total_price,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'created_at' => $this->created_at,
            'accepted_at' => $this->accepted_at,
            'started_at' => $this->started_at,
            'completed_at' => $this->completed_at,
            'canceled_at' => $this->canceled_at,
            'canceled_by' => $this->canceled_by,
            'cancel_reason' => $this->cancel_reason,
            'cancellation_fee_owed' => $this->cancellation_fee_owed,
            'status_logs' => $this->whenLoaded('statusLogs'),
        ];
    }
}
