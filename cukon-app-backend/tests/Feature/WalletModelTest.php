<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_one_wallet_relationship(): void
    {
        $user = User::create([
            'name' => 'John Doe',
            'phone' => '628123456789',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create([
            'user_id' => $user->id,
            'balance' => 150000.00,
            'held_balance' => 50000.00,
        ]);

        $this->assertInstanceOf(Wallet::class, $user->wallet);
        $this->assertEquals($wallet->id, $user->wallet->id);
        $this->assertEquals(150000.00, (float) $user->wallet->balance);
        $this->assertEquals(50000.00, (float) $user->wallet->held_balance);
    }

    public function test_wallet_belongs_to_user(): void
    {
        $user = User::create([
            'name' => 'Jane Barber',
            'phone' => '628987654321',
            'password' => bcrypt('password'),
            'role' => 'barber',
        ]);

        $wallet = Wallet::create([
            'user_id' => $user->id,
            'balance' => 0.00,
            'held_balance' => 0.00,
        ]);

        $this->assertInstanceOf(User::class, $wallet->user);
        $this->assertEquals($user->id, $wallet->user->id);
    }

    public function test_wallet_has_many_transactions(): void
    {
        $user = User::create([
            'name' => 'Customer Topup',
            'phone' => '628111222333',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create([
            'user_id' => $user->id,
            'balance' => 100000.00,
        ]);

        $tx1 = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 100000.00,
            'status' => 'approved',
            'proof' => 'proofs/transfer_1.jpg',
            'description' => 'Manual bank transfer top-up',
        ]);

        $tx2 = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'hold',
            'amount' => 50000.00,
            'status' => 'completed',
            'description' => 'Hold for Order #1',
        ]);

        $this->assertCount(2, $wallet->transactions);
        $this->assertTrue($wallet->transactions->contains($tx1));
        $this->assertTrue($wallet->transactions->contains($tx2));
    }

    public function test_transaction_belongs_to_wallet_and_optional_order(): void
    {
        $customer = User::create([
            'name' => 'Customer Order',
            'phone' => '628555666777',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create([
            'user_id' => $customer->id,
            'balance' => 200000.00,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'created',
            'address_lat' => -6.2000000,
            'address_lng' => 106.8166667,
            'address_detail' => 'Jl. Sudirman No. 1',
            'service_price_subtotal' => 60000.00,
            'travel_fee' => 15000.00,
            'total_price' => 75000.00,
            'payment_method' => 'wallet',
            'cancellation_fee' => 10000.00,
            'cancellation_reason' => 'Customer canceled after barber departed',
        ]);

        $transaction = Transaction::create([
            'wallet_id' => $wallet->id,
            'order_id' => $order->id,
            'type' => 'hold',
            'amount' => 75000.00,
            'status' => 'completed',
            'description' => 'Escrow hold for order #'.$order->id,
        ]);

        $this->assertInstanceOf(Wallet::class, $transaction->wallet);
        $this->assertEquals($wallet->id, $transaction->wallet->id);

        $this->assertInstanceOf(Order::class, $transaction->order);
        $this->assertEquals($order->id, $transaction->order->id);
    }

    public function test_order_model_has_cancellation_fields_and_transactions(): void
    {
        $customer = User::create([
            'name' => 'Customer Canceled',
            'phone' => '628444333222',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'canceled',
            'address_lat' => -6.2000000,
            'address_lng' => 106.8166667,
            'address_detail' => 'Jl. Thamrin No. 2',
            'service_price_subtotal' => 50000.00,
            'travel_fee' => 10000.00,
            'total_price' => 60000.00,
            'payment_method' => 'wallet',
            'cancellation_fee' => 15000.00,
            'cancellation_reason' => 'Late cancellation penalty',
        ]);

        $this->assertEquals(15000.00, (float) $order->cancellation_fee);
        $this->assertEquals('Late cancellation penalty', $order->cancellation_reason);
        $this->assertEquals('wallet', $order->payment_method);
        $this->assertInstanceOf(Collection::class, $order->transactions);
    }

    public function test_transaction_approver_relationship(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'phone' => '628999999999',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer User',
            'phone' => '628777777777',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create(['user_id' => $customer->id]);

        $transaction = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 50000.00,
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $this->assertInstanceOf(User::class, $transaction->approver);
        $this->assertEquals($admin->id, $transaction->approver->id);
        $this->assertNotNull($transaction->approved_at);
    }

    public function test_wallet_default_values(): void
    {
        $user = User::create([
            'name' => 'Default User',
            'phone' => '628333333333',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create(['user_id' => $user->id]);

        $this->assertEquals(0.00, (float) $wallet->balance);
        $this->assertEquals(0.00, (float) $wallet->held_balance);
    }

    public function test_cascading_delete_removes_wallet_and_transactions(): void
    {
        $user = User::create([
            'name' => 'Delete User',
            'phone' => '628666666666',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $wallet = Wallet::create(['user_id' => $user->id]);
        $tx = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 25000.00,
        ]);

        $this->assertDatabaseHas('wallets', ['id' => $wallet->id]);
        $this->assertDatabaseHas('transactions', ['id' => $tx->id]);

        $user->delete();

        $this->assertDatabaseMissing('wallets', ['id' => $wallet->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $tx->id]);
    }
}
