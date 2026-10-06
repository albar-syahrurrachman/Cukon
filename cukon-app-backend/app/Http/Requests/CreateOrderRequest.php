<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'product_quantities' => ['nullable', 'array'],
            'product_quantities.*' => ['integer', 'min:1'],
            'lat' => ['required', 'numeric', 'min:-90', 'max:90'],
            'lng' => ['required', 'numeric', 'min:-180', 'max:180'],
            'address_detail' => ['required', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:cash,transfer,wallet'],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
