<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Http\Resources\UserMembershipResource;
use App\Models\Membership;
use App\Models\UserMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class MembershipsController extends Controller
{
    public function index(): JsonResponse
    {
        $memberships = Membership::orderBy('price')->get();

        return response()->json([
            'success' => true,
            'data' => MembershipResource::collection($memberships),
            'message' => 'Daftar paket membership berhasil dimuat.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'free_travel_fee' => ['boolean'],
            'discount_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'badge_icon' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $membership = Membership::create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'duration_days' => $request->duration_days,
            'free_travel_fee' => $request->boolean('free_travel_fee', true),
            'discount_percentage' => $request->discount_percentage,
            'badge_icon' => $request->input('badge_icon', 'crown'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'success' => true,
            'data' => new MembershipResource($membership),
            'message' => 'Paket membership berhasil ditambahkan.',
        ], Response::HTTP_CREATED);
    }

    public function show(int $id): JsonResponse
    {
        $membership = Membership::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new MembershipResource($membership),
            'message' => 'Detail paket membership.',
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $membership = Membership::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'duration_days' => ['sometimes', 'integer', 'min:1'],
            'free_travel_fee' => ['boolean'],
            'discount_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'badge_icon' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $membership->update($request->only([
            'name', 'description', 'price', 'duration_days', 'free_travel_fee', 'discount_percentage', 'badge_icon', 'is_active',
        ]));

        return response()->json([
            'success' => true,
            'data' => new MembershipResource($membership->fresh()),
            'message' => 'Paket membership berhasil diperbarui.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $membership = Membership::findOrFail($id);

        if ($membership->userMemberships()->exists()) {
            $membership->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'Paket dinonaktifkan karena memiliki riwayat langganan pengguna.',
            ]);
        }

        $membership->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Paket membership berhasil dihapus.',
        ]);
    }

    public function subscribers(Request $request): JsonResponse
    {
        $subscribers = UserMembership::with(['user', 'membership'])
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->orderBy('started_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => UserMembershipResource::collection($subscribers),
            'message' => 'Daftar pelanggan VIP aktif.',
        ]);
    }
}
