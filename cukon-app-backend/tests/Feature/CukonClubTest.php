<?php

namespace Tests\Feature;

use App\Models\CustomerProfile;
use App\Models\Membership;
use App\Models\Service;
use App\Models\User;
use App\Models\UserMembership;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\MembershipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CukonClubTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private string $customerToken;

    private Service $service;

    private Membership $silverPackage;

    private Membership $goldPackage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(MembershipSeeder::class);

        $this->customer = User::create([
            'name' => 'Customer VIP Test',
            'phone' => '6281234599999',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        CustomerProfile::create([
            'user_id' => $this->customer->id,
            'loyalty_points' => 0,
        ]);

        $this->customerToken = $this->customer->createToken('customer-token')->plainTextToken;

        $this->service = Service::firstOrCreate(
            ['name' => 'Cukur Rambut VIP Test'],
            [
                'category' => 'Haircut',
                'description' => 'Layanan cukur test',
                'price' => 50000.00,
                'estimated_duration_minutes' => 30,
                'is_active' => true,
            ]
        );

        $this->silverPackage = Membership::where('name', 'CUKON Silver Club')->firstOrFail();
        $this->goldPackage = Membership::where('name', 'CUKON Gold VIP Club')->firstOrFail();
    }

    public function test_customer_can_view_and_subscribe_to_membership(): void
    {
        // 1. View membership list
        $resList = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->getJson('/api/v1/customer/memberships');

        $resList->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertCount(2, $resList->json('data'));

        // 2. Subscribe to Gold Package
        $resSub = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson("/api/v1/customer/memberships/{$this->goldPackage->id}/subscribe");

        $resSub->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonPath('data.membership_id', $this->goldPackage->id)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('user_memberships', [
            'user_id' => $this->customer->id,
            'membership_id' => $this->goldPackage->id,
            'status' => 'active',
        ]);

        // 3. Try to subscribe again while active -> assert 422
        $resSubAgain = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson("/api/v1/customer/memberships/{$this->silverPackage->id}/subscribe");

        $resSubAgain->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Anda masih memiliki paket VIP yang aktif.',
            ]);
    }

    public function test_vip_membership_discounts_in_estimate_order_and_golden_rule_5(): void
    {
        // 1. Estimate without VIP membership
        $resEstimateBefore = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson('/api/v1/customer/orders/estimate', [
                'service_ids' => [$this->service->id],
                'lat' => -6.2500,
                'lng' => 106.8000,
            ]);

        $resEstimateBefore->assertStatus(200)
            ->assertJsonPath('data.is_vip', false)
            ->assertJsonPath('data.service_subtotal', 50000)
            ->assertJsonPath('data.service_discount', 0)
            ->assertJsonPath('data.travel_fee_discount', 0);

        $travelFeeNormal = $resEstimateBefore->json('data.travel_fee');
        $this->assertGreaterThan(0, $travelFeeNormal);

        // 2. Subscribe customer to Gold VIP Club (10% discount & Free Travel Fee)
        UserMembership::create([
            'user_id' => $this->customer->id,
            'membership_id' => $this->goldPackage->id,
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'price_paid' => $this->goldPackage->price,
        ]);

        // 3. Estimate with active Gold VIP Club
        $resEstimateAfter = $this->withHeader('Authorization', 'Bearer '.$this->customerToken)
            ->postJson('/api/v1/customer/orders/estimate', [
                'service_ids' => [$this->service->id],
                'lat' => -6.2500,
                'lng' => 106.8000,
            ]);

        $resEstimateAfter->assertStatus(200)
            ->assertJsonPath('data.is_vip', true)
            ->assertJsonPath('data.vip_membership_name', 'CUKON Gold VIP Club')
            ->assertJsonPath('data.travel_fee', 0)
            ->assertJsonPath('data.travel_fee_discount', $travelFeeNormal)
            ->assertJsonPath('data.service_discount', 5000)
            // GOLDEN RULE #5: service_subtotal HARUS tetap harga asli sebelum diskon!
            ->assertJsonPath('data.service_subtotal', 50000);

        $totalPriceAfter = $resEstimateAfter->json('data.total_price');
        // Total price should be 50000 - 5000 + 0 travel fee = 45000
        $this->assertEquals(45000, $totalPriceAfter);
    }
}
