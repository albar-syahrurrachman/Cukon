<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isModel = $this->resource instanceof \Illuminate\Database\Eloquent\Model;

        return [
            'id' => $isModel ? $this->id : ($this->resource['id'] ?? null),
            'name' => ($isModel ? $this->name : ($this->resource['name'] ?? '')) ?? '',
            'phone' => ($isModel ? $this->phone : ($this->resource['phone'] ?? '')) ?? '',
            'email' => ($isModel ? $this->email : ($this->resource['email'] ?? '')) ?? '',
            'role' => ($isModel ? $this->role : ($this->resource['role'] ?? 'customer')) ?? 'customer',
            'status' => ($isModel ? $this->status : ($this->resource['status'] ?? 'active')) ?? 'active',
            'photo_url' => ($isModel ? $this->photo_url : ($this->resource['photo_url'] ?? '')) ?? '',
            'must_change_password' => (bool) ($isModel ? $this->must_change_password : ($this->resource['must_change_password'] ?? false)),
            'customer_profile' => $isModel
                ? $this->whenLoaded('customerProfile', fn () => $this->customerProfile)
                : ($this->resource['customer_profile'] ?? null),
            'barber_profile' => $isModel
                ? $this->whenLoaded('barberProfile', fn () => $this->barberProfile)
                : ($this->resource['barber_profile'] ?? null),
            'created_at' => $isModel ? $this->created_at : ($this->resource['created_at'] ?? null),
        ];
    }
}
