<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'phone' => '6281234567890',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Akun berhasil dibuat, selamat datang di CUKON.',
            ])
            ->assertJsonStructure([
                'data' => ['token', 'user' => ['id', 'role', 'status']],
                'message',
            ]);

        $this->assertDatabaseHas('users', [
            'phone' => '6281234567890',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $this->assertNotNull(User::where('phone', '6281234567890')->value('otp_verified_at'));

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $response->json('data.user.id'),
            'loyalty_points' => 0,
        ]);
    }

    public function test_customer_can_login()
    {
        // First register
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'phone' => '6281234567890',
            'password' => 'password123',
        ]);

        // Then login
        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '6281234567890',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => ['token', 'user'],
                'message',
            ]);
    }

    public function test_admin_can_invite_barber()
    {
        Log::shouldReceive('info')->once();

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'phone' => '6281234560000',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/admin/barbers/invite', [
            'name' => 'Barber John',
            'phone' => '6281234567891',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('users', [
            'phone' => '6281234567891',
            'role' => 'barber',
            'must_change_password' => 1,
        ]);
    }
}
