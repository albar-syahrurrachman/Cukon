<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\CancellationDebt;
use App\Models\CustomerProfile;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CustomersController extends Controller
{
    public function __construct(
        private readonly HubAuthService $hubAuthService
    ) {}
    /**
     * Mengambil daftar pelanggan beserta jumlah order dan total pengeluaran mereka.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'customer')
            ->with('customerProfile')
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('status', '!=', 'canceled');
            }], 'total_price');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'loyalty_points' => $user->customerProfile?->loyalty_points ?? 0,
                'orders_count' => $user->orders_count ?? 0,
                'total_spent' => (float) ($user->total_spent ?? 0),
                'photo_url' => $user->photo_url,
                'created_at' => $user->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $customers,
            'message' => 'Daftar pelanggan berhasil dimuat.',
        ]);
    }

    /**
     * Menampilkan detail pelanggan beserta histori transaksi loyalitas/ordernya.
     */
    public function show(int $id): JsonResponse
    {
        $customer = User::where('role', 'customer')
            ->with(['customerProfile', 'addresses'])
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('status', '!=', 'canceled');
            }], 'total_price')
            ->findOrFail($id);

        $orders = Order::where('customer_id', $id)
            ->with(['barber:id,name', 'items.service', 'products.product'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($o) {
                $itemsSummary = $o->items->map(function ($item) {
                    return $item->service?->name ?? 'Layanan';
                })->implode(', ');

                if ($o->products->count() > 0) {
                    $itemsSummary .= ($itemsSummary ? ' + ' : '').$o->products->count().' Produk';
                }

                return [
                    'id' => $o->id,
                    'barber' => $o->barber?->name ?? '—',
                    'status' => $o->status,
                    'total_price' => (float) $o->total_price,
                    'service_price_subtotal' => (float) $o->service_price_subtotal,
                    'travel_fee' => (float) $o->travel_fee,
                    'payment_method' => $o->payment_method,
                    'payment_status' => $o->payment_status,
                    'created_at' => $o->created_at,
                    'items_summary' => $itemsSummary ?: 'Layanan Cukur',
                ];
            });

        $loyaltyTransactions = LoyaltyTransaction::where('customer_id', $id)
            ->with('order:id,status')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'status' => $customer->status,
                    'loyalty_points' => $customer->customerProfile?->loyalty_points ?? 0,
                    'orders_count' => $customer->orders_count ?? 0,
                    'total_spent' => (float) ($customer->total_spent ?? 0),
                    'photo_url' => $customer->photo_url,
                    'created_at' => $customer->created_at,
                    'addresses' => $customer->addresses,
                ],
                'orders' => $orders,
                'loyalty_transactions' => $loyaltyTransactions,
            ],
            'message' => 'Detail pelanggan berhasil dimuat.',
        ]);
    }

    /**
     * Mendaftarkan pelanggan baru ke Hub Auth API (Trolia & Cukon) dan database lokal.
     */
    public function store(Request $request): JsonResponse
    {
        $phone = preg_replace('/\D+/', '', (string) $request->input('phone', '')) ?? '';
        if (substr($phone, 0, 2) === '08') {
            $phone = '62'.substr($phone, 1);
        } elseif (substr($phone, 0, 1) === '8') {
            $phone = '62'.$phone;
        }
        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:50', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar di Cukon.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.unique' => 'Nomor HP tersebut sudah terdaftar di Cukon.',
            'password.required' => 'Password akun wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        // 1. Daftarkan / hubungkan ke Hub Auth API
        $hubResult = $this->hubAuthService->registerCustomer([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
        ]);

        if (! $hubResult['success'] && empty($hubResult['uuid'])) {
            return response()->json([
                'success' => false,
                'message' => $hubResult['message'] ?? 'Gagal mendaftarkan pelanggan ke layanan autentikasi terpusat (Hub Auth).',
            ], 422);
        }

        $hubUuid = $hubResult['uuid'] ?? (string) \Illuminate\Support\Str::uuid();

        // 2. Simpan user ke database lokal Cukon
        $customer = DB::transaction(function () use ($validated, $hubUuid) {
            $user = User::create([
                'uuid' => $hubUuid,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'customer',
                'status' => 'active',
                'must_change_password' => false,
                'otp_verified_at' => now(),
            ]);

            CustomerProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['loyalty_points' => 0]
            );

            return $user;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'uuid' => $customer->uuid,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'status' => $customer->status,
                'created_at' => $customer->created_at,
            ],
            'message' => 'Pelanggan berhasil ditambahkan dan disinkronkan ke Hub Auth (Trolia & Cukon).',
        ], 201);
    }

    /**
     * Mengubah detail profil pelanggan dan menyinkronkannya ke Hub Auth.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->findOrFail($id);

        $phone = preg_replace('/\D+/', '', (string) $request->input('phone', '')) ?? '';
        if (substr($phone, 0, 2) === '08') {
            $phone = '62'.substr($phone, 1);
        } elseif (substr($phone, 0, 1) === '8') {
            $phone = '62'.$phone;
        }
        $request->merge(['phone' => $phone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$id],
            'phone' => ['required', 'string', 'max:50', 'unique:users,phone,'.$id],
            'new_password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh pelanggan lain.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.unique' => 'Nomor HP tersebut sudah digunakan oleh pelanggan lain.',
            'new_password.min' => 'Password minimal 8 karakter.',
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

        $customer->update($userData);

        // Sinkronisasi profil ke Hub Auth API (Trolia & Cukon)
        if (! empty($customer->uuid)) {
            try {
                $this->hubAuthService->updateProfile($customer->uuid, [
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                ]);

                if (! empty($validated['new_password'])) {
                    $this->hubAuthService->updateCustomerPassword($customer->uuid, $validated['new_password']);
                }
            } catch (\Throwable $e) {
                Log::warning('Hub Auth sync failed on customer update: '.$e->getMessage(), [
                    'customer_id' => $customer->id,
                    'uuid' => $customer->uuid,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'status' => $customer->status,
                'loyalty_points' => $customer->customerProfile?->loyalty_points ?? 0,
            ],
            'message' => 'Detail profil pelanggan berhasil diperbarui dan disinkronkan ke Hub Auth.',
        ]);
    }

    /**
     * Mengubah poin loyalitas pelanggan (bonus/penyesuaian poin).
     */
    public function adjustPoints(Request $request, int $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->findOrFail($id);

        $validated = $request->validate([
            'points' => ['required', 'integer', 'not_in:0'],
            'type' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $profile = $customer->customerProfile;
        if (! $profile) {
            $profile = CustomerProfile::create([
                'user_id' => $customer->id,
                'loyalty_points' => 0,
            ]);
        }

        $currentPoints = $profile->loyalty_points;
        $adjustment = (int) $validated['points'];
        $newPoints = max(0, $currentPoints + $adjustment);

        $profile->update(['loyalty_points' => $newPoints]);

        LoyaltyTransaction::create([
            'customer_id' => $customer->id,
            'order_id' => null,
            'points' => $adjustment,
            'type' => $validated['type'] ?? ($adjustment > 0 ? 'bonus' : 'adjustment'),
            'description' => $validated['description'] ?? 'Penyesuaian poin oleh Admin',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'loyalty_points' => $newPoints,
                'adjustment' => $adjustment,
            ],
            'message' => $adjustment > 0
                ? "Berhasil menambahkan {$adjustment} poin loyalitas kepada pelanggan."
                : 'Berhasil mengurangi '.abs($adjustment).' poin loyalitas dari pelanggan.',
        ]);
    }

    /**
     * Mengubah status aktif/nonaktif pelanggan.
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->findOrFail($id);

        $newStatus = $customer->status === 'active' ? 'suspended' : 'active';
        $customer->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'status' => $customer->status,
            ],
            'message' => $newStatus === 'suspended'
                ? 'Akun pelanggan berhasil dinonaktifkan sementara.'
                : 'Akun pelanggan berhasil diaktifkan kembali.',
        ]);
    }

    /**
     * Menghapus pelanggan.
     */
    public function destroy(int $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->findOrFail($id);
        
        DB::transaction(function () use ($customer, $id) {
            // Delete related records that don't have cascadeOnDelete
            Address::where('customer_id', $id)->delete();
            CancellationDebt::where('customer_id', $id)->delete();
            
            // Note: orders, loyalty_transactions, and barber_reviews have cascadeOnDelete
            $customer->delete();
        });

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Pelanggan berhasil dihapus.',
        ]);
    }
}
