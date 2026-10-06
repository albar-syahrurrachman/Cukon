<?php

namespace Tests\Feature;

use App\Models\BarberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBarberUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $barber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'phone' => '628999999999',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->barber = User::create([
            'name' => 'Barber Original',
            'email' => 'barber@test.com',
            'phone' => '628888888888',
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

    public function test_admin_can_update_barber_account_and_reset_password(): void
    {
        $token = $this->admin->createToken('admin-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/admin/barbers/{$this->barber->id}", [
                'name' => 'Barber Updated',
                'email' => 'barber_updated@test.com',
                'phone' => '628888888999',
                'platform_fee_rate' => 0.15,
                'new_password' => 'newpassword123',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->barber->id,
                    'name' => 'Barber Updated',
                    'email' => 'barber_updated@test.com',
                    'phone' => '628888888999',
                    'platform_fee_rate' => '0.1500',
                    'must_change_password' => true,
                ],
                'message' => 'Akun mobile barber berhasil diperbarui.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->barber->id,
            'name' => 'Barber Updated',
            'email' => 'barber_updated@test.com',
            'must_change_password' => 1,
        ]);

        $this->assertDatabaseHas('barber_profiles', [
            'user_id' => $this->barber->id,
            'platform_fee_rate' => 0.15,
        ]);
    }

    public function test_admin_can_delete_barber(): void
    {
        $token = $this->admin->createToken('admin-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/admin/barbers/{$this->barber->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pegawai barber berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('users', [
            'id' => $this->barber->id,
        ]);
    }
}
