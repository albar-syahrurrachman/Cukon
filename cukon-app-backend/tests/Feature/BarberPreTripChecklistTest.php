<?php

namespace Tests\Feature;

use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberPreTripChecklistTest extends TestCase
{
    use RefreshDatabase;

    private User $barber;

    private User $otherBarber;

    private User $customer;

    private Service $service;

    private Order $order;

    private string $barberToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->barber = User::create([
            'name' => 'Ahmad Barber',
            'email' => 'ahmad.barber@cukon.test',
            'phone' => '081122334455',
            'password' => bcrypt('password123'),
            'role' => 'barber',
        ]);

        $this->barberToken = $this->barber->createToken('barber-token')->plainTextToken;

        $this->otherBarber = User::create([
            'name' => 'Dedi Barber',
            'email' => 'dedi.barber@cukon.test',
            'phone' => '089988776655',
            'password' => bcrypt('password123'),
            'role' => 'barber',
        ]);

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

        Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 0,
            'held_balance' => 90000.00,
        ]);

        $this->service = Service::create([
            'name' => 'Signature Haircut',
            'category' => 'Haircut',
            'description' => 'Potong rambut eksekutif + cuci rambut + styling.',
            'price' => 75000.00,
            'estimated_duration_minutes' => 45,
            'is_active' => true,
        ]);

        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'status' => 'accepted',
            'address_lat' => -6.2088000,
            'address_lng' => 106.8456000,
            'address_detail' => 'Jl. Sudirman No. 12, Jakarta Pusat',
            'service_price_subtotal' => 75000.00,
            'travel_fee' => 15000.00,
            'total_price' => 90000.00,
            'payment_method' => 'wallet',
            'payment_status' => 'paid',
            'accepted_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $this->order->id,
            'service_id' => $this->service->id,
            'price_at_order' => 75000.00,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_barber_order_show_page(): void
    {
        $response = $this->get(route('barber.order.show', $this->order->id));
        $response->assertRedirect(route('login'));
    }

    public function test_unassigned_barber_cannot_access_order_page(): void
    {
        $response = $this->actingAs($this->otherBarber)->get(route('barber.order.show', $this->order->id));
        $response->assertStatus(403);
    }

    public function test_assigned_barber_can_view_order_show_page_with_checklist_ui(): void
    {
        $response = $this->actingAs($this->barber)->get(route('barber.order.show', $this->order->id));

        $response->assertStatus(200);
        $response->assertSee('Budi Santoso');
        $response->assertSee('Jl. Sudirman No. 12');
        $response->assertSee('Signature Haircut');
        $response->assertSee('Mulai Perjalanan');
        $response->assertSee('Alat steril dan lengkap');
        $response->assertSee('Setuju menolak cukur di kamar');
    }

    public function test_trip_start_is_blocked_on_web_if_sop_checklist_is_bypassed(): void
    {
        $response = $this->actingAs($this->barber)
            ->from(route('barber.order.show', $this->order->id))
            ->post(route('barber.order.start-trip', $this->order->id), [
                // Missing sop_agreed
            ]);

        $response->assertRedirect(route('barber.order.show', $this->order->id));
        $response->assertSessionHasErrors(['sop_agreed']);

        $this->order->refresh();
        $this->assertEquals('accepted', $this->order->status);
        $this->assertNull($this->order->started_at);
    }

    public function test_trip_start_succeeds_on_web_when_sop_checklist_is_agreed(): void
    {
        $response = $this->actingAs($this->barber)
            ->from(route('barber.order.show', $this->order->id))
            ->post(route('barber.order.start-trip', $this->order->id), [
                'sop_agreed' => '1',
            ]);

        $response->assertRedirect(route('barber.order.show', $this->order->id));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->order->refresh();
        $this->assertEquals('on_the_way', $this->order->status);
        $this->assertNotNull($this->order->started_at);
    }

    public function test_trip_start_is_blocked_on_api_if_sop_checklist_is_bypassed(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->barberToken)
            ->patchJson("/api/v1/barber/orders/{$this->order->id}/status", [
                'status' => 'on_the_way',
                // sop_agreed missing or false
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertArrayHasKey('sop_agreed', $response->json('errors'));

        $this->order->refresh();
        $this->assertEquals('accepted', $this->order->status);
    }

    public function test_trip_start_succeeds_on_api_when_sop_checklist_is_agreed(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->barberToken)
            ->patchJson("/api/v1/barber/orders/{$this->order->id}/status", [
                'status' => 'on_the_way',
                'sop_agreed' => 1,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->order->refresh();
        $this->assertEquals('on_the_way', $this->order->status);
        $this->assertNotNull($this->order->started_at);
    }

    public function test_subsequent_status_updates_work_normally_without_sop_agreed(): void
    {
        // First move order to on_the_way
        $this->order->update([
            'status' => 'on_the_way',
            'started_at' => now(),
        ]);

        // Transition to in_progress via web
        $response = $this->actingAs($this->barber)
            ->from(route('barber.order.show', $this->order->id))
            ->post(route('barber.order.status', $this->order->id), [
                'status' => 'in_progress',
            ]);

        $response->assertRedirect(route('barber.order.show', $this->order->id));
        $this->order->refresh();
        $this->assertEquals('in_progress', $this->order->status);

        // Transition to completed via API
        $apiResponse = $this->withHeader('Authorization', 'Bearer '.$this->barberToken)
            ->patchJson("/api/v1/barber/orders/{$this->order->id}/status", [
                'status' => 'completed',
            ]);

        $apiResponse->assertStatus(200);
        $this->order->refresh();
        $this->assertEquals('completed', $this->order->status);
        $this->assertNotNull($this->order->completed_at);
    }
}
