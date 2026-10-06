<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Http\Resources\UserMembershipResource;
use App\Models\Membership;
use App\Models\UserMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MembershipController extends Controller
{
    public function index(): JsonResponse
    {
        $memberships = Membership::where('is_active', true)->orderBy('price')->get();

        return response()->json([
            'success' => true,
            'data' => MembershipResource::collection($memberships),
            'message' => 'Daftar paket CUKON Club VIP.',
        ]);
    }

    public function myMembership(Request $request): JsonResponse
    {
        $active = $request->user()->activeMembership()->with('membership')->first();
        $history = $request->user()->memberships()->with('membership')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => [
                'active' => $active ? new UserMembershipResource($active) : null,
                'history' => UserMembershipResource::collection($history),
            ],
            'message' => 'Status membership Anda.',
        ]);
    }

    public function subscribe(int $id, Request $request): JsonResponse
    {
        $membership = Membership::where('is_active', true)->findOrFail($id);
        $user = $request->user();

        if ($user->activeMembership()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda masih memiliki paket VIP yang aktif.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $userMembership = UserMembership::create([
            'user_id' => $user->id,
            'membership_id' => $membership->id,
            'started_at' => now(),
            'expires_at' => now()->addDays($membership->duration_days ?? 30),
            'status' => 'active',
            'price_paid' => $membership->price,
        ]);

        return response()->json([
            'success' => true,
            'data' => new UserMembershipResource($userMembership->load('membership')),
            'message' => 'Berhasil berlangganan paket '.$membership->name.'.',
        ], Response::HTTP_CREATED);
    }
}
