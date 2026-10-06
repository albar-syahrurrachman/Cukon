<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\WalletService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        protected WalletService $walletService
    ) {}

    /**
     * Display a listing of pending top-up requests and wallet top-up history.
     */
    public function index(Request $request): View
    {
        $pendingTopups = Transaction::with(['wallet.user'])
            ->where('type', 'topup')
            ->where('status', 'pending')
            ->latest()
            ->get();

        $historyTopups = Transaction::with(['wallet.user'])
            ->where('type', 'topup')
            ->whereIn('status', ['approved', 'rejected'])
            ->latest()
            ->take(20)
            ->get();

        $pendingCount = Transaction::where('type', 'topup')->where('status', 'pending')->count();
        $pendingAmount = Transaction::where('type', 'topup')->where('status', 'pending')->sum('amount');
        $approvedCount = Transaction::where('type', 'topup')->where('status', 'approved')->count();
        $approvedAmount = Transaction::where('type', 'topup')->where('status', 'approved')->sum('amount');

        return view('admin.wallet.index', [
            'pendingTopups' => $pendingTopups,
            'historyTopups' => $historyTopups,
            'pendingCount' => $pendingCount,
            'pendingAmount' => $pendingAmount,
            'approvedCount' => $approvedCount,
            'approvedAmount' => $approvedAmount,
        ]);
    }

    /**
     * Approve a pending top-up transaction.
     */
    public function approve(Request $request, Transaction $transaction): RedirectResponse
    {
        try {
            $this->walletService->approveTopUp($transaction, $request->user());

            $customerName = $transaction->wallet?->user?->name ?? 'Pelanggan';
            $formattedAmount = number_format($transaction->amount, 0, ',', '.');

            return back()->with('success', "Permintaan top-up sebesar Rp {$formattedAmount} untuk {$customerName} berhasil disetujui.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan saat menyetujui top-up: '.$e->getMessage());
        }
    }

    /**
     * Reject a pending top-up transaction.
     */
    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'pending' || $transaction->type !== 'topup') {
            return back()->with('error', 'Transaksi bukan merupakan permintaan top-up yang berstatus pending.');
        }

        $transaction->update([
            'status' => 'rejected',
        ]);

        $customerName = $transaction->wallet?->user?->name ?? 'Pelanggan';
        $formattedAmount = number_format($transaction->amount, 0, ',', '.');

        return back()->with('success', "Permintaan top-up sebesar Rp {$formattedAmount} untuk {$customerName} telah ditolak.");
    }
}
