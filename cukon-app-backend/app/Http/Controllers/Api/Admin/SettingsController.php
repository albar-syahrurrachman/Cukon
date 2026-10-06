<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Pengaturan sistem.',
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => 'Pengaturan berhasil diupdate.',
        ]);
    }
}
