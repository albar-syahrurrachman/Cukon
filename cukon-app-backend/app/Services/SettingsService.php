<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public function getInt(string $key, int $default = 0): int
    {
        return Setting::getInt($key, $default);
    }

    public function getFloat(string $key, float $default = 0.0): float
    {
        return Setting::getFloat($key, $default);
    }

    public function getTravelFeePerKm(): int
    {
        return $this->getInt('travel_fee_per_km', 3000);
    }

    public function getMaxServiceRadiusKm(): int
    {
        return $this->getInt('max_service_radius_km', 15);
    }

    public function getPlatformFeeRate(): float
    {
        return $this->getFloat('platform_fee_rate', 0.20);
    }

    public function getMaxOutstandingBalance(): int
    {
        return $this->getInt('max_outstanding_balance', 1000000);
    }

    public function getOrderAcceptTimeoutSeconds(): int
    {
        return $this->getInt('order_accept_timeout_seconds', 30);
    }

    public function getMaxSearchingWaitSeconds(): int
    {
        return $this->getInt('max_searching_wait_seconds', 900);
    }

    public function getNoShowWaitSeconds(): int
    {
        return $this->getInt('no_show_wait_seconds', 300);
    }

    public function getLoyaltyPointsPerIdr(): float
    {
        return $this->getFloat('loyalty_points_per_idr', 0.001);
    }

    public function getLoyaltyPointValueIdr(): int
    {
        return $this->getInt('loyalty_point_value_idr', 100);
    }

    public function getDefaultCenterLat(): float
    {
        return $this->getFloat('default_center_lat', -6.2088);
    }

    public function getDefaultCenterLng(): float
    {
        return $this->getFloat('default_center_lng', 106.8456);
    }
}
