<?php

namespace App\Http\Controllers\Api\Barber;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\HubAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BarberProfileController extends Controller
{
    public function __construct(
        private readonly ?HubAuthService $hubAuthService = null,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('barberProfile');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'Profil barber.',
        ]);
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'photo.required' => 'File foto wajib dipilih.',
            'photo.image' => 'File harus berupa format gambar valid.',
            'photo.mimes' => 'Format foto yang didukung: JPEG, PNG, JPG, atau WEBP.',
            'photo.max' => 'Ukuran foto profil maksimal 5MB.',
        ]);

        $user = $request->user();

        // 1. Sync to Hub Auth if user has centralized uuid
        $hubAuthSuccess = false;
        if (!empty($user->uuid) && $this->hubAuthService !== null) {
            try {
                $result = $this->hubAuthService->updateAvatarInternally($user->uuid, $request->file('photo'));
                if ($result['success'] && !empty($result['data']['avatar'])) {
                    $user->photo_url = $result['data']['avatar'];
                    $user->save();
                    $hubAuthSuccess = true;
                }
            } catch (\Throwable $e) {
                Log::warning('HubAuth barber avatar sync failed: ' . $e->getMessage());
            }
        }

        // 2. Fallback to local storage (or if HubAuth is offline/not used)
        if (!$hubAuthSuccess) {
            $path = $request->file('photo')->store('profile-photos', 'public');

            // Ensure direct file availability in public/storage for Hostinger shared hosting
            try {
                $destination = public_path('storage/profile-photos/' . basename($path));
                if (!file_exists(dirname($destination))) {
                    @mkdir(dirname($destination), 0755, true);
                }
                @copy(storage_path('app/public/' . $path), $destination);
            } catch (\Throwable) {}

            $user->photo_url = $path;
            $user->save();
        }

        $freshUser = $user->fresh(['barberProfile']);

        return response()->json([
            'success' => true,
            'data' => new UserResource($freshUser),
            'photo_url' => $freshUser->photo_url,
            'message' => 'Foto profil berhasil diperbarui.',
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'photo' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $user = $request->user();

        if ($request->hasFile('photo')) {
            return $this->updatePhoto($request);
        }

        if (!empty($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (!empty($validated['phone'])) {
            $user->phone = $validated['phone'];
        }
        $user->save();

        return response()->json([
            'success' => true,
            'data' => new UserResource($user->fresh(['barberProfile'])),
            'message' => 'Profil barber berhasil diperbarui.',
        ]);
    }
}
