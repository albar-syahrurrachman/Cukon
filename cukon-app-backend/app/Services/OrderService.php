<?php

namespace App\Services;

use App\Models\CancellationDebt;
use App\Models\CustomerProfile;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderProduct;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly DispatchService $dispatchService,
        private readonly PricingService $pricingService,
        private readonly SettingsService $settingsService,
        private readonly WalletService $walletService,
    ) {}

    public function createOrder(array $data, User $customer): Order
    {
        $order = DB::transaction(function () use ($data, $customer) {
            $unsettledCount = CancellationDebt::where('customer_id', $customer->id)
                ->where('is_settled', false)
                ->count();

            if ($unsettledCount > 1) {
                throw new RuntimeException(
                    'Akun dibatasi: Anda memiliki denda pembatalan yang belum diselesaikan. Harap hubungi admin.',
                    409,
                );
            }

            $serviceIds = $data['service_ids'];
            $services = Service::whereIn('id', $serviceIds)
                ->where('is_active', true)
                ->get();

            if ($services->count() !== count($serviceIds)) {
                throw new RuntimeException('Satu atau lebih layanan tidak tersedia.', 422);
            }

            $serviceSubtotal = (float) $services->sum('price');

            $productSubtotal = 0;
            $productEntries = [];
            $productIds = $data['product_ids'] ?? [];
            $productQuantities = $data['product_quantities'] ?? [];

            if (! empty($productIds)) {
                $products = Product::whereIn('id', $productIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id');

                foreach ($productIds as $pid) {
                    $qty = $productQuantities[$pid] ?? 1;
                    $product = $products->get($pid);

                    if (! $product) {
                        throw new RuntimeException('Produk tidak tersedia.', 422);
                    }

                    $lineTotal = (float) $product->price * $qty;
                    $productSubtotal += $lineTotal;

                    $productEntries[] = [
                        'product_id' => $pid,
                        'qty' => $qty,
                        'price_at_order' => $product->price,
                    ];
                }
            }

            // === HITUNG TRAVEL FEE ===
            $customerLat = (float) $data['lat'];
            $customerLng = (float) $data['lng'];
            $travelFee = $this->pricingService->calculateTravelFee($customerLat, $customerLng);

            // === VIP MEMBERSHIP ===
            $activeMembership = $customer->activeMembership()->with('membership')->first();
            $serviceDiscount = 0;
            if ($activeMembership && $activeMembership->membership) {
                $plan = $activeMembership->membership;
                if ($plan->free_travel_fee) {
                    $travelFee = 0;
                }
                if ($plan->discount_percentage > 0) {
                    $serviceDiscount = round(($serviceSubtotal * $plan->discount_percentage) / 100);
                }
            }

            // === LOYALTY REDEEM ===
            $pointsRedeemed = (int) ($data['points_redeemed'] ?? 0);
            $discountFromPoints = 0;
            $redeemTransaction = null;

            if ($pointsRedeemed < 0) {
                throw new RuntimeException('Jumlah poin tidak valid.', 422);
            }

            if ($pointsRedeemed > 0) {
                $customerProfile = $customer->customerProfile;

                if (! $customerProfile) {
                    throw new RuntimeException('Profil customer tidak ditemukan.', 422);
                }

                $customerProfile = CustomerProfile::whereKey($customerProfile->id)->lockForUpdate()->first();

                if ($customerProfile->loyalty_points < $pointsRedeemed) {
                    throw new RuntimeException(
                        'Poin tidak cukup. Saldo Anda: '.$customerProfile->loyalty_points.' poin.',
                        422,
                    );
                }

                $pointValue = $this->settingsService->getLoyaltyPointValueIdr();
                $discountFromPoints = $pointsRedeemed * $pointValue;

                if ($discountFromPoints > $serviceSubtotal) {
                    $discountFromPoints = (int) $serviceSubtotal;
                    $pointsRedeemed = (int) floor($discountFromPoints / $pointValue);
                    $discountFromPoints = $pointsRedeemed * $pointValue;
                }

                $customerProfile->decrement('loyalty_points', $pointsRedeemed);

                $redeemTransaction = LoyaltyTransaction::create([
                    'customer_id' => $customer->id,
                    'order_id' => null,
                    'points' => -$pointsRedeemed,
                    'type' => 'redeem',
                    'description' => 'Tukar '.$pointsRedeemed.' poin',
                ]);
            }

            $effectiveServiceSubtotal = max(0, $serviceSubtotal - $discountFromPoints - $serviceDiscount);
            $totalPrice = $effectiveServiceSubtotal + $productSubtotal + $travelFee;

            $paymentMethod = $data['payment_method'] ?? 'wallet';

            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => 'created',
                'address_lat' => $customerLat,
                'address_lng' => $customerLng,
                'address_detail' => $data['address_detail'],
                'service_price_subtotal' => $serviceSubtotal,
                'travel_fee' => $travelFee,
                'total_price' => $totalPrice,
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
            ]);

            $order->setRelation('customer', $customer);

            if ($paymentMethod === 'wallet') {
                $this->walletService->holdForOrder($order);
            }

            foreach ($services as $service) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'price_at_order' => $service->price,
                ]);
            }

            foreach ($productEntries as $entry) {
                OrderProduct::create([
                    'order_id' => $order->id,
                    'product_id' => $entry['product_id'],
                    'qty' => $entry['qty'],
                    'price_at_order' => $entry['price_at_order'],
                ]);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'created',
                'changed_by' => $customer->id,
                'note' => null,
            ]);

            // Update loyalty transaction order_id (redeem)
            if ($redeemTransaction) {
                $redeemTransaction->update(['order_id' => $order->id]);
            }

            // Mark searching inside the transaction so the order is never orphaned as 'created'
            $this->dispatchService->markSearching($order);

            return $order;
        });

        // After transaction commits — broadcast the searching order
        $this->dispatchService->broadcastSearching($order);

        return $order->fresh(['items', 'products', 'statusLogs', 'customer', 'barber']);
    }
}
