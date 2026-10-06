<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function requestTopUp(User $user, float $amount, string $proof): Transaction
    {
        return DB::transaction(function () use ($user, $amount, $proof) {
            $wallet = $user->wallet ?? $user->wallet()->create(['balance' => 0, 'held_balance' => 0]);

            return Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'topup',
                'amount' => $amount,
                'status' => 'pending',
                'proof' => $proof,
            ]);
        });
    }

    public function approveTopUp(Transaction $transaction, User $admin): void
    {
        DB::transaction(function () use ($transaction, $admin) {
            $transaction = Transaction::where('id', $transaction->id)->lockForUpdate()->first();

            if ($transaction->status !== 'pending' || $transaction->type !== 'topup') {
                throw new \DomainException('Transaction is not a pending top-up');
            }

            $transaction->update([
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);
            $transaction->wallet->increment('balance', $transaction->amount);
        });
    }

    public function holdForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (! $order->customer || ! $order->customer->wallet) {
                throw new \DomainException('Customer wallet not found');
            }

            $wallet = Wallet::where('id', $order->customer->wallet->id)->lockForUpdate()->first();

            if (! $wallet || $wallet->balance < $order->total_price) {
                throw new \DomainException('Insufficient funds');
            }

            $wallet->decrement('balance', $order->total_price);
            $wallet->increment('held_balance', $order->total_price);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'order_id' => $order->id,
                'type' => 'hold',
                'amount' => $order->total_price,
                'status' => 'completed',
            ]);
        });
    }

    public function payoutOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (! $order->customer || ! $order->customer->wallet) {
                throw new \DomainException('Customer wallet not found');
            }

            $customerWallet = Wallet::where('id', $order->customer->wallet->id)->lockForUpdate()->first();

            if (! $customerWallet || $customerWallet->held_balance < $order->total_price) {
                throw new \DomainException('Insufficient held balance for payout');
            }

            $barberWallet = $order->barber->wallet ?? $order->barber->wallet()->create(['balance' => 0, 'held_balance' => 0]);

            $customerWallet->decrement('held_balance', $order->total_price);
            $barberWallet->increment('balance', $order->total_price);

            Transaction::create([
                'wallet_id' => $barberWallet->id,
                'order_id' => $order->id,
                'type' => 'payout',
                'amount' => $order->total_price,
                'status' => 'completed',
            ]);

            Transaction::create([
                'wallet_id' => $customerWallet->id,
                'order_id' => $order->id,
                'type' => 'payment',
                'amount' => $order->total_price,
                'status' => 'completed',
            ]);
        });
    }

    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if (! $order->customer || ! $order->customer->wallet) {
                throw new \DomainException('Customer wallet not found');
            }

            $customerWallet = Wallet::where('id', $order->customer->wallet->id)->lockForUpdate()->first();

            if (! $customerWallet || $customerWallet->held_balance < $order->total_price) {
                throw new \DomainException('Insufficient held balance for cancellation');
            }

            $cancellationFee = (float) ($order->cancellation_fee_owed ?? 0);
            $refundAmount = $order->total_price - $cancellationFee;

            $customerWallet->decrement('held_balance', $order->total_price);
            $customerWallet->increment('balance', $refundAmount);

            Transaction::create([
                'wallet_id' => $customerWallet->id,
                'order_id' => $order->id,
                'type' => 'refund',
                'amount' => $refundAmount,
                'status' => 'completed',
            ]);

            if ($cancellationFee > 0 && $order->barber) {
                $barberWallet = $order->barber->wallet ?? $order->barber->wallet()->create(['balance' => 0, 'held_balance' => 0]);
                $barberWallet->increment('balance', $cancellationFee);

                Transaction::create([
                    'wallet_id' => $barberWallet->id,
                    'order_id' => $order->id,
                    'type' => 'cancellation_fee',
                    'amount' => $cancellationFee,
                    'status' => 'completed',
                ]);
            }
        });
    }
}
