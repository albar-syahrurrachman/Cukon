<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class ServicesController extends Controller
{
    public function index(): JsonResponse
    {
        $services = Service::withCount('orderItems')->orderBy('category')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => ServiceResource::collection($services),
            'message' => 'Daftar layanan berhasil dimuat.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:Haircut,Shaving,Styling,Potong Rambut,Cukur Kumis & Jenggot,Cukur Jenggot & Kumis,Penataan Rambut,Lainnya'],
            'price' => ['required', 'numeric', 'min:0'],
            'estimated_duration_minutes' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $service = Service::create([
            'name' => $request->name,
            'category' => $request->category,
            'price' => $request->price,
            'estimated_duration_minutes' => $request->estimated_duration_minutes,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'data' => new ServiceResource($service),
            'message' => 'Layanan berhasil ditambahkan.',
        ], Response::HTTP_CREATED);
    }

    public function show(int $id): JsonResponse
    {
        $service = Service::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new ServiceResource($service),
            'message' => 'Detail layanan.',
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $service = Service::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'in:Haircut,Shaving,Styling,Potong Rambut,Cukur Kumis & Jenggot,Cukur Jenggot & Kumis,Penataan Rambut,Lainnya'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'estimated_duration_minutes' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $service->update($request->only([
            'name', 'category', 'price', 'estimated_duration_minutes', 'is_active',
        ]));

        return response()->json([
            'success' => true,
            'data' => new ServiceResource($service->fresh()),
            'message' => 'Layanan berhasil diperbarui.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $service = Service::findOrFail($id);

        // Cek apakah layanan pernah dipakai di order
        if ($service->orderItems()->exists()) {
            // Soft-deactivate instead
            $service->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'Layanan dinonaktifkan karena sudah memiliki riwayat transaksi.',
            ]);
        }

        $service->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Layanan berhasil dihapus.',
        ]);
    }
}
