<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        protected WalletService $walletService
    ) {}

    /**
     * Show the customer top-up page with current balance and transaction history.
     */
    public function showTopUp(Request $request): View
    {
        $user = $request->user();
        $wallet = $user?->wallet;

        $recentTransactions = $wallet
            ? Transaction::where('wallet_id', $wallet->id)
                ->where('type', 'topup')
                ->latest()
                ->take(10)
                ->get()
            : collect();

        return view('customer.wallet.topup', [
            'user' => $user,
            'wallet' => $wallet,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /**
     * Alias for showTopUp to support standard RESTful/plan naming.
     */
    public function create(Request $request): View
    {
        return $this->showTopUp($request);
    }

    /**
     * Store a manual top-up request with transfer proof image.
     */
    public function storeTopUp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'proof' => 'required|file|image|max:2048', // max 2MB (2048 KB)
        ], [
            'amount.required' => 'Nominal top-up wajib diisi.',
            'amount.numeric' => 'Nominal top-up harus berupa angka.',
            'amount.min' => 'Nominal top-up minimal Rp 1.',
            'proof.required' => 'Bukti transfer wajib diunggah.',
            'proof.file' => 'Bukti transfer harus berupa file valid.',
            'proof.image' => 'Bukti transfer harus berupa gambar (JPG, JPEG, PNG, WEBP).',
            'proof.max' => 'Ukuran file bukti transfer tidak boleh melebihi 2MB.',
        ]);

        $proofPath = $request->file('proof')->store('proofs', 'public');

        $this->walletService->requestTopUp(
            $request->user(),
            (float) $validated['amount'],
            $proofPath
        );

        return redirect()->route('customer.wallet.topup')
            ->with('success', 'Permintaan top-up sebesar Rp '.number_format($validated['amount'], 0, ',', '.').' berhasil diajukan dan sedang menunggu verifikasi admin.');
    }
}
