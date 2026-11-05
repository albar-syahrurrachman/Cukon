<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class BarberLocationController extends Controller
{
    public function sync(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        Redis::geoadd('barbers:locations', $request->lng, $request->lat, auth()->id());

        $user = auth()->user();
        if ($user && $user->barberProfile) {
            $user->barberProfile->update([
                'last_lat' => $request->lat,
                'last_lng' => $request->lng,
            ]);
        }

        return response()->json(['message' => 'Location synced successfully']);
    }
}
