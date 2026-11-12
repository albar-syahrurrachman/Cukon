<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'category_label' => $this->category_label ?? $this->category,
            'name' => $this->name,
            'price' => (float) $this->price,
            'estimated_duration_minutes' => (int) $this->estimated_duration_minutes,
            'is_active' => (bool) $this->is_active,
            'orders_count' => (int) ($this->order_items_count ?? 0),
        ];
    }
}
