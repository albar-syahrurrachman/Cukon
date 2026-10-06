<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Service;
use App\Models\User;

class PricingService
{
    public function __construct(
        private readonly DistanceService $distanceService,
        private readonly SettingsService $settingsService,
    ) {}

    /**
     * Calculate the estimated price for an order.
     *
     * Returns breakdown: service_subtotal, travel_fee, total_price,
     * distance_km, within_radius, max_radius_km, loyalty_discount (if applicable).
     */
    public function estimate(array $data, ?User $user = null): array
    {
        $serviceIds = $data['service_ids'];
        $services = Service::whereIn('id', $serviceIds)
            ->where('is_active', true)
            ->get();

        $serviceSubtotal = (float) $services->sum('price');

        // Get settings
        $travelFeePerKm = $this->settingsService->getTravelFeePerKm();
        $maxRadiusKm = $this->settingsService->getMaxServiceRadiusKm();

        $customerLat = (float) $data['lat'];
        $customerLng = (float) $data['lng'];

        // Hitung jarak dari barber online terdekat (prioritas) atau default center
        $nearestBarber = $this->distanceService->findNearestBarberCoords($customerLat, $customerLng);

        if ($nearestBarber !== null) {
            $distanceKm = $nearestBarber['distance_km'];
        } else {
            // Fallback: gunakan default center (Jakarta) jika tidak ada barber online
            $center = $this->distanceService->getDefaultCenter();
            $distanceKm = $this->distanceService->haversineDistance(
                $center['lat'], $center['lng'],
                $customerLat, $customerLng,
            );
        }

        $withinRadius = $distanceKm <= $maxRadiusKm;

        // Travel fee = jarak × tarif per km
        $travelFee = $distanceKm * $travelFeePerKm;
        $travelFee = (int) round($travelFee / 100) * 100; // round to nearest 100

        // VIP Membership check
        $isVip = false;
        $vipMembershipName = null;
        $travelFeeDiscount = 0;
        $serviceDiscount = 0;

        if ($user !== null) {
            $activeMembership = $user->activeMembership()->with('membership')->first();
            if ($activeMembership && $activeMembership->membership) {
                $plan = $activeMembership->membership;
                $isVip = true;
                $vipMembershipName = $plan->name;

                if ($plan->free_travel_fee) {
                    $travelFeeDiscount = $travelFee;
                    $travelFee = 0;
                }

                if ($plan->discount_percentage > 0) {
                    $serviceDiscount = round(($serviceSubtotal * $plan->discount_percentage) / 100);
                }
            }
        }

        // Calculate loyalty discount if applicable
        $discountFromPoints = 0;
        $pointsRedeemed = (int) ($data['points_redeemed'] ?? 0);

        if ($pointsRedeemed > 0) {
            $pointValue = $this->settingsService->getLoyaltyPointValueIdr();
            $discountFromPoints = $pointsRedeemed * $pointValue;

            // Tidak boleh melebihi subtotal layanan
            if ($discountFromPoints > $serviceSubtotal) {
                $discountFromPoints = (int) $serviceSubtotal;
                $pointsRedeemed = (int) floor($discountFromPoints / $pointValue);
                $discountFromPoints = $pointsRedeemed * $pointValue;
            }
        }

        $effectiveServiceSubtotal = max(0, $serviceSubtotal - $discountFromPoints - $serviceDiscount);

        // Product subtotal (jika ada)
        $productSubtotal = 0;
        $productIds = $data['product_ids'] ?? [];
        $productQuantities = $data['product_quantities'] ?? [];

        if (! empty($productIds)) {
            $products = Product::whereIn('id', $productIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            foreach ($productIds as $pid) {
                $qty = $productQuantities[$pid] ?? 1;
                $product = $products->get($pid);

                if ($product) {
                    $productSubtotal += (float) $product->price * $qty;
                }
            }
        }

        $totalPrice = $effectiveServiceSubtotal + $travelFee + $productSubtotal;
        $totalPrice = (int) round($totalPrice / 100) * 100; // round to nearest 100

        return [
            'service_subtotal' => $serviceSubtotal,
            'travel_fee' => $travelFee,
            'product_subtotal' => $productSubtotal,
            'loyalty_discount' => $discountFromPoints,
            'points_redeemed' => $pointsRedeemed,
            'total_price' => $totalPrice,
            'distance_km' => round($distanceKm, 2),
            'within_radius' => $withinRadius,
            'max_radius_km' => $maxRadiusKm,
            'travel_fee_per_km' => $travelFeePerKm,
            'is_vip' => $isVip,
            'vip_membership_name' => $vipMembershipName,
            'travel_fee_discount' => $travelFeeDiscount,
            'service_discount' => $serviceDiscount,
        ];
    }

    /**
     * Calculate travel fee for a specific customer location and optional barber location.
     * Used during actual order creation, not estimation.
     */
    public function calculateTravelFee(float $customerLat, float $customerLng, ?float $barberLat = null, ?float $barberLng = null): float
    {
        $travelFeePerKm = $this->settingsService->getTravelFeePerKm();
        $maxRadiusKm = $this->settingsService->getMaxServiceRadiusKm();

        // Jika ada koordinat barber, hitung jarak dari barber ke customer
        if ($barberLat !== null && $barberLng !== null) {
            $distanceKm = $this->distanceService->haversineDistance(
                $barberLat,
                $barberLng,
                $customerLat,
                $customerLng,
            );
        } else {
            // Cari barber online terdekat, fallback ke default center
            $nearestBarber = $this->distanceService->findNearestBarberCoords($customerLat, $customerLng);

            if ($nearestBarber !== null) {
                $distanceKm = $nearestBarber['distance_km'];
            } else {
                $center = $this->distanceService->getDefaultCenter();
                $distanceKm = $this->distanceService->haversineDistance(
                    $center['lat'], $center['lng'],
                    $customerLat, $customerLng,
                );
            }
        }

        // Check radius
        if ($distanceKm > $maxRadiusKm) {
            throw new \RuntimeException(
                'Lokasi Anda di luar jangkauan layanan. Jarak maksimal '.$maxRadiusKm.' km.',
                422,
            );
        }

        $travelFee = $distanceKm * $travelFeePerKm;

        return (int) round($travelFee / 100) * 100;
    }
}
