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

        return response()->json(['message' => 'Location synced successfully']);
    }
}
