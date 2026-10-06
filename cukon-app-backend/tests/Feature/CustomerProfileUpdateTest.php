<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_connected_customer_demographics_are_forwarded_to_hub_auth_and_cached(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-123']);
        $profile = [
            'name' => 'Test Customer',
            'date_of_birth' => '1990-04-12',
            'gender' => 'female',
            'marital_status' => 'married',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($user, $profile): void {
            $mock->shouldReceive('updateProfile')
                ->once()
                ->with($user->uuid, $profile)
                ->andReturn(['success' => true, 'data' => $profile]);
        });

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/customer/profile', [
                ...$profile,
                'user_uuid' => 'untrusted-user-uuid',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.date_of_birth', '1990-04-12')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.marital_status', 'married');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'date_of_birth' => '1990-04-12',
            'gender' => 'female',
            'marital_status' => 'married',
        ]);
    }

    public function test_hub_auth_profile_update_uses_verified_bearer_identity_not_request_uuid(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-verified']);
        $profile = [
            'name' => 'Verified Customer',
            'date_of_birth' => '2007-11-07',
            'gender' => 'female',
            'marital_status' => 'single',
        ];
        $inputProfile = [
            'name' => 'Verified Customer',
            'date_of_birth' => '07/11/2007',
            'gender' => 'Perempuan',
            'marital_status' => 'Belum Menikah',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($profile, $user): void {
            $mock->shouldReceive('getProfile')
                ->once()
                ->with('hub-auth-token')
                ->andReturn([
                    'success' => true,
                    'data' => ['uuid' => $user->uuid],
                ]);
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with([
                    'date_of_birth' => '07/11/2007',
                    'gender' => 'Perempuan',
                    'marital_status' => 'Belum Menikah',
                ])
                ->andReturn($profile);
            $mock->shouldReceive('updateProfile')
                ->once()
                ->with($user->uuid, $profile, 'hub-auth-token')
                ->andReturn(['success' => true, 'data' => $profile]);
        });

        $this->putJson('/api/v1/customer/profile/hub-auth', [
            ...$inputProfile,
            'user_uuid' => 'untrusted-user-uuid',
        ], ['Authorization' => 'Bearer hub-auth-token'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.gender', 'female');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Verified Customer',
            'gender' => 'female',
        ]);
    }

    public function test_hub_auth_profile_update_requires_a_bearer_token(): void
    {
        $this->putJson('/api/v1/customer/profile/hub-auth', [
            'name' => 'Unauthenticated Customer',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_hub_auth_profile_update_returns_upstream_failure_instead_of_success(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-forbidden']);
        $profile = [
            'date_of_birth' => '1990-04-12',
            'gender' => 'female',
            'marital_status' => 'single',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($profile, $user): void {
            $mock->shouldReceive('getProfile')
                ->once()
                ->with('hub-auth-token')
                ->andReturn([
                    'success' => true,
                    'data' => ['uuid' => $user->uuid],
                ]);
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with($profile)
                ->andReturn($profile);
            $mock->shouldReceive('updateProfile')
                ->once()
                ->with($user->uuid, $profile, 'hub-auth-token')
                ->andReturn([
                    'success' => false,
                    'status' => 403,
                    'message' => 'Internal secret tidak valid.',
                ]);
        });

        $this->putJson('/api/v1/customer/profile/hub-auth', $profile, [
            'Authorization' => 'Bearer hub-auth-token',
        ])
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Internal secret tidak valid.');
    }

    public function test_hub_auth_service_sends_internal_secret_and_canonical_profile_payload(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/update-profile' => Http::response([
                'success' => true,
                'data' => [
                    'date_of_birth' => '2007-11-07',
                    'gender' => 'female',
                    'marital_status' => 'single',
                    'user_uuid' => 'hub-user-123',
                    'token' => 'sensitive-test-token',
                ],
            ]),
        ]);

        \Illuminate\Support\Facades\Log::shouldReceive('info')
            ->once()
            ->with(
                'Hub Auth profile update response.',
                \Mockery::on(function (array $context): bool {
                    return $context['status'] === 200
                        && $context['response_body']['data']['date_of_birth'] === '2007-11-07'
                        && $context['response_body']['data']['gender'] === 'female'
                        && $context['response_body']['data']['marital_status'] === 'single'
                        && $context['response_body']['data']['user_uuid'] === '[REDACTED]'
                        && $context['response_body']['data']['token'] === '[REDACTED]';
                }),
            );

        $result = (new HubAuthService())->updateProfile('hub-user-123', [
            'name' => 'Test Customer',
            'date_of_birth' => '07/11/2007',
            'gender' => 'Perempuan',
            'marital_status' => 'Belum Menikah',
            'user_uuid' => 'untrusted-user-uuid',
            'unknown_field' => 'ignored',
        ]);

        $this->assertTrue($result['success']);
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/internal/update-profile'
                && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
                && $request->data() === [
                    'name' => 'Test Customer',
                    'date_of_birth' => '2007-11-07',
                    'gender' => 'female',
                    'marital_status' => 'single',
                    'user_uuid' => 'hub-user-123',
                ];
        });
    }

    public function test_hub_auth_service_returns_upstream_error_status_and_message(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/update-profile' => Http::response([
                'success' => false,
                'message' => 'Internal secret tidak valid.',
            ], 403),
        ]);

        $result = (new HubAuthService())->updateProfile('hub-user-123', [
            'gender' => 'female',
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame(403, $result['status']);
        $this->assertSame('Internal secret tidak valid.', $result['message']);
    }

    public function test_hub_auth_service_does_not_report_success_when_profile_read_is_stale(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        Http::fakeSequence()
            ->push(['success' => true, 'data' => []], 200)
            ->push([
                'success' => true,
                'data' => [
                    'date_of_birth' => '2000-01-19',
                    'gender' => 'male',
                    'marital_status' => 'single',
                ],
            ], 200);

        $result = (new HubAuthService())->updateProfile(
            'hub-user-123',
            [
                'date_of_birth' => '2007-11-07',
                'gender' => 'female',
                'marital_status' => 'single',
            ],
            'hub-auth-token',
        );

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status']);
        $this->assertStringContainsString('date_of_birth', $result['message']);
        $this->assertStringContainsString('gender', $result['message']);
    }
}