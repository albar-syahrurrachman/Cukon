<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => (float) $this->price,
            'stock' => (int) $this->stock,
            'photo_url' => $this->photo_url,
            'is_active' => (bool) $this->is_active,
            'total_sold' => (int) ($this->total_sold ?? 0),
            'orders_count' => (int) ($this->order_products_count ?? 0),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
