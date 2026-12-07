<?php

namespace App\Services;

use App\Models\FeeSettlement;
use App\Models\Order;
use App\Models\PlatformFee;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function transactionReport(
        ?string $startDate = null,
        ?string $endDate = null,
        bool $includeOrders = false,
    ): array
    {
        [$start, $end] = $this->dateRange($startDate, $endDate);

        $orders = Order::whereBetween('created_at', [$start, $end]);
        $completedOrders = (clone $orders)->where('status', 'completed');

        $totalOrders = (clone $orders)->count();
        $totalRevenue = (clone $completedOrders)->sum('total_price');
        $totalServiceRevenue = (clone $completedOrders)->sum('service_price_subtotal');
        $totalTravelFee = (clone $completedOrders)->sum('travel_fee');

        $ordersByStatus = (clone $orders)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $platformFees = PlatformFee::whereBetween('created_at', [$start, $end]);
        $totalPlatformFees = (clone $platformFees)->sum('fee_amount');
        $totalSettled = (clone $platformFees)->where('status', 'settled')->sum('fee_amount');
        $totalOutstanding = (clone $platformFees)->where('status', 'unsettled')->sum('fee_amount');

        $totalSettlementAmount = FeeSettlement::whereBetween('settled_at', [$start, $end])->sum('amount');

        $report = [
            'period' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'total_orders' => $totalOrders,
            'total_revenue' => (float) $totalRevenue,
            'total_service_revenue' => (float) $totalServiceRevenue,
            'total_travel_fee' => (float) $totalTravelFee,
            'total_platform_fees' => (float) $totalPlatformFees,
            'total_settled' => (float) $totalSettled,
            'total_outstanding' => (float) $totalOutstanding,
            'total_settlement_amount' => (float) $totalSettlementAmount,
            'orders_by_status' => $ordersByStatus,
        ];

        if ($includeOrders) {
            $report['orders'] = $this->ordersWithin($start, $end)->get();
        }

        return $report;
    }

    public function transactionOrders(
        ?string $startDate = null,
        ?string $endDate = null,
        int $page = 1,
    ): LengthAwarePaginator {
        [$start, $end] = $this->dateRange($startDate, $endDate);

        return $this->ordersWithin($start, $end)
            ->paginate(10, ['*'], 'orders_page', $page);
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function dateRange(?string $startDate, ?string $endDate): array
    {
        return [
            $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::now()->startOfMonth(),
            $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::now()->endOfDay(),
        ];
    }

    private function ordersWithin(Carbon $start, Carbon $end): Builder
    {
        return Order::whereBetween('created_at', [$start, $end])
            ->with([
                'customer:id,name',
                'barber:id,name',
                'items.service:id,name',
                'products.product:id,name',
            ])
            ->latest();
    }
}
