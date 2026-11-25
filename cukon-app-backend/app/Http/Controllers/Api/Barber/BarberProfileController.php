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
        private readonly HubAuthService $hubAuthService,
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
        $photoUrl = null;

        // 1. Sync to Hub Auth if user has centralized uuid
        if (!empty($user->uuid)) {
            try {
                $result = $this->hubAuthService->updateAvatar($user->uuid, $request->file('photo'));
                if (($result['success'] ?? false) && !empty($result['data'])) {
                    $data = $result['data'];
                    $photoUrl = $data['avatar']
                        ?? $data['profile_photo_url']
                        ?? $data['avatar_url']
                        ?? $data['photo_url']
                        ?? null;
                }
            } catch (\Throwable $e) {
                Log::warning('HubAuth barber avatar sync failed: ' . $e->getMessage());
            }
        }

        // 2. Direct web upload fallback (guaranteed direct HTTP access without symlinks)
        if (empty($photoUrl)) {
            $file = $request->file('photo');
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $fileName = 'barber_' . $user->id . '_' . time() . '.' . $extension;
            $uploadDir = public_path('uploads/profile-photos');
            if (!file_exists($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $file->move($uploadDir, $fileName);
            $photoUrl = url('uploads/profile-photos/' . $fileName);

            try {
                $storageDir = storage_path('app/public/profile-photos');
                if (!file_exists($storageDir)) {
                    @mkdir($storageDir, 0755, true);
                }
                @copy($uploadDir . '/' . $fileName, $storageDir . '/' . $fileName);
            } catch (\Throwable) {}
        }

        $user->photo_url = $photoUrl;
        $user->save();

        $freshUser = $user->fresh(['barberProfile']);

        return response()->json([
            'success' => true,
            'data' => new UserResource($freshUser),
            'photo_url' => $photoUrl,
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
