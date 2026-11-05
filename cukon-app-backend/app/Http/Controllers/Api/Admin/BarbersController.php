<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarberReview;
use App\Models\CancellationDebt;
use App\Models\FeeSettlement;
use App\Models\Order;
use App\Models\PlatformFee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BarbersController extends Controller
{
    public function index(): JsonResponse
    {
        $barbers = User::where('role', 'barber')
            ->with('barberProfile')
            ->orderBy('name')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'status' => $user->status,
                    'availability_status' => $user->barberProfile?->availability_status ?? 'offline',
                    'platform_fee_rate' => $user->barberProfile?->platform_fee_rate,
                    'outstanding_balance' => $user->barberProfile?->outstanding_balance ?? 0,
                    'photo_url' => $user->photo_url,
                    'created_at' => $user->created_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $barbers,
            'message' => 'Daftar pegawai barber berhasil dimuat.',
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $barber = User::where('role', 'barber')
            ->with('barberProfile')
            ->findOrFail($id);
        $orders = Order::where('barber_id', $barber->id)
            ->with(['customer:id,name', 'items.service:id,name'])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (Order $order) {
                return [
                    'id' => $order->id,
                    'customer' => $order->customer?->name ?? '—',
                    'items_summary' => $order->items
                        ->map(fn ($item) => $item->service?->name ?? 'Layanan')
                        ->implode(', ') ?: 'Layanan Cukur',
                    'total_price' => (float) $order->total_price,
                    'created_at' => $order->created_at,
                    'status' => $order->status,
                ];
            });
        $completedOrdersCount = Order::where('barber_id', $barber->id)
            ->where('status', 'completed')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'barber' => [
                    'id' => $barber->id,
                    'name' => $barber->name,
                    'email' => $barber->email,
                    'phone' => $barber->phone,
                    'status' => $barber->status,
                    'availability_status' => $barber->barberProfile?->availability_status ?? 'offline',
                    'platform_fee_rate' => $barber->barberProfile?->platform_fee_rate,
                    'outstanding_balance' => $barber->barberProfile?->outstanding_balance ?? 0,
                    'orders_count_completed' => $completedOrdersCount,
                    'photo_url' => $barber->photo_url,
                    'must_change_password' => $barber->must_change_password,
                    'created_at' => $barber->created_at,
                ],
                'orders' => $orders,
            ],
            'message' => 'Detail pegawai barber.',
        ]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $barber = User::where('role', 'barber')->findOrFail($id);

        $newStatus = $barber->status === 'active' ? 'suspended' : 'active';
        $barber->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $barber->id,
                'status' => $barber->status,
            ],
            'message' => $newStatus === 'suspended'
                ? 'Pegawai barber berhasil dinonaktifkan sementara.'
                : 'Pegawai barber berhasil diaktifkan kembali.',
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $barber = User::where('role', 'barber')->findOrFail($id);

        $phone = preg_replace('/[\s\-\(\)]+/', '', (string) $request->input('phone', ''));

        if (str_starts_with($phone, '08')) {
            $phone = '628'.substr($phone, 2);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '628'.substr($phone, 1);
        }

        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$id],
            'phone' => ['required', 'string', 'max:50', 'unique:users,phone,'.$id],
            'new_password' => ['nullable', 'string', 'min:6'],
        ]);

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (! empty($validated['new_password'])) {
            $userData['password'] = Hash::make($validated['new_password']);
            $userData['must_change_password'] = false;
        }

        $barber->update($userData);

        $barber->load('barberProfile');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $barber->id,
                'name' => $barber->name,
                'email' => $barber->email,
                'phone' => $barber->phone,
                'status' => $barber->status,
                'availability_status' => $barber->barberProfile?->availability_status ?? 'offline',
                'platform_fee_rate' => $barber->barberProfile?->platform_fee_rate,
                'outstanding_balance' => $barber->barberProfile?->outstanding_balance ?? 0,
                'must_change_password' => $barber->must_change_password,
            ],
            'message' => 'Akun mobile barber berhasil diperbarui.',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $barber = User::where('role', 'barber')->findOrFail($id);

        DB::transaction(function () use ($barber, $id) {
            // Delete related financial records manually because they don't have cascadeOnDelete
            PlatformFee::where('barber_id', $id)->delete();
            CancellationDebt::where('aggrieved_barber_id', $id)->delete();
            FeeSettlement::where('barber_id', $id)->delete();
            
            // Delete the user record (which will cascade to barber_profile, barber_reviews, etc)
            $barber->delete();
        });

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Pegawai barber berhasil dihapus.',
        ]);
    }
}
