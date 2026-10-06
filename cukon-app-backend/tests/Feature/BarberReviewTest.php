<?php

namespace Tests\Feature;

use App\Models\BarberProfile;
use App\Models\BarberReview;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $barber;

    private Order $completedOrder;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Customer
        $this->customer = User::create([
            'name' => 'Budi Santoso',
            'phone' => '628111111111',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        CustomerProfile::create([
            'user_id' => $this->customer->id,
            'loyalty_points' => 0,
        ]);

        // Create Barber
        $this->barber = User::create([
            'name' => 'Barber John',
            'phone' => '628222222222',
            'password' => bcrypt('password'),
            'role' => 'barber',
        ]);
        BarberProfile::create([
            'user_id' => $this->barber->id,
            'availability_status' => 'online',
            'platform_fee_rate' => 0.20,
            'outstanding_balance' => 0.00,
            'rating_avg' => 5.00,
            'rating_count' => 0,
        ]);

        // Create Completed Order
        $this->completedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'completed',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Jl. Sudirman No. 1',
            'service_price_subtotal' => 50000.00,
            'travel_fee' => 10000.00,
            'total_price' => 60000.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Test successful review submission by customer.
     */
    public function test_customer_can_submit_review_on_completed_order(): void
    {
        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$this->completedOrder->id}/review", [
                'rating' => 5,
                'comment' => 'Pelayanan sangat memuaskan dan rapi!',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'order_id' => $this->completedOrder->id,
                    'customer_name' => 'Budi S.',
                    'rating' => 5,
                    'comment' => 'Pelayanan sangat memuaskan dan rapi!',
                ],
            ]);

        $this->assertDatabaseHas('barber_reviews', [
            'order_id' => $this->completedOrder->id,
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'rating' => 5,
        ]);

        // Check barber profile updated
        $barberProfile = $this->barber->barberProfile->fresh();
        $this->assertEquals(5.00, (float) $barberProfile->rating_avg);
        $this->assertEquals(1, $barberProfile->rating_count);
    }

    /**
     * Test validation error when rating is missing or invalid.
     */
    public function test_review_requires_valid_rating(): void
    {
        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$this->completedOrder->id}/review", [
                'rating' => 6, // Invalid rating > 5
                'comment' => 'Great',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rating']);
    }

    /**
     * Test customer cannot review order belonging to another customer.
     */
    public function test_customer_cannot_review_other_customers_order(): void
    {
        $otherCustomer = User::create([
            'name' => 'Ahmad Pratama',
            'phone' => '628333333333',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        $token = $otherCustomer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$this->completedOrder->id}/review", [
                'rating' => 4,
                'comment' => 'Trying to review another customer order',
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Order ini bukan milik Anda.',
            ]);
    }

    /**
     * Test customer cannot review incomplete order.
     */
    public function test_cannot_review_incomplete_order(): void
    {
        $inProgressOrder = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'in_progress',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Jl. Sudirman No. 1',
            'service_price_subtotal' => 50000.00,
            'travel_fee' => 10000.00,
            'total_price' => 60000.00,
            'payment_method' => 'cash',
            'payment_status' => 'pending',
        ]);

        $token = $this->customer->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$inProgressOrder->id}/review", [
                'rating' => 5,
                'comment' => 'Early review',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Hanya order yang sudah selesai yang dapat diulas.',
            ]);
    }

    /**
     * Test prevention of duplicate reviews for the same order.
     */
    public function test_prevents_duplicate_review_on_same_order(): void
    {
        $token = $this->customer->createToken('test-token')->plainTextToken;

        // First review
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$this->completedOrder->id}/review", [
                'rating' => 5,
                'comment' => 'First review',
            ])->assertStatus(201);

        // Second review attempt
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/orders/{$this->completedOrder->id}/review", [
                'rating' => 4,
                'comment' => 'Second review attempt',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Order ini sudah pernah diulas.',
            ]);
    }

    /**
     * Test rating_avg and rating_count calculation accuracy across multiple reviews.
     */
    public function test_rating_avg_and_count_calculation_accuracy(): void
    {
        // Customer 1 reviews order 1 with rating 5
        BarberReview::create([
            'order_id' => $this->completedOrder->id,
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'rating' => 5,
            'comment' => 'Rating 5',
        ]);

        // Create Order 2 and Customer 2
        $customer2 = User::create([
            'name' => 'Ahmad Pratama',
            'phone' => '628444444444',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        $order2 = Order::create([
            'customer_id' => $customer2->id,
            'barber_id' => $this->barber->id,
            'status' => 'completed',
            'address_lat' => -6.2088,
            'address_lng' => 106.8456,
            'address_detail' => 'Jl. Thamrin',
            'service_price_subtotal' => 60000.00,
            'travel_fee' => 10000.00,
            'total_price' => 70000.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        // Submit second review (rating 4) via Service
        app(ReviewService::class)->createReview($customer2, $order2, 4, 'Rating 4');

        // Total reviews = 2, Sum = 9, Avg = 4.50
        $barberProfile = $this->barber->barberProfile->fresh();
        $this->assertEquals(4.50, (float) $barberProfile->rating_avg);
        $this->assertEquals(2, $barberProfile->rating_count);
    }

    /**
     * Test public endpoint GET /api/v1/barbers/{barber}/reviews with name censoring.
     */
    public function test_get_public_barber_reviews_with_censored_names(): void
    {
        // Create reviews with different customer name formats
        BarberReview::create([
            'order_id' => $this->completedOrder->id,
            'customer_id' => $this->customer->id, // Budi Santoso
            'barber_id' => $this->barber->id,
            'rating' => 5,
            'comment' => 'Bagus sekali',
        ]);

        $response = $this->getJson("/api/v1/barbers/{$this->barber->id}/reviews");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    [
                        'customer_name' => 'Budi S.',
                        'rating' => 5,
                        'comment' => 'Bagus sekali',
                    ],
                ],
            ]);
    }
}
