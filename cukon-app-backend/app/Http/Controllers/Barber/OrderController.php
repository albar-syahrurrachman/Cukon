<?php

namespace App\Http\Controllers\Barber;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatchService,
    ) {}

    /**
     * Display the order tracking and details view for the assigned barber.
     */
    public function show(int $id, Request $request): View
    {
        $order = Order::with([
            'items.service',
            'products.product',
            'customer',
            'customer.customerProfile',
            'barber',
            'transactions',
            'statusLogs',
        ])->findOrFail($id);

        $user = $request->user();

        if (! $user || $user->role !== 'barber' || $order->barber_id !== $user->id) {
            abort(Response::HTTP_FORBIDDEN, 'Akses ditolak. Anda bukan barber yang menangani pesanan ini.');
        }

        return view('barber.order.show', [
            'order' => $order,
            'user' => $user,
        ]);
    }

    /**
     * Start trip to customer location after confirming pre-trip SOP checklist.
     */
    public function startTrip(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'sop_agreed' => ['required', 'accepted'],
        ], [
            'sop_agreed.required' => 'SOP persiapan perjalanan wajib disetujui sebelum memulai perjalanan.',
            'sop_agreed.accepted' => 'SOP persiapan perjalanan wajib disetujui (alat steril dan menolak cukur di kamar).',
        ]);

        $order = Order::with(['items', 'barber', 'barber.barberProfile'])->findOrFail($id);
        $user = $request->user();

        if (! $user || $user->role !== 'barber' || $order->barber_id !== $user->id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda bukan barber yang menangani pesanan ini.',
                ], Response::HTTP_FORBIDDEN);
            }
            abort(Response::HTTP_FORBIDDEN, 'Akses ditolak.');
        }

        try {
            $order = $this->dispatchService->updateStatus($order, 'on_the_way');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $order,
                'message' => 'Perjalanan dimulai! SOP persiapan perjalanan telah dikonfirmasi.',
            ]);
        }

        return back()->with('success', 'Perjalanan dimulai! SOP persiapan perjalanan telah dikonfirmasi. Hati-hati di jalan dan utamakan keselamatan.');
    }

    /**
     * Update order status (on_the_way, in_progress, completed).
     */
    public function updateStatus(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $rules = [
            'status' => ['required', 'in:on_the_way,in_progress,completed'],
        ];

        if ($request->input('status') === 'on_the_way') {
            $rules['sop_agreed'] = ['required', 'accepted'];
        }

        $messages = [
            'status.required' => 'Status pesanan wajib dipilih.',
            'status.in' => 'Status pesanan tidak valid.',
            'sop_agreed.required' => 'SOP persiapan perjalanan wajib disetujui.',
            'sop_agreed.accepted' => 'SOP persiapan perjalanan wajib disetujui (alat steril dan menolak cukur di kamar).',
        ];

        $request->validate($rules, $messages);

        $order = Order::with(['items', 'barber', 'barber.barberProfile'])->findOrFail($id);
        $user = $request->user();

        if (! $user || $user->role !== 'barber' || $order->barber_id !== $user->id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda bukan barber yang menangani pesanan ini.',
                ], Response::HTTP_FORBIDDEN);
            }
            abort(Response::HTTP_FORBIDDEN, 'Akses ditolak.');
        }

        try {
            $order = $this->dispatchService->updateStatus($order, $request->input('status'));
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        $successMsg = match ($request->input('status')) {
            'on_the_way' => 'Perjalanan dimulai! SOP persiapan perjalanan telah dikonfirmasi.',
            'in_progress' => 'Layanan potong rambut sedang dikerjakan. Berikan pelayanan terbaik!',
            'completed' => 'Layanan telah selesai! Transaksi berhasil diselesaikan.',
            default => 'Status pesanan berhasil diperbarui.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $order,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }
}
