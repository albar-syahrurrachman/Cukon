<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class CustomerProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_auth_profile_fetch_normalizes_avatar_url_aliases(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/customer/profile' => Http::response([
                'success' => true,
                'data' => [
                    'user' => [
                        'uuid' => 'hub-user-123',
                        'avatar' => 'https://hubauth.test/avatars/latest.png',
                    ],
                ],
            ]),
        ]);

        $result = (new HubAuthService())->getProfile('active-hub-auth-token');

        $this->assertTrue($result['success']);
        $this->assertSame(
            'https://hubauth.test/avatars/latest.png',
            $result['data']['photo_url'],
        );
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/customer/profile'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Bearer active-hub-auth-token');
        });
    }

    public function test_password_change_uses_the_authenticated_cukon_user_identity(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.test',
            'phone' => '081234567890',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'customer@example.test',
                    [
                        'identifier' => 'customer@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ], [
            'Authorization' => 'Bearer active-hub-auth-token',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);
    }

    public function test_password_change_rejects_reusing_the_current_password(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.test',
            'phone' => '081234567890',
            'uuid' => null,
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldNotReceive('changePassword');
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'old_password' => 'same-password-123',
            'new_password' => 'same-password-123',
            'new_password_confirmation' => 'same-password-123',
        ])
            ->assertUnprocessable()
            ->assertExactJson([
                'success' => false,
                'message' => 'Password baru tidak boleh sama dengan password lama.',
            ]);
    }

    public function test_password_change_proxy_without_identity_returns_validation_error_not_unauthorized(): void
    {
        $this->postJson('/api/v1/change-password', [
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Email atau nomor telepon akun tidak ditemukan.');
    }

    public function test_password_change_uses_request_email_when_authenticated_user_has_no_email(): void
    {
        $user = User::factory()->create([
            'email' => null,
            'phone' => null,
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'customer@example.test',
                    [
                        'identifier' => 'customer@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'email' => 'customer@example.test',
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_password_change_uses_payload_identifier_when_sanctum_user_is_null(): void
    {
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'customer@example.test',
                    [
                        'identifier' => 'customer@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->postJson('/api/v1/change-password', [
            'identifier' => 'customer@example.test',
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);
    }

    public function test_password_change_proxy_returns_hub_auth_validation_failure(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.test',
            'phone' => '081234567890',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'customer@example.test',
                    [
                        'identifier' => 'customer@example.test',
                        'old_password' => 'incorrect-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => false,
                    'status' => 422,
                    'message' => 'Kata sandi lama tidak sesuai.',
                ]);
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'old_password' => 'incorrect-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ], [
            'Authorization' => 'Bearer active-hub-auth-token',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Kata sandi lama tidak sesuai.');
    }

    public function test_password_change_proxy_preserves_hub_auth_bad_request_status(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.test',
            'phone' => '081234567890',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->andReturn([
                    'success' => false,
                    'status' => 400,
                    'message' => 'Permintaan perubahan kata sandi tidak valid.',
                ]);
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])
            ->assertBadRequest()
            ->assertJsonPath('message', 'Permintaan perubahan kata sandi tidak valid.');
    }

    public function test_password_change_proxy_does_not_return_hub_auth_401_for_authenticated_user(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.test',
            'phone' => '081234567890',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->andReturn([
                    'success' => false,
                    'status' => 401,
                    'message' => 'Hub Auth rejected the temporary token.',
                ]);
        });

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/change-password', [
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ])
            ->assertStatus(502)
            ->assertJsonPath('message', 'Hub Auth rejected the temporary token.');
    }

    public function test_hub_auth_password_change_authenticates_then_calls_password_route(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'fresh-hub-auth-token'],
            ]),
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]),
            'https://hubauth.test/api/v1/logout' => Http::response([
                'success' => true,
            ]),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
        );

        $this->assertTrue($result['success']);
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/change-password'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer fresh-hub-auth-token')
                && $request->data() === [
                    'identifier' => 'customer@example.test',
                    'old_password' => 'current-password',
                    'new_password' => 'new-password-123',
                    'new_password_confirmation' => 'new-password-123',
                ];
        });
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/login'
                && $request->method() === 'POST'
                && $request->data() === [
                    'email_or_phone' => 'customer@example.test',
                    'password' => 'current-password',
                    'app_code' => 'cukon',
                ];
        });
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/logout'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer fresh-hub-auth-token');
        });
    }

    public function test_hub_auth_password_change_forwards_bearer_and_original_payload(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]),
        ]);

        $payload = [
            'identifier' => 'customer@example.test',
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ];
        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            $payload,
            'incoming-hub-auth-token',
        );

        $this->assertTrue($result['success']);
        Http::assertSent(function (ClientRequest $request) use ($payload): bool {
            return $request->url() === 'https://hubauth.test/api/v1/change-password'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', '******')
                && $request->data() === $payload;
        });
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://hubauth.test/api/v1/login'
        );
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://hubauth.test/api/v1/logout'
        );
    }

    public function test_invalid_incoming_bearer_falls_back_to_hub_auth_login_and_forwards_payload(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/change-password' => Http::sequence()
                ->push([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401)
                ->push([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ], 200),
            'https://hubauth.test/api/v1/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'temporary-hub-auth-token'],
            ]),
            'https://hubauth.test/api/v1/logout' => Http::response([
                'success' => true,
            ]),
        ]);

        $payload = [
            'identifier' => 'customer@example.test',
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ];
        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            $payload,
            'cukon-sanctum-token',
        );

        $this->assertTrue($result['success']);
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/login'
                && $request->data() === [
                    'email_or_phone' => 'customer@example.test',
                    'password' => 'current-password',
                    'app_code' => 'cukon',
                ];
        });
        Http::assertSent(function (ClientRequest $request) use ($payload): bool {
            return $request->url() === 'https://hubauth.test/api/v1/change-password'
                && $request->data() === $payload;
        });
    }

    public function test_hub_auth_password_change_404_returns_informative_message(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'message' => 'The route api/v1/change-password could not be found.',
            ], 404),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
            'hub-auth-token',
        );

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status']);
        $this->assertStringContainsString('/api/v1/change-password', $result['message']);
        $this->assertStringNotContainsString(
            'The route api/v1/change-password could not be found.',
            $result['message'],
        );
    }

    public function test_hub_auth_base_url_with_api_prefix_does_not_duplicate_api_path(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test/api/v1']);
        Http::fake([
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
            'hub-auth-token',
        );

        $this->assertTrue($result['success']);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://hubauth.test/api/v1/change-password'
        );
    }

    public function test_hub_auth_password_change_500_returns_a_clear_proxy_error(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'fresh-hub-auth-token'],
            ]),
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'success' => false,
                'message' => 'Hub Auth password database unavailable.',
            ], 500),
            'https://hubauth.test/api/v1/logout' => Http::response([
                'success' => true,
            ]),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
        );

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status']);
        $this->assertSame('Hub Auth password database unavailable.', $result['message']);
    }

    public function test_hub_auth_password_change_422_message_is_preserved(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'fresh-hub-auth-token'],
            ]),
            'https://hubauth.test/api/v1/change-password' => Http::response([
                'success' => false,
                'message' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
                'errors' => ['new_password' => ['Gunakan kata sandi yang berbeda.']],
            ], 422),
            'https://hubauth.test/api/v1/logout' => Http::response([
                'success' => true,
            ]),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
        );

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['status']);
        $this->assertSame(
            'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
            $result['message'],
        );
        $this->assertSame(
            ['new_password' => ['Gunakan kata sandi yang berbeda.']],
            $result['errors'],
        );
    }

    public function test_hub_auth_login_400_is_returned_without_throwing(): void
    {
        config(['services.hub_auth.base_url' => 'https://hubauth.test']);
        Http::fake([
            'https://hubauth.test/api/v1/login' => Http::response([
                'success' => false,
                'message' => 'Aplikasi tidak valid.',
            ], 400),
        ]);

        $result = (new HubAuthService())->changePassword(
            'customer@example.test',
            [
                'identifier' => 'customer@example.test',
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ],
        );

        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['status']);
        $this->assertSame('Aplikasi tidak valid.', $result['message']);
    }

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
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with([
                    'date_of_birth' => $profile['date_of_birth'],
                    'gender' => $profile['gender'],
                    'marital_status' => $profile['marital_status'],
                ])
                ->andReturn([
                    'date_of_birth' => $profile['date_of_birth'],
                    'gender' => $profile['gender'],
                    'marital_status' => $profile['marital_status'],
                ]);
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

    public function test_customer_profile_update_normalizes_indonesian_demographics_before_forwarding(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-localized-profile']);
        $input = [
            'gender' => 'Laki-laki',
            'marital_status' => 'Belum menikah',
        ];
        $normalized = [
            'gender' => 'male',
            'marital_status' => 'single',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($user, $input, $normalized): void {
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with($input)
                ->andReturn($normalized);
            $mock->shouldReceive('updateProfile')
                ->once()
                ->with($user->uuid, $normalized)
                ->andReturn(['success' => true, 'data' => $normalized]);
        });

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/customer/profile', $input)
            ->assertOk()
            ->assertJsonPath('data.gender', 'male')
            ->assertJsonPath('data.marital_status', 'single');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'gender' => 'male',
            'marital_status' => 'single',
        ]);
    }

    public function test_customer_profile_update_accepts_english_demographics(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-english-profile']);
        $profile = [
            'gender' => 'male',
            'marital_status' => 'single',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($user, $profile): void {
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with($profile)
                ->andReturn($profile);
            $mock->shouldReceive('updateProfile')
                ->once()
                ->with($user->uuid, $profile)
                ->andReturn(['success' => true, 'data' => $profile]);
        });

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/customer/profile', $profile)
            ->assertOk()
            ->assertJsonPath('data.gender', 'male')
            ->assertJsonPath('data.marital_status', 'single');
    }

    public function test_customer_profile_update_rejects_invalid_gender_after_normalization(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-invalid-gender']);
        $profile = [
            'gender' => 'not-a-gender',
            'marital_status' => 'single',
        ];

        $this->mock(HubAuthService::class, function ($mock) use ($profile): void {
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with($profile)
                ->andReturn($profile);
            $mock->shouldNotReceive('updateProfile');
        });

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/customer/profile', $profile)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gender');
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

    public function test_hub_auth_avatar_upload_forwards_the_active_bearer_token(): void
    {
        $user = User::factory()->create(['uuid' => 'hub-user-avatar']);

        $this->mock(HubAuthService::class, function ($mock) use ($user): void {
            $mock->shouldReceive('getProfile')
                ->once()
                ->with('hub-auth-avatar-token')
                ->andReturn([
                    'success' => true,
                    'data' => ['uuid' => $user->uuid],
                ]);
            $mock->shouldReceive('normalizeProfileFields')
                ->once()
                ->with([])
                ->andReturn([]);
            $mock->shouldNotReceive('updateProfile');
            $mock->shouldReceive('updateAvatar')
                ->once()
                ->with(
                    'hub-auth-avatar-token',
                    \Mockery::type(UploadedFile::class),
                )
                ->andReturn([
                    'success' => true,
                    'data' => ['avatar' => 'https://hubauth.test/avatar.png'],
                ]);
        });

        $this->post('/api/v1/customer/profile/hub-auth', [
            'photo' => UploadedFile::fake()->image('avatar.jpg'),
        ], [
            'Authorization' => 'Bearer hub-auth-avatar-token',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.avatar', 'https://hubauth.test/avatar.png')
            ->assertJsonPath('data.photo_url', 'https://hubauth.test/avatar.png');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'photo_url' => 'https://hubauth.test/avatar.png',
        ]);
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

    public function test_hub_auth_avatar_service_posts_multipart_to_internal_endpoint(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/update-avatar' => Http::response([
                'success' => true,
                'data' => ['avatar' => 'https://hubauth.test/avatar.png'],
            ]),
        ]);

        $result = (new HubAuthService())->updateAvatar(
            'hub-user-avatar',
            UploadedFile::fake()->image('avatar.jpg'),
        );

        $this->assertTrue($result['success']);
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/internal/update-avatar'
                && $request->method() === 'POST'
                && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
                && $request->data()['user_uuid'] === 'hub-user-avatar'
                && $request->hasFile('photo');
        });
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

    public function test_email_change_endpoints_map_upstream_401_and_403_to_422(): void
    {
        $requestUser = User::factory()->create([
            'uuid' => 'hub-user-email-request',
            'email' => 'customer@example.test',
        ]);
        $confirmUser = User::factory()->create([
            'uuid' => 'hub-user-email-confirm',
            'email' => 'confirm@example.test',
        ]);

        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('requestEmailChange')
                ->once()
                ->with(
                    'customer@example.test',
                    'current-password',
                    'new@example.test',
                    'hub-user-email-request',
                )
                ->andReturn([
                    'success' => false,
                    'status' => 401,
                    'message' => 'Unauthenticated.',
                ]);
            $mock->shouldReceive('confirmEmailChange')
                ->once()
                ->with(
                    'confirm@example.test',
                    'confirmed@example.test',
                    '123456',
                    'hub-user-email-confirm',
                )
                ->andReturn([
                    'success' => false,
                    'status' => 403,
                    'message' => 'Hub Auth rejected the token.',
                ]);
        });

        $this->actingAs($requestUser, 'sanctum')
            ->postJson('/api/v1/customer/profile/email/request', [
                'email' => 'new@example.test',
                'password' => 'current-password',
            ], [
                'Authorization' => 'Bearer request-client-token',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->actingAs($confirmUser, 'sanctum')
            ->postJson('/api/v1/customer/profile/email/confirm', [
                'email' => 'confirmed@example.test',
                'otp' => '123456',
            ], [
                'Authorization' => 'Bearer confirm-client-token',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Hub Auth rejected the token.');
    }

    public function test_email_change_internal_requests_use_only_internal_secret_even_with_client_bearer(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/request-email-change' => Http::response([
                'success' => true,
                'message' => 'OTP sent.',
            ]),
            'https://hubauth.test/api/v1/internal/confirm-email-change' => Http::response([
                'success' => true,
                'message' => 'Email changed.',
            ]),
        ]);

        $requestUser = User::factory()->create([
            'uuid' => 'hub-user-email-request',
            'email' => 'customer@example.test',
        ]);
        $confirmUser = User::factory()->create([
            'uuid' => 'hub-user-email-confirm',
            'email' => 'confirm@example.test',
        ]);

        $this->actingAs($requestUser, 'sanctum')
            ->postJson('/api/v1/customer/profile/email/request', [
                'email' => 'new@example.test',
                'password' => 'current-password',
            ], [
                'Authorization' => 'Bearer cukon-client-token',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($confirmUser, 'sanctum')
            ->postJson('/api/v1/customer/profile/email/confirm', [
                'email' => 'new@example.test',
                'otp' => '123456',
            ], [
                'Authorization' => 'Bearer cukon-client-token',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        Http::assertSent(function (ClientRequest $request): bool {
            if ($request->hasHeader('Authorization')
                || ! $request->hasHeader('X-Internal-Secret', 'test-internal-secret')) {
                return false;
            }

            return match ($request->url()) {
                'https://hubauth.test/api/v1/internal/request-email-change' => $request->data() === [
                    'identifier' => 'customer@example.test',
                    'password' => 'current-password',
                    'new_email' => 'new@example.test',
                    'user_uuid' => 'hub-user-email-request',
                ],
                'https://hubauth.test/api/v1/internal/confirm-email-change' => $request->data() === [
                    'identifier' => 'customer@example.test',
                    'new_email' => 'new@example.test',
                    'otp' => '123456',
                    'user_uuid' => 'hub-user-email-confirm',
                ],
                default => false,
            };
        });
        Http::assertSentCount(2);
    }

    public function test_show_syncs_hub_profile_fields_and_uses_only_internal_secret(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-sync-profile',
            'name' => 'Old Name',
            'email' => 'old@example.test',
            'phone' => '081111111111',
            'date_of_birth' => '1990-01-01',
            'gender' => 'female',
            'marital_status' => 'married',
            'photo_url' => 'https://old.test/avatar.png',
        ]);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-sync-profile' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => $user->uuid,
                    'name' => 'Updated Customer',
                    'email' => 'updated@example.test',
                    'phone' => '081222222222',
                    'avatar' => 'https://hubauth.test/avatar.png',
                    'tanggal_lahir' => '2007-11-07',
                    'jenis_kelamin' => 'Laki-laki',
                    'status_pernikahan' => 'Belum menikah',
                ],
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Customer')
            ->assertJsonPath('data.email', 'updated@example.test')
            ->assertJsonPath('data.phone', '081222222222')
            ->assertJsonPath('data.date_of_birth', '2007-11-07')
            ->assertJsonPath('data.gender', 'male')
            ->assertJsonPath('data.marital_status', 'single')
            ->assertJsonPath('data.photo_url', 'https://hubauth.test/avatar.png');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Customer',
            'email' => 'updated@example.test',
            'phone' => '081222222222',
            'gender' => 'male',
            'marital_status' => 'single',
            'photo_url' => 'https://hubauth.test/avatar.png',
        ]);
        $this->assertSame('2007-11-07', $user->fresh()->date_of_birth?->toDateString());
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/internal/users/hub-user-sync-profile'
                && $request->method() === 'GET'
                && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
                && ! $request->hasHeader('Authorization');
        });
    }

    public function test_show_does_not_overwrite_local_profile_with_empty_null_or_unknown_hub_values(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-empty-profile',
            'name' => 'Keep Name',
            'email' => 'keep@example.test',
            'phone' => '081234567890',
            'date_of_birth' => '1990-01-02',
            'gender' => 'female',
            'marital_status' => 'single',
            'photo_url' => 'https://keep.test/avatar.png',
        ]);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-empty-profile' => Http::response([
                'success' => true,
                'data' => [
                    'name' => '   ',
                    'email' => null,
                    'phone' => '',
                    'avatar' => null,
                    'date_of_birth' => null,
                    'gender' => 'nonbinary',
                    'marital_status' => 'complicated',
                ],
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Keep Name')
            ->assertJsonPath('data.email', 'keep@example.test')
            ->assertJsonPath('data.phone', '081234567890')
            ->assertJsonPath('data.date_of_birth', '1990-01-02')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.marital_status', 'single')
            ->assertJsonPath('data.photo_url', 'https://keep.test/avatar.png');
    }

    public function test_show_skips_conflicting_hub_email_but_syncs_other_fields(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-conflict-profile',
            'name' => 'Old Name',
            'email' => 'old@example.test',
            'phone' => '081111111111',
        ]);
        $otherUser = User::factory()->create(['email' => 'owned@example.test']);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-conflict-profile' => Http::response([
                'success' => true,
                'data' => [
                    'name' => 'Updated Name',
                    'email' => $otherUser->email,
                    'phone' => '081222222222',
                    'avatar' => 'https://hubauth.test/new-avatar.png',
                    'date_of_birth' => '2001-02-03',
                    'gender' => 'Perempuan',
                    'marital_status' => 'Sudah menikah',
                ],
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'old@example.test')
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone', '081222222222')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.marital_status', 'married');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'old@example.test',
            'name' => 'Updated Name',
            'phone' => '081222222222',
            'gender' => 'female',
            'marital_status' => 'married',
            'photo_url' => 'https://hubauth.test/new-avatar.png',
        ]);
        $this->assertSame('2001-02-03', $user->fresh()->date_of_birth?->toDateString());
    }

    public function test_show_returns_local_profile_when_hub_profile_lookup_fails(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-failed-profile',
            'name' => 'Local Name',
            'email' => 'local@example.test',
            'gender' => 'male',
        ]);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-failed-profile' => Http::response([
                'success' => false,
                'message' => 'Upstream unavailable.',
            ], 500),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Local Name')
            ->assertJsonPath('data.email', 'local@example.test')
            ->assertJsonPath('data.gender', 'male');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Local Name',
            'email' => 'local@example.test',
            'gender' => 'male',
        ]);
    }

    public function test_show_returns_local_profile_when_hub_profile_lookup_times_out(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-timeout-profile',
            'name' => 'Local Name',
            'email' => 'local@example.test',
        ]);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-timeout-profile' => static function (): never {
                throw new \Illuminate\Http\Client\ConnectionException('Timed out.');
            },
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Local Name')
            ->assertJsonPath('data.email', 'local@example.test');
    }

    public function test_show_throttles_profile_sync_unless_refresh_is_requested(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create(['uuid' => 'hub-user-throttled-profile']);
        Cache::forget('hub-profile-sync:'.$user->id);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-throttled-profile' => Http::response([
                'success' => true,
                'data' => ['name' => 'Synced Name'],
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile')
            ->assertOk();
        $this->getJson('/api/v1/customer/profile')->assertOk();
        Http::assertSentCount(1);

        $this->getJson('/api/v1/customer/profile?refresh=1')->assertOk();
        Http::assertSentCount(2);
    }

    public function test_email_and_phone_change_internal_requests_send_uuid_without_authorization(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-contact-change',
            'email' => 'synced@example.test',
            'phone' => '081234567890',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/*' => Http::response([
                'success' => true,
                'message' => 'OTP sent.',
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/customer/profile/email/request', [
                'email' => 'new@example.test',
                'password' => 'current-password',
            ], ['Authorization' => 'Bearer client-token'])
            ->assertOk();
        $this->postJson('/api/v1/customer/profile/email/confirm', [
            'email' => 'new@example.test',
            'otp' => '123456',
        ], ['Authorization' => 'Bearer client-token'])->assertOk();
        $this->postJson('/api/v1/customer/profile/phone/request', [
            'phone' => '081298765432',
            'password' => 'current-password',
        ], ['Authorization' => 'Bearer client-token'])->assertOk();
        $this->postJson('/api/v1/customer/profile/phone/confirm', [
            'phone' => '081298765432',
            'otp' => '123456',
        ], ['Authorization' => 'Bearer client-token'])->assertOk();

        Http::assertSentCount(4);
        Http::assertSent(function (ClientRequest $request): bool {
            if (
                $request->hasHeader('Authorization')
                || ! $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
            ) {
                return false;
            }
            $data = $request->data();
            if (($data['user_uuid'] ?? null) !== 'hub-user-contact-change') {
                return false;
            }

            return match ($request->url()) {
                'https://hubauth.test/api/v1/internal/request-email-change' =>
                    ($data['identifier'] ?? null) === 'synced@example.test'
                    && ($data['new_email'] ?? null) === 'new@example.test',
                'https://hubauth.test/api/v1/internal/confirm-email-change' =>
                    ($data['identifier'] ?? null) === 'synced@example.test'
                    && ($data['new_email'] ?? null) === 'new@example.test',
                'https://hubauth.test/api/v1/internal/request-phone-change' =>
                    ($data['identifier'] ?? null) === '081234567890'
                    && ($data['new_phone'] ?? null) === '081298765432',
                'https://hubauth.test/api/v1/internal/confirm-phone-change' =>
                    ($data['identifier'] ?? null) === '081234567890'
                    && ($data['new_phone'] ?? null) === '081298765432',
                default => false,
            };
        });
    }

    public function test_password_change_uses_hub_email_when_local_email_is_stale(): void
    {
        $user = User::factory()->create([
            'uuid' => 'hub-user-password-profile',
            'email' => 'stale-local@example.test',
            'phone' => '081234567890',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('getProfileByUuid')
                ->once()
                ->with('hub-user-password-profile')
                ->andReturn([
                    'success' => true,
                    'data' => [
                        'email' => 'current-hub@example.test',
                        'phone' => '081234567890',
                    ],
                ]);
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'current-hub@example.test',
                    [
                        'identifier' => 'current-hub@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/change-password', [
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);
    }

    public function test_password_change_does_not_forward_bearer_for_sanctum_user(): void
    {
        $user = User::factory()->create([
            'uuid' => 'hub-user-password-sanctum',
            'email' => 'stale-local@example.test',
        ]);
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('getProfileByUuid')
                ->once()
                ->with('hub-user-password-sanctum')
                ->andReturn([
                    'success' => true,
                    'data' => ['email' => 'current-hub@example.test'],
                ]);
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'current-hub@example.test',
                    [
                        'identifier' => 'current-hub@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/change-password', [
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ], [
                'Authorization' => 'Bearer incoming-hub-auth-token',
            ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);
    }

    public function test_password_change_forwards_bearer_when_no_sanctum_user_exists(): void
    {
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'legacy@example.test',
                    [
                        'identifier' => 'legacy@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    'incoming-hub-auth-token',
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->postJson('/api/v1/change-password', [
            'identifier' => 'legacy@example.test',
            'old_password' => 'current-password',
            'new_password' => 'new-password-123',
            'new_password_confirmation' => 'new-password-123',
        ], [
            'Authorization' => 'Bearer incoming-hub-auth-token',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);
    }

    public function test_show_serves_local_profile_when_cache_add_throws(): void
    {
        $user = User::factory()->create([
            'uuid' => 'hub-user-cache-failure',
            'name' => 'Local Name',
            'email' => 'local@example.test',
        ]);
        Cache::shouldReceive('add')
            ->once()
            ->andThrow(new \RuntimeException('Cache backend unavailable.'));
        Log::shouldReceive('warning')
            ->once()
            ->with(
                'Hub Auth profile sync failed; serving local profile.',
                \Mockery::on(fn (array $context): bool =>
                    ($context['user_id'] ?? null) === $user->id
                    && ($context['exception'] ?? null) instanceof \RuntimeException
                ),
            );
        $this->mock(HubAuthService::class, function ($mock): void {
            $mock->shouldNotReceive('syncLocalUser');
        });

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/customer/profile?refresh=1')
            ->assertOk()
            ->assertJsonPath('data.name', 'Local Name')
            ->assertJsonPath('data.email', 'local@example.test')
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_password_change_falls_back_to_local_email_when_hub_profile_lookup_fails(): void
    {
        config([
            'services.hub_auth.base_url' => 'https://hubauth.test',
            'services.hub_auth.internal_secret' => 'test-internal-secret',
        ]);
        $user = User::factory()->create([
            'uuid' => 'hub-user-password-profile-unavailable',
            'email' => 'local@example.test',
            'phone' => '081234567890',
        ]);
        Http::fake([
            'https://hubauth.test/api/v1/internal/users/hub-user-password-profile-unavailable' => Http::response([
                'success' => false,
                'message' => 'Upstream unavailable.',
            ], 500),
        ]);
        $this->partialMock(HubAuthService::class, function ($mock): void {
            $mock->shouldReceive('changePassword')
                ->once()
                ->with(
                    'local@example.test',
                    [
                        'identifier' => 'local@example.test',
                        'old_password' => 'current-password',
                        'new_password' => 'new-password-123',
                        'new_password_confirmation' => 'new-password-123',
                    ],
                    null,
                )
                ->andReturn([
                    'success' => true,
                    'message' => 'Kata sandi berhasil diperbarui.',
                ]);
        });

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/change-password', [
                'old_password' => 'current-password',
                'new_password' => 'new-password-123',
                'new_password_confirmation' => 'new-password-123',
            ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
            ]);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://hubauth.test/api/v1/internal/users/hub-user-password-profile-unavailable'
                && $request->method() === 'GET'
                && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
                && ! $request->hasHeader('Authorization');
        });
    }
}