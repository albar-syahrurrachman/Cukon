<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BarberReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'customer_name' => static::censorName($this->customer?->name),
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'created_at' => $this->created_at,
        ];
    }

    public static function censorName(?string $fullName): string
    {
        if (! $fullName) {
            return 'Pelanggan';
        }

        $parts = array_values(array_filter(explode(' ', trim($fullName))));
        if (count($parts) <= 1) {
            return $parts[0] ?? 'Pelanggan';
        }

        $firstName = $parts[0];
        $secondInitial = strtoupper(substr($parts[1], 0, 1));

        return "{$firstName} {$secondInitial}.";
    }
}
