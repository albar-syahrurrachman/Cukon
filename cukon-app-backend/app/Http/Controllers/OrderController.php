<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;
use App\Services\OrderService;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected WalletService $walletService,
    ) {}

    /**
     * Show the customer pre-order creation page with services, products, and wallet status.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $wallet = $user?->wallet;

        $services = Service::where('is_active', true)
            ->orderBy('category')
            ->orderBy('price')
            ->get();

        $products = Product::where('is_active', true)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        return view('customer.order.create', [
            'user' => $user,
            'wallet' => $wallet,
            'services' => $services,
            'products' => $products,
        ]);
    }

    /**
     * Store a new customer order and lock required funds in wallet escrow.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'exists:services,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'product_quantities' => ['nullable', 'array'],
            'product_quantities.*' => ['integer', 'min:1'],
            'lat' => ['required', 'numeric', 'min:-90', 'max:90'],
            'lng' => ['required', 'numeric', 'min:-180', 'max:180'],
            'address_detail' => ['required', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:wallet,cash,transfer'],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
            'sop_agreed' => ['nullable'],
        ], [
            'service_ids.required' => 'Pilih minimal satu layanan potong rambut.',
            'service_ids.min' => 'Pilih minimal satu layanan potong rambut.',
            'lat.required' => 'Titik lokasi pemesan belum ditentukan.',
            'lng.required' => 'Titik lokasi pemesan belum ditentukan.',
            'address_detail.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $validated['payment_method'] = $validated['payment_method'] ?? 'wallet';

        try {
            $order = $this->orderService->createOrder($validated, $request->user());
        } catch (DomainException $e) {
            $errorMessage = match ($e->getMessage()) {
                'Insufficient funds' => 'Saldo wallet tidak mencukupi untuk membuat pesanan. Silakan lakukan top-up terlebih dahulu.',
                'Customer wallet not found' => 'Dompet wallet Anda belum aktif. Silakan lakukan top-up terlebih dahulu.',
                default => $e->getMessage(),
            };

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return back()->withErrors(['wallet' => $errorMessage])->withInput();
        } catch (RuntimeException $e) {
            $code = $e->getCode() === 409
                ? Response::HTTP_CONFLICT
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], $code);
            }

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $order,
                'message' => 'Pesanan berhasil dibuat dan saldo telah dikunci di escrow.',
            ], Response::HTTP_CREATED);
        }

        return redirect()->route('customer.wallet.topup')
            ->with('success', 'Pesanan #'.$order->id.' berhasil dibuat! Saldo sebesar Rp '.number_format($order->total_price, 0, ',', '.').' telah dikunci sementara di Escrow.');
    }
}
