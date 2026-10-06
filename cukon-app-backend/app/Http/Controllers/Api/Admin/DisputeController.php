<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveDisputeRequest;
use App\Models\Dispute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DisputeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Dispute::with(['order', 'raisedByUser:id,name,role', 'resolvedByUser:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $disputes = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => [
                'disputes' => $disputes->items(),
                'pagination' => [
                    'current_page' => $disputes->currentPage(),
                    'last_page' => $disputes->lastPage(),
                    'per_page' => $disputes->perPage(),
                    'total' => $disputes->total(),
                ],
            ],
            'message' => 'Daftar sengketa.',
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $dispute = Dispute::with([
            'order.customer:id,name',
            'order.barber:id,name',
            'order.items.service:id,name',
            'raisedByUser:id,name,role',
            'resolvedByUser:id,name',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $dispute,
            'message' => 'Detail sengketa.',
        ]);
    }

    public function resolve(int $id, ResolveDisputeRequest $request): JsonResponse
    {
        $dispute = Dispute::findOrFail($id);

        if ($dispute->status === 'resolved') {
            return response()->json([
                'success' => false,
                'message' => 'Sengketa sudah diselesaikan.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $dispute->update([
            'status' => 'resolved',
            'resolution_note' => $request->validated()['resolution_note'],
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $dispute->fresh(['raisedByUser:id,name', 'resolvedByUser:id,name']),
            'message' => 'Sengketa berhasil diselesaikan.',
        ]);
    }
}
