<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InviteBarberRequest;
use App\Services\BarberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class BarberController extends Controller
{
    public function __construct(
        private readonly BarberService $barberService,
    ) {}

    public function invite(InviteBarberRequest $request): JsonResponse
    {
        $user = $this->barberService->invite($request->validated());

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'temp_password' => $user->temp_password ?? null,
            ],
            'message' => 'Akun barber berhasil dibuat. Password sementara: '.($user->temp_password ?? ''),
        ], Response::HTTP_CREATED);
    }
}
