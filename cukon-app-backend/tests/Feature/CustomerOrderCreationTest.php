<?php

namespace Tests\Feature;

use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private string $customerToken;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        CustomerProfile::create([
            'user_id' => $this->customer->id,
            'loyalty_points' => 0,
        ]);

        $this->customerToken = $this->customer->createToken('customer-token')->plainTextToken;

        $this->service = Service::create([
            'name' => 'Signature Haircut',
            'category' => 'Haircut',
            'description' => 'Potong rambut eksekutif + cuci rambut + styling.',
            'price' => 75000.00,
            'estimated_duration_minutes' => 45,
            'is_active' => true,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_order_create_page(): void
    {
        $response = $this->get('/customer/order/create');
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_customer_can_view_order_create_page_with_services_and_wallet(): void
    {
        Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 150000.00,
            'held_balance' => 0.00,
        ]);

        $response = $this->actingAs($this->customer)->get('/customer/order/create');

        $response->assertStatus(200);
        $response->assertSee('Signature Haircut');
        $response->assertSee('75.000');
        $response->assertSee('150.000');
        $response->assertSee('Kesepakatan SOP');
    }

    public function test_customer_with_sufficient_balance_can_create_order_via_web_and_lock_funds(): void
    {
        $wallet = Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 200000.00,
            'held_balance' => 0.00,
        ]);

        $orderData = [
            'service_ids' => [$this->service->id],
            'lat' => -6.2088,
            'lng' => 106.8456,
            'address_detail' => 'Jl. Sudirman No. 12, Jakarta',
            'payment_method' => 'wallet',
            'sop_agreed' => '1',
        ];

        $response = $this->actingAs($this->customer)
            ->post('/customer/order', $orderData);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        // Verify order exists in DB
        $order = Order::where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($order);
        $this->assertEquals('wallet', $order->payment_method);
        $this->assertGreaterThan(0, $order->total_price);

        // Verify wallet funds locked
        $wallet->refresh();
        $this->assertEquals(200000.00 - $order->total_price, (float) $wallet->balance);
        $this->assertEquals($order->total_price, (float) $wallet->held_balance);

        // Verify hold transaction record
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'order_id' => $order->id,
            'type' => 'hold',
            'amount' => $order->total_price,
            'status' => 'completed',
        ]);
    }

    public function test_customer_with_insufficient_balance_is_rejected_on_web(): void
    {
        $wallet = Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 20000.00, // Less than service price 75,000 + travel fee
            'held_balance' => 0.00,
        ]);

        $orderData = [
            'service_ids' => [$this->service->id],
            'lat' => -6.2088,
            'lng' => 106.8456,
            'address_detail' => 'Jl. Sudirman No. 12, Jakarta',
            'payment_method' => 'wallet',
            'sop_agreed' => '1',
        ];

        $response = $this->actingAs($this->customer)
            ->from('/customer/order/create')
            ->post('/customer/order', $orderData);

        $response->assertRedirect('/customer/order/create');
        $response->assertSessionHasErrors(['wallet']);

        // Assert no order created
        $this->assertDatabaseMissing('orders', [
            'customer_id' => $this->customer->id,
        ]);

        // Assert wallet balance untouched
        $wallet->refresh();
        $this->assertEquals(20000.00, (float) $wallet->balance);
        $this->assertEquals(0.00, (float) $wallet->held_balance);
    }

    public function test_customer_with_insufficient_balance_is_rejected_on_api(): void
    {
        $wallet = Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 10000.00,
            'held_balance' => 0.00,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson('/api/v1/customer/orders', [
                'service_ids' => [$this->service->id],
                'lat' => -6.2088,
                'lng' => 106.8456,
                'address_detail' => 'Jl. Thamrin No. 5, Jakarta',
                'payment_method' => 'wallet',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsStringIgnoringCase('saldo', $response->json('message'));

        // Assert no order created
        $this->assertDatabaseMissing('orders', [
            'customer_id' => $this->customer->id,
        ]);

        // Assert wallet untouched
        $wallet->refresh();
        $this->assertEquals(10000.00, (float) $wallet->balance);
        $this->assertEquals(0.00, (float) $wallet->held_balance);
    }

    public function test_customer_without_wallet_is_rejected_on_api(): void
    {
        // Customer has no wallet record
        $response = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson('/api/v1/customer/orders', [
                'service_ids' => [$this->service->id],
                'lat' => -6.2088,
                'lng' => 106.8456,
                'address_detail' => 'Jl. Thamrin No. 5, Jakarta',
                'payment_method' => 'wallet',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        // Assert no order created
        $this->assertDatabaseMissing('orders', [
            'customer_id' => $this->customer->id,
        ]);
    }

    public function test_customer_with_sufficient_balance_can_create_order_via_api_and_lock_funds(): void
    {
        $wallet = Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 200000.00,
            'held_balance' => 0.00,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson('/api/v1/customer/orders', [
                'service_ids' => [$this->service->id],
                'lat' => -6.2088,
                'lng' => 106.8456,
                'address_detail' => 'Jl. Gatot Subroto No. 8, Jakarta',
                'payment_method' => 'wallet',
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
        ]);

        $orderId = $response->json('data.id');
        $order = Order::findOrFail($orderId);

        $wallet->refresh();
        $this->assertEquals(200000.00 - $order->total_price, (float) $wallet->balance);
        $this->assertEquals($order->total_price, (float) $wallet->held_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'order_id' => $order->id,
            'type' => 'hold',
            'amount' => $order->total_price,
            'status' => 'completed',
        ]);
    }
}
