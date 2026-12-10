<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarberInviteAndEnforcePasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@cukon.com',
            'phone' => '628999000111',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }

    public function test_full_barber_invite_login_and_enforce_password_flow(): void
    {
        $adminToken = $this->admin->createToken('admin-token')->plainTextToken;

        // 1. Admin invites barber
        $inviteResponse = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson('/api/v1/admin/barbers/invite', [
                'name' => 'Barber Budi',
                'email' => 'budi.barber@test.com',
                'phone' => '628123999888',
                'platform_fee_rate' => 0.20,
                'must_change_password' => true,
            ]);

        $inviteResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => ['user_id', 'name', 'phone', 'email', 'temp_password'],
            ]);

        $tempPassword = $inviteResponse->json('data.temp_password');
        $this->assertNotEmpty($tempPassword);
        $this->assertSame(8, strlen($tempPassword));

        // 2. Barber logs in using phone & temporary password -> must_change_password is true
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'phone' => '628123999888',
            'password' => $tempPassword,
        ]);

        $loginResponse->assertStatus(403)
            ->assertJson([
                'success' => false,
                'data' => [
                    'must_change_password' => true,
                ],
            ]);

        // 3. Barber calls enforce-change-password using phone number
        $enforceResponse = $this->postJson('/api/v1/auth/enforce-change-password', [
            'phone' => '628123999888',
            'current_password' => $tempPassword,
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $enforceResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => ['token', 'user'],
            ]);

        // Verify barberProfile is included in token response user object
        $this->assertNotNull($enforceResponse->json('data.user.id'));
        $this->assertFalse($enforceResponse->json('data.user.must_change_password'));

        // 4. Barber logs in with new password -> login succeeds normally
        $newLoginResponse = $this->postJson('/api/v1/auth/login', [
            'phone' => '628123999888',
            'password' => 'newsecret123',
        ]);

        $newLoginResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => ['token', 'user'],
            ]);
    }

    public function test_invite_normalizes_phone_and_uses_custom_password_without_forcing_password_change(): void
    {
        $adminToken = $this->admin->createToken('admin-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson('/api/v1/admin/barbers/invite', [
                'name' => 'Barber Sari',
                'phone' => '08 123-999-888',
                'email' => null,
                'password' => 'SariPass123',
                'platform_fee_rate' => 0.20,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Barber Sari')
            ->assertJsonPath('data.phone', '628123999888')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.temp_password', 'SariPass123');

        $barber = User::where('phone', '628123999888')->firstOrFail();
        $this->assertTrue(Hash::check('SariPass123', $barber->password));
        $this->assertFalse((bool) $barber->must_change_password);

        $legacyPhoneResponse = $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson('/api/v1/admin/barbers/invite', [
                'name' => 'Barber Bima',
                'phone' => '8 123-999-887',
                'password' => 'BimaPass123',
            ]);

        $legacyPhoneResponse->assertCreated()
            ->assertJsonPath('data.phone', '628123999887');
    }

    public function test_invite_rejects_custom_password_shorter_than_eight_characters(): void
    {
        $adminToken = $this->admin->createToken('admin-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->postJson('/api/v1/admin/barbers/invite', [
                'name' => 'Barber Short Password',
                'phone' => '628123999886',
                'password' => '1234567',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_enforced_password_change_rejects_password_shorter_than_eight_characters(): void
    {
        $this->postJson('/api/v1/auth/enforce-change-password', [
            'current_password' => 'temporary',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
