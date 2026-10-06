<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerWalletTopUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_can_view_top_up_page(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $wallet = Wallet::create([
            'user_id' => $user->id,
            'balance' => 75000.00,
            'held_balance' => 0.00,
        ]);

        $response = $this->actingAs($user)->get(route('customer.wallet.topup'));

        $response->assertStatus(200);
        $response->assertViewIs('customer.wallet.topup');
        $response->assertViewHas('wallet');
    }

    public function test_unauthenticated_user_cannot_access_top_up_page(): void
    {
        $response = $this->get('/customer/wallet/topup');

        // Should either redirect to login or be unauthorized
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401]));
    }

    public function test_customer_can_submit_top_up_request_with_valid_receipt(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $file = UploadedFile::fake()->image('receipt.jpg', 800, 600)->size(1500); // 1.5MB <= 2MB

        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => 150000,
            'proof' => $file,
        ]);

        $response->assertRedirect(route('customer.wallet.topup'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
        ]);

        $wallet = $user->refresh()->wallet;
        $this->assertNotNull($wallet);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $wallet->id,
            'type' => 'topup',
            'amount' => 150000.00,
            'status' => 'pending',
        ]);

        $transaction = Transaction::where('wallet_id', $wallet->id)->first();
        $this->assertNotNull($transaction->proof);
        Storage::disk('public')->assertExists($transaction->proof);
    }

    public function test_top_up_submission_fails_if_file_exceeds_2mb(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        // 2500 KB > 2048 KB (2MB limit)
        $file = UploadedFile::fake()->image('large_receipt.jpg')->size(2500);

        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => 100000,
            'proof' => $file,
        ]);

        $response->assertSessionHasErrors(['proof']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_top_up_submission_fails_if_file_is_not_an_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => 50000,
            'proof' => $file,
        ]);

        $response->assertSessionHasErrors(['proof']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_top_up_submission_fails_if_amount_is_missing_or_invalid(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $file = UploadedFile::fake()->image('receipt.png')->size(500);

        // Missing amount
        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'proof' => $file,
        ]);
        $response->assertSessionHasErrors(['amount']);

        // Amount <= 0
        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => 0,
            'proof' => $file,
        ]);
        $response->assertSessionHasErrors(['amount']);

        // Negative amount
        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => -50000,
            'proof' => $file,
        ]);
        $response->assertSessionHasErrors(['amount']);
    }

    public function test_top_up_submission_fails_if_proof_is_missing(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);

        $response = $this->actingAs($user)->post(route('customer.wallet.topup.store'), [
            'amount' => 50000,
        ]);

        $response->assertSessionHasErrors(['proof']);
        $this->assertDatabaseCount('transactions', 0);
    }
}
