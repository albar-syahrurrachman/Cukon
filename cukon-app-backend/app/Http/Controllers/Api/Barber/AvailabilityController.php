<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class AvailabilityController extends Controller
{
    public function __construct(
        protected SettingsService $settingsService,
    ) {}

    public function toggle(Request $request): JsonResponse
    {
        $request->validate(['status' => 'required|in:online,offline']);

        $user = $request->user();
        $profile = $user->barberProfile;

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profil barber tidak ditemukan.',
            ], 422);
        }

        if ($request->status === 'online') {
            $maxOutstanding = $this->settingsService->getMaxOutstandingBalance();

            if ($profile->outstanding_balance > $maxOutstanding) {
                return response()->json([
                    'success' => false,
                    'message' => 'Saldo tunggakan melebihi batas maksimum. Selesaikan pembayaran terlebih dahulu.',
                ], 422);
            }
        }

        $profile->update(['availability_status' => $request->status]);
        try {
            broadcast(new \App\Events\BarberAvailabilityUpdated(
                $user->id,
                $user->name,
                $request->status,
                $profile->last_lat,
                $profile->last_lng,
            ));
        } catch (\Throwable $e) {
            // Broadcasting is best-effort; availability is already saved.
        }

        try {
            if ($request->status === 'online') {
                Redis::sadd('barbers:online', $user->id);
            } else {
                Redis::srem('barbers:online', $user->id);
            }
        } catch (\Throwable) {
            // Redis not critical for the toggle itself
        }

        return response()->json([
            'success' => true,
            'data' => [
                'availability_status' => $profile->availability_status,
            ],
            'message' => $request->status === 'online'
                ? 'Status diubah menjadi Online.'
                : 'Status diubah menjadi Offline.',
        ]);
    }
}
