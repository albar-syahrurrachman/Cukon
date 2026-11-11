<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BarberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->relationLoaded('barberProfile')
            ? $this->barberProfile
            : $this->barberProfile()->first();

        return [
            'id' => $this->id,
            'name' => $this->name ?? '',
            'phone' => $this->phone ?? '',
            'photo_url' => $this->photo_url ?? '',
            'availability_status' => $profile?->availability_status ?? 'offline',
            'rating_avg' => (float) ($profile?->rating_avg ?? 5.00),
            'rating_count' => (int) ($profile?->rating_count ?? 0),
            'last_lat' => $profile?->last_lat ? (float) $profile->last_lat : -7.134823,
            'last_lng' => $profile?->last_lng ? (float) $profile->last_lng : 108.2732828,
            'created_at' => $this->created_at,
        ];
    }
}
