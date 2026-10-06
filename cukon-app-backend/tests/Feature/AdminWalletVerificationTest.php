<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWalletVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Wallet $customerWallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Cukon',
            'email' => 'admin@cukon.test',
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@cukon.test',
            'role' => 'customer',
        ]);

        $this->customerWallet = Wallet::create([
            'user_id' => $this->customer->id,
            'balance' => 50000.00,
            'held_balance' => 0.00,
        ]);
    }

    public function test_admin_can_view_wallet_verification_page_with_pending_topups(): void
    {
        $pendingTopup = Transaction::create([
            'wallet_id' => $this->customerWallet->id,
            'type' => 'topup',
            'amount' => 100000.00,
            'status' => 'pending',
            'proof' => 'proofs/receipt_123.jpg',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.wallet.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.wallet.index');
        $response->assertViewHas('pendingTopups');
        $response->assertSee('Budi Santoso');
        $response->assertSee('100.000');
    }

    public function test_non_admin_cannot_access_wallet_verification_page(): void
    {
        // Unauthenticated
        $response = $this->get('/admin/wallet');
        $response->assertRedirect(route('admin.login'));

        // Customer role
        $response = $this->actingAs($this->customer)->get('/admin/wallet');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_approve_pending_top_up(): void
    {
        $pendingTopup = Transaction::create([
            'wallet_id' => $this->customerWallet->id,
            'type' => 'topup',
            'amount' => 150000.00,
            'status' => 'pending',
            'proof' => 'proofs/receipt_456.jpg',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.wallet.topup.approve', $pendingTopup));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pendingTopup->refresh();
        $this->assertEquals('approved', $pendingTopup->status);

        $this->customerWallet->refresh();
        $this->assertEquals(200000.00, $this->customerWallet->balance);
    }

    public function test_approving_already_approved_top_up_handles_error(): void
    {
        $approvedTopup = Transaction::create([
            'wallet_id' => $this->customerWallet->id,
            'type' => 'topup',
            'amount' => 50000.00,
            'status' => 'approved',
            'proof' => 'proofs/receipt_789.jpg',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.wallet.topup.approve', $approvedTopup));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->customerWallet->refresh();
        // Balance remains unchanged (50000)
        $this->assertEquals(50000.00, $this->customerWallet->balance);
    }

    public function test_admin_can_reject_pending_top_up(): void
    {
        $pendingTopup = Transaction::create([
            'wallet_id' => $this->customerWallet->id,
            'type' => 'topup',
            'amount' => 75000.00,
            'status' => 'pending',
            'proof' => 'proofs/fake_receipt.jpg',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.wallet.topup.reject', $pendingTopup));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pendingTopup->refresh();
        $this->assertEquals('rejected', $pendingTopup->status);

        $this->customerWallet->refresh();
        $this->assertEquals(50000.00, $this->customerWallet->balance);
    }

    public function test_rejecting_non_pending_top_up_handles_error(): void
    {
        $approvedTopup = Transaction::create([
            'wallet_id' => $this->customerWallet->id,
            'type' => 'topup',
            'amount' => 50000.00,
            'status' => 'approved',
            'proof' => 'proofs/receipt_999.jpg',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.wallet.topup.reject', $approvedTopup));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
