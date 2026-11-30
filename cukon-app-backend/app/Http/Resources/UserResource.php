<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $photo = !empty($this->photo_url) ? (string) $this->photo_url : null;

        return [
            'id' => $this->id,
            'name' => $this->name ?? '',
            'phone' => $this->phone ?? '',
            'email' => $this->email ?? '',
            'role' => $this->role ?? 'customer',
            'status' => $this->status ?? 'active',
            'photo_url' => $photo ?? '',
            'avatar' => $photo,
            'avatar_url' => $photo,
            'profile_photo_url' => $photo,
            'must_change_password' => (bool) ($this->must_change_password ?? false),
            'customer_profile' => $this->whenLoaded('customerProfile', fn () => $this->customerProfile),
            'barber_profile' => $this->whenLoaded('barberProfile', fn () => $this->barberProfile),
            'created_at' => $this->created_at,
        ];
    }
}
