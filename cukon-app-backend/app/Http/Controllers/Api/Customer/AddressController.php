<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\HubAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AddressController extends Controller
{
    public function __construct(
        protected HubAuthService $hubAuth
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Ecosystem sync: jika user terhubung ke Hub Auth, sinkronisasi 2 arah otomatis
        if (! empty($user->uuid)) {
            try {
                // 1. Dorong alamat lokal Cukon yang belum memiliki hub_address_id ke Hub Auth
                $unSynced = $user->addresses()->whereNull('hub_address_id')->get();
                foreach ($unSynced as $localAddr) {
                    $pushRes = $this->hubAuth->syncUserAddress($user->uuid, [
                        'label'          => $localAddr->label,
                        'detail'         => $localAddr->detail,
                        'address_text'   => $localAddr->detail,
                        'full_address'   => $localAddr->detail,
                        'alamat_lengkap' => $localAddr->detail,
                        'lat'            => $localAddr->lat,
                        'latitude'       => $localAddr->lat,
                        'lng'            => $localAddr->lng,
                        'longitude'      => $localAddr->lng,
                        'benchmark'      => $localAddr->benchmark,
                        'patokan'        => $localAddr->benchmark,
                        'landmark'       => $localAddr->benchmark,
                        'is_primary'     => (bool) $localAddr->is_primary,
                        'is_utama'       => (bool) $localAddr->is_primary,
                    ]);

                    if (($pushRes['success'] ?? false) && isset($pushRes['data']['id'])) {
                        $localAddr->update(['hub_address_id' => $pushRes['data']['id']]);
                    }
                }

                // 2. Tarik alamat dari Hub Auth (misal yang baru ditambahkan dari Trolia)
                $hubResult = $this->hubAuth->getUserAddresses($user->uuid);
                if (($hubResult['success'] ?? false) && is_array($hubResult['data'] ?? null)) {
                    foreach ($hubResult['data'] as $hubAddr) {
                        $hubId = $hubAddr['id'] ?? null;
                        if (! $hubId) {
                            continue;
                        }

                        $existing = $user->addresses()->where('hub_address_id', $hubId)->first();
                        $detail = $hubAddr['detail'] ?? ($hubAddr['full_address'] ?? ($hubAddr['alamat_lengkap'] ?? ($hubAddr['address_text'] ?? '')));
                        if (trim((string) $detail) === '') {
                            $detail = ($hubAddr['label'] ?? 'Alamat') . ' (Ekosistem)';
                        }

                        $lat = $hubAddr['lat'] ?? ($hubAddr['latitude'] ?? null);
                        $lng = $hubAddr['lng'] ?? ($hubAddr['longitude'] ?? null);
                        $benchmark = $hubAddr['benchmark'] ?? ($hubAddr['patokan'] ?? ($hubAddr['landmark'] ?? null));
                        $isPrimary = (bool) ($hubAddr['is_primary'] ?? ($hubAddr['is_utama'] ?? false));

                        if ($existing) {
                            $existing->update([
                                'label'      => $hubAddr['label'] ?? $existing->label,
                                'detail'     => $detail,
                                'lat'        => $lat ?? $existing->lat,
                                'lng'        => $lng ?? $existing->lng,
                                'benchmark'  => $benchmark ?? $existing->benchmark,
                                'is_primary' => $isPrimary,
                            ]);
                        } else {
                            $user->addresses()->create([
                                'hub_address_id' => $hubId,
                                'label'          => $hubAddr['label'] ?? 'Alamat Tersimpan',
                                'detail'         => $detail,
                                'lat'            => $lat,
                                'lng'            => $lng,
                                'benchmark'      => $benchmark,
                                'is_primary'     => $isPrimary,
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Cukon AddressController index sync warning: ' . $e->getMessage());
            }
        }

        $addresses = $user->addresses()
            ->orderBy('is_primary', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        // Format data agar ramah bagi aplikasi mobile (landmark alias)
        $mapped = $addresses->map(function ($addr) {
            $arr = $addr->toArray();
            $arr['landmark'] = $addr->benchmark ?? '';
            return $arr;
        });

        return response()->json([
            'success' => true,
            'data' => $mapped,
            'message' => 'Daftar alamat berhasil dimuat.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label'      => ['required', 'string', 'max:100'],
            'detail'     => ['required', 'string'],
            'lat'        => ['nullable', 'numeric'],
            'lng'        => ['nullable', 'numeric'],
            'landmark'   => ['nullable', 'string', 'max:255'],
            'benchmark'  => ['nullable', 'string', 'max:255'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $benchmark = trim($validated['benchmark'] ?? ($validated['landmark'] ?? ''));
        $detail = $validated['detail'];
        if ($benchmark !== '' && ! str_contains($detail, "(Patokan: {$benchmark})")) {
            $detail .= " (Patokan: {$benchmark})";
        }

        $user = $request->user();
        $isPrimary = (bool) ($validated['is_primary'] ?? false);

        if ($isPrimary) {
            $user->addresses()->update(['is_primary' => false]);
        }

        $address = $user->addresses()->create([
            'label'      => $validated['label'],
            'detail'     => $detail,
            'lat'        => $validated['lat'] ?? null,
            'lng'        => $validated['lng'] ?? null,
            'benchmark'  => $benchmark ?: null,
            'is_primary' => $isPrimary,
        ]);

        // Sinkronisasi otomatis ke Hub Auth ecosystem
        if (! empty($user->uuid)) {
            try {
                $hubRes = $this->hubAuth->syncUserAddress($user->uuid, [
                    'label'          => $validated['label'],
                    'detail'         => $detail,
                    'address_text'   => $detail,
                    'full_address'   => $detail,
                    'alamat_lengkap' => $detail,
                    'lat'            => $validated['lat'] ?? null,
                    'latitude'       => $validated['lat'] ?? null,
                    'lng'            => $validated['lng'] ?? null,
                    'longitude'      => $validated['lng'] ?? null,
                    'benchmark'      => $benchmark ?: null,
                    'patokan'        => $benchmark ?: null,
                    'landmark'       => $benchmark ?: null,
                    'is_primary'     => $isPrimary,
                    'is_utama'       => $isPrimary,
                ]);

                if (($hubRes['success'] ?? false) && isset($hubRes['data']['id'])) {
                    $address->update(['hub_address_id' => $hubRes['data']['id']]);
                }
            } catch (\Throwable $e) {
                Log::warning('Cukon AddressController store sync warning: ' . $e->getMessage());
            }
        }

        $resData = $address->fresh()->toArray();
        $resData['landmark'] = $address->benchmark ?? '';

        return response()->json([
            'success' => true,
            'data' => $resData,
            'message' => 'Alamat berhasil disimpan.',
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);
        $hubAddressId = $address->hub_address_id;
        $userUuid = $request->user()->uuid;

        $address->delete();

        if ($hubAddressId && ! empty($userUuid)) {
            try {
                $this->hubAuth->deleteUserAddress($userUuid, (int) $hubAddressId);
            } catch (\Throwable $e) {
                Log::warning('Cukon AddressController destroy sync warning: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Alamat berhasil dihapus.',
        ]);
    }
}
