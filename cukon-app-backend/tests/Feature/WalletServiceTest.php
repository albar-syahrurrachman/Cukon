<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = app(WalletService::class);
    }

    public function test_request_top_up()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 0, 'held_balance' => 0]);

        $transaction = $this->walletService->requestTopUp($user, 500.00, 'proof.jpg');

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals(500.00, $transaction->amount);
        $this->assertEquals('pending', $transaction->status);
        $this->assertEquals('topup', $transaction->type);
        $this->assertEquals('proof.jpg', $transaction->proof);
        $this->assertEquals($wallet->id, $transaction->wallet_id);
    }

    public function test_approve_top_up()
    {
        $user = User::factory()->create();
        $admin = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 100, 'held_balance' => 0]);
        $transaction = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 500.00,
            'status' => 'pending',
        ]);

        $this->walletService->approveTopUp($transaction, $admin);

        $wallet->refresh();
        $transaction->refresh();

        $this->assertEquals('approved', $transaction->status);
        $this->assertEquals($admin->id, $transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
        $this->assertEquals(600.00, $wallet->balance);
    }

    public function test_hold_for_order()
    {
        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 1000, 'held_balance' => 0]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $user->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->holdForOrder($order);

        $wallet->refresh();

        $this->assertEquals(800.00, $wallet->balance);
        $this->assertEquals(200.00, $wallet->held_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'order_id' => $order->id,
            'type' => 'hold',
            'amount' => 200.00,
            'status' => 'completed',
        ]);
    }

    public function test_hold_for_order_insufficient_funds()
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Insufficient funds');

        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 100, 'held_balance' => 0]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $user->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->holdForOrder($order);
    }

    public function test_payout_order()
    {
        $customer = User::factory()->create();
        $customerWallet = Wallet::create(['user_id' => $customer->id, 'balance' => 800, 'held_balance' => 200]);

        $barber = User::factory()->create();
        $barberWallet = Wallet::create(['user_id' => $barber->id, 'balance' => 0, 'held_balance' => 0]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->payoutOrder($order);

        $customerWallet->refresh();
        $barberWallet->refresh();

        $this->assertEquals(800.00, $customerWallet->balance);
        $this->assertEquals(0, $customerWallet->held_balance);

        $this->assertEquals(200.00, $barberWallet->balance);
        $this->assertEquals(0, $barberWallet->held_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $barberWallet->id,
            'order_id' => $order->id,
            'type' => 'payout',
            'amount' => 200.00,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $customerWallet->id,
            'order_id' => $order->id,
            'type' => 'payment',
            'amount' => 200.00,
            'status' => 'completed',
        ]);
    }

    public function test_cancel_order()
    {
        $customer = User::factory()->create();
        $customerWallet = Wallet::create(['user_id' => $customer->id, 'balance' => 800, 'held_balance' => 200]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->cancelOrder($order);

        $customerWallet->refresh();

        $this->assertEquals(1000.00, $customerWallet->balance);
        $this->assertEquals(0, $customerWallet->held_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $customerWallet->id,
            'order_id' => $order->id,
            'type' => 'refund',
            'amount' => 200.00,
            'status' => 'completed',
        ]);
    }

    public function test_cancel_order_with_fee()
    {
        $customer = User::factory()->create();
        $customerWallet = Wallet::create(['user_id' => $customer->id, 'balance' => 800, 'held_balance' => 200]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
            'cancellation_fee_owed' => 50.00,
        ]);

        $this->walletService->cancelOrder($order);

        $customerWallet->refresh();

        // 800 (initial) + 150 (refunded amount) = 950
        $this->assertEquals(950.00, $customerWallet->balance);
        $this->assertEquals(0, $customerWallet->held_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $customerWallet->id,
            'order_id' => $order->id,
            'type' => 'refund',
            'amount' => 150.00,
            'status' => 'completed',
        ]);

        $barberWallet = Wallet::where('user_id', $barber->id)->first();
        $this->assertNotNull($barberWallet);
        $this->assertEquals(50.00, $barberWallet->balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $barberWallet->id,
            'order_id' => $order->id,
            'type' => 'cancellation_fee',
            'amount' => 50.00,
            'status' => 'completed',
        ]);
    }

    public function test_approve_top_up_already_approved()
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Transaction is not a pending top-up');

        $user = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 100, 'held_balance' => 0]);
        $transaction = Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 500.00,
            'status' => 'approved',
        ]);

        $admin = User::factory()->create();
        $this->walletService->approveTopUp($transaction, $admin);
    }

    public function test_payout_order_insufficient_held_balance()
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Insufficient held balance for payout');

        $customer = User::factory()->create();
        // Held balance is 0, which is insufficient for a 200.00 order
        Wallet::create(['user_id' => $customer->id, 'balance' => 800, 'held_balance' => 0]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->payoutOrder($order);
    }

    public function test_cancel_order_insufficient_held_balance()
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Insufficient held balance for cancellation');

        $customer = User::factory()->create();
        // Held balance is 0
        Wallet::create(['user_id' => $customer->id, 'balance' => 800, 'held_balance' => 0]);

        $barber = User::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'total_price' => 200.00,
        ]);

        $this->walletService->cancelOrder($order);
    }
}
