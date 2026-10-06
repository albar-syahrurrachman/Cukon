<?php

namespace App\Services;

use App\Models\BarberProfile;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DistanceService
{
    private const EARTH_RADIUS_KM = 6371;

    /** Jakarta default center (matches mock coords in Flutter app) */
    private const DEFAULT_CENTER_LAT = -6.2088;

    private const DEFAULT_CENTER_LNG = 106.8456;

    /**
     * Get the default operational center coordinates.
     * In production, this should be set via settings table (default_center_lat/lng).
     */
    public function getDefaultCenter(): array
    {
        try {
            $lat = (float) Setting::getValue('default_center_lat', (string) self::DEFAULT_CENTER_LAT);
            $lng = (float) Setting::getValue('default_center_lng', (string) self::DEFAULT_CENTER_LNG);

            return ['lat' => $lat, 'lng' => $lng];
        } catch (\Throwable) {
            return ['lat' => self::DEFAULT_CENTER_LAT, 'lng' => self::DEFAULT_CENTER_LNG];
        }
    }

    /**
     * Find the nearest online barber to a customer location.
     * Returns coordinates or null if no barber is online.
     */
    public function findNearestBarberCoords(float $customerLat, float $customerLng): ?array
    {
        try {
            $barbers = BarberProfile::where('availability_status', 'online')
                ->whereNotNull('last_lat')
                ->whereNotNull('last_lng')
                ->get(['user_id', 'last_lat', 'last_lng']);

            if ($barbers->isEmpty()) {
                return null;
            }

            $nearest = null;
            $minDistance = PHP_FLOAT_MAX;

            foreach ($barbers as $barber) {
                $distance = $this->haversineDistance(
                    $customerLat, $customerLng,
                    (float) $barber->last_lat, (float) $barber->last_lng,
                );

                if ($distance < $minDistance) {
                    $minDistance = $distance;
                    $nearest = $barber;
                }
            }

            if ($nearest) {
                return [
                    'lat' => (float) $nearest->last_lat,
                    'lng' => (float) $nearest->last_lng,
                    'distance_km' => round($minDistance, 2),
                ];
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Calculate straight-line distance using Haversine formula.
     * This is used for all initial estimates and radius filtering (free, no API cost).
     */
    public function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Get estimated road distance in km.
     *
     * Priority: Google Distance Matrix API → Haversine × 1.3 correction factor.
     * Google API is called only once per calculation (not per GPS ping).
     */
    public function estimatedRoadDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $haversine = $this->haversineDistance($lat1, $lng1, $lat2, $lng2);

        try {
            $googleApiKey = config('services.google_maps.key');

            if (! $googleApiKey) {
                return $this->fallbackHaversine($haversine);
            }

            $response = Http::timeout(5)->get(
                'https://maps.googleapis.com/maps/api/distancematrix/json',
                [
                    'origins' => "{$lat1},{$lng1}",
                    'destinations' => "{$lat2},{$lng2}",
                    'key' => $googleApiKey,
                    'mode' => 'driving',
                ],
            );

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['rows'][0]['elements'][0]['distance']['value'])) {
                    // Distance in meters, convert to km
                    return $data['rows'][0]['elements'][0]['distance']['value'] / 1000;
                }

                Log::warning('Distance Matrix API returned unexpected structure', [
                    'response' => $data,
                ]);
            } else {
                Log::warning('Distance Matrix API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Distance Matrix API exception, using Haversine fallback: '.$e->getMessage());
        }

        return $this->fallbackHaversine($haversine);
    }

    /**
     * Check if location is within service radius.
     */
    public function isWithinRadius(float $customerLat, float $customerLng, float $barberLat, float $barberLng, float $maxRadiusKm): bool
    {
        $distance = $this->haversineDistance($customerLat, $customerLng, $barberLat, $barberLng);

        return $distance <= $maxRadiusKm;
    }

    /**
     * Haversine × 1.3 correction factor to approximate road distance.
     */
    private function fallbackHaversine(float $haversineKm): float
    {
        return round($haversineKm * 1.3, 2);
    }
}
