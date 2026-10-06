<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberProfile');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'Profil barber.',
        ]);
    }
}
