<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'travel_fee_per_km' => ['nullable', 'integer', 'min:0'],
            'max_service_radius_km' => ['nullable', 'integer', 'min:1'],
            'platform_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'order_accept_timeout_seconds' => ['nullable', 'integer', 'min:10'],
            'max_searching_wait_seconds' => ['nullable', 'integer', 'min:60'],
            'no_show_wait_seconds' => ['nullable', 'integer', 'min:60'],
            'max_outstanding_balance' => ['nullable', 'integer', 'min:0'],
            'loyalty_points_per_idr' => ['nullable', 'numeric', 'min:0'],
            'loyalty_point_value_idr' => ['nullable', 'integer', 'min:1'],
            'default_center_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'default_center_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'stuck_order_alert_minutes' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
