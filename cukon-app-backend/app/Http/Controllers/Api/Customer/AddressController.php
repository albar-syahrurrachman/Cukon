<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->orderBy('id', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $addresses,
            'message' => 'Daftar alamat berhasil dimuat.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'detail' => ['required', 'string'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'landmark' => ['nullable', 'string', 'max:255'],
        ]);

        $detail = $validated['detail'];
        $landmark = trim($validated['landmark'] ?? '');
        if ($landmark !== '') {
            $detail .= " (Patokan: {$landmark})";
        }

        $address = $request->user()->addresses()->create([
            'label' => $validated['label'],
            'detail' => $detail,
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $address,
            'message' => 'Alamat berhasil disimpan.',
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $request->user()->addresses()->findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Alamat berhasil dihapus.',
        ]);
    }
}
