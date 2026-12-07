<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_report_returns_paginated_orders_for_the_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $orderDate = Carbon::parse('2026-12-05 09:00:00');

        for ($index = 0; $index < 11; $index++) {
            Order::factory()->create([
                'created_at' => $orderDate->copy()->addMinutes($index),
            ]);
        }

        Order::factory()->create([
            'created_at' => Carbon::parse('2026-11-30 23:59:59'),
        ]);

        $url = '/api/v1/admin/reports/transactions?start_date=2026-12-01&end_date=2026-12-31';

        $firstPage = $this->actingAs($admin, 'sanctum')
            ->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.total_orders', 11)
            ->assertJsonPath('data.orders_pagination.current_page', 1)
            ->assertJsonPath('data.orders_pagination.last_page', 2)
            ->assertJsonPath('data.orders_pagination.total', 11)
            ->assertJsonCount(10, 'data.orders');

        $secondPage = $this->actingAs($admin, 'sanctum')
            ->getJson($url . '&orders_page=2')
            ->assertOk()
            ->assertJsonPath('data.orders_pagination.current_page', 2)
            ->assertJsonCount(1, 'data.orders');

        $this->assertNotSame(
            $firstPage->json('data.orders.0.id'),
            $secondPage->json('data.orders.0.id'),
        );
    }
}
