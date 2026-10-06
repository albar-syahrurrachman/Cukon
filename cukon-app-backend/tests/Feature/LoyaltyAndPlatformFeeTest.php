<?php

namespace Tests\Feature;

use App\Jobs\CalculatePlatformFeeJob;
use App\Models\BarberProfile;
use App\Models\CustomerProfile;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\PlatformFee;
use App\Models\User;
use App\Services\DispatchService;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyAndPlatformFeeTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $barber;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Customer with profile
        $this->customer = User::create([
            'name' => 'Customer Test',
            'phone' => '628111111111',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        CustomerProfile::create([
            'user_id' => $this->customer->id,
            'loyalty_points' => 0,
        ]);

        // Create Barber with profile
        $this->barber = User::create([
            'name' => 'Barber Test',
            'phone' => '628222222222',
            'password' => bcrypt('password'),
            'role' => 'barber',
        ]);
        BarberProfile::create([
            'user_id' => $this->barber->id,
            'availability_status' => 'online',
            'platform_fee_rate' => 0.20,
            'outstanding_balance' => 0.00,
        ]);
    }

    /**
     * Test order completed triggers platform fee and loyalty points calculation.
     */
    public function test_order_completion_triggers_platform_fee_and_loyalty_points(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'on_the_way',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Test Address',
            'service_price_subtotal' => 50000.00,
            'travel_fee' => 15000.00,
            'total_price' => 65000.00,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
        ]);

        // Execute job synchronously or via DispatchService
        CalculatePlatformFeeJob::dispatchSync($order);

        // 1. Barber outstanding_balance should increase by 20% of service_price_subtotal (20% * 50,000 = 10,000)
        $barberProfile = $this->barber->barberProfile->fresh();
        $this->assertEquals(10000.00, (float) $barberProfile->outstanding_balance);

        // 2. Check PlatformFee record created
        $this->assertDatabaseHas('platform_fees', [
            'order_id' => $order->id,
            'barber_id' => $this->barber->id,
            'service_price_base' => 50000.00,
            'fee_rate' => 0.20,
            'fee_amount' => 10000.00,
            'status' => 'unsettled',
        ]);

        // 3. Customer loyalty_points should increase by 1 pt per Rp 1.000 of service_price_subtotal (50,000 / 1,000 = 50 pts)
        $customerProfile = $this->customer->customerProfile->fresh();
        $this->assertEquals(50, $customerProfile->loyalty_points);

        // 4. Check LoyaltyTransaction record created
        $this->assertDatabaseHas('loyalty_transactions', [
            'customer_id' => $this->customer->id,
            'order_id' => $order->id,
            'points' => 50,
            'type' => 'earn',
        ]);
    }

    /**
     * Test loyalty earn calculation ONLY uses service_price_subtotal and ignores travel_fee.
     */
    public function test_loyalty_earn_calculates_only_from_service_price_subtotal(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'completed',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Test Address',
            'service_price_subtotal' => 100000.00,
            'travel_fee' => 50000.00,
            'total_price' => 150000.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        CalculatePlatformFeeJob::dispatchSync($order);

        $customerProfile = $this->customer->customerProfile->fresh();
        // Subtotal = 100,000 => 100 points (NOT 150 points from total_price of 150,000)
        $this->assertEquals(100, $customerProfile->loyalty_points);

        $barberProfile = $this->barber->barberProfile->fresh();
        // Fee = 20% of 100,000 = 20,000 (NOT 30,000 from total_price of 150,000)
        $this->assertEquals(20000.00, (float) $barberProfile->outstanding_balance);
    }

    /**
     * Test loyalty point redemption simulation.
     */
    public function test_loyalty_points_redemption_simulation(): void
    {
        // Give customer initial 50 points
        $customerProfile = $this->customer->customerProfile;
        $customerProfile->update(['loyalty_points' => 50]);

        $loyaltyService = app(LoyaltyService::class);
        $result = $loyaltyService->redeem($this->customer, 20);

        // Check return values
        $this->assertEquals(20, $result['points_redeemed']);
        $this->assertEquals(2000, $result['value_idr']); // 20 * 100 IDR per point
        $this->assertEquals(30, $result['remaining_points']);

        // Check updated customer balance in DB
        $this->assertEquals(30, $this->customer->customerProfile->fresh()->loyalty_points);

        // Check LoyaltyTransaction recorded
        $this->assertDatabaseHas('loyalty_transactions', [
            'customer_id' => $this->customer->id,
            'order_id' => null,
            'points' => -20,
            'type' => 'redeem',
        ]);
    }

    /**
     * Test loyalty point redemption API endpoint.
     */
    public function test_customer_can_redeem_loyalty_points_via_api(): void
    {
        $this->customer->customerProfile->update(['loyalty_points' => 100]);

        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/customer/loyalty/redeem', [
                'points_redeemed' => 30,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'points_redeemed' => 30,
                    'value_idr' => 3000,
                    'remaining_points' => 70,
                ],
            ]);

        $this->assertEquals(70, $this->customer->customerProfile->fresh()->loyalty_points);
    }

    /**
     * Test full status transition via DispatchService to 'completed' triggers fee and loyalty.
     */
    public function test_dispatch_service_status_update_to_completed_triggers_fee_and_loyalty(): void
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'in_progress',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Test Address',
            'service_price_subtotal' => 80000.00,
            'travel_fee' => 10000.00,
            'total_price' => 90000.00,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
        ]);

        $dispatchService = app(DispatchService::class);
        $updatedOrder = $dispatchService->updateStatus($order, 'completed');

        $this->assertEquals('completed', $updatedOrder->status);
        $this->assertNotNull($updatedOrder->completed_at);

        // Check platform fee: 20% of 80,000 = 16,000
        $this->assertEquals(16000.00, (float) $this->barber->barberProfile->fresh()->outstanding_balance);

        // Check loyalty points: 80,000 / 1,000 = 80 points
        $this->assertEquals(80, $this->customer->customerProfile->fresh()->loyalty_points);
    }
}
