<?php

namespace App\Services;

use App\Jobs\SendPushNotificationJob;
use App\Models\BarberProfile;
use App\Models\BarberReview;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ReviewService
{
    public function createReview(User $customer, Order $order, int $rating, ?string $comment = null): BarberReview
    {
        if ($order->customer_id !== $customer->id) {
            throw new RuntimeException('Order ini bukan milik Anda.', 403);
        }

        if ($order->status !== 'completed') {
            throw new RuntimeException('Hanya order yang sudah selesai yang dapat diulas.', 422);
        }

        if (! $order->barber_id) {
            throw new RuntimeException('Order ini tidak memiliki pegawai barber.', 422);
        }

        if (BarberReview::where('order_id', $order->id)->exists()) {
            throw new RuntimeException('Order ini sudah pernah diulas.', 422);
        }

        $review = DB::transaction(function () use ($customer, $order, $rating, $comment) {
            $review = BarberReview::create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'barber_id' => $order->barber_id,
                'rating' => $rating,
                'comment' => $comment,
            ]);

            $barberId = $order->barber_id;
            $avgRating = BarberReview::where('barber_id', $barberId)->avg('rating');
            $countRating = BarberReview::where('barber_id', $barberId)->count();

            $barberProfile = BarberProfile::where('user_id', $barberId)->first();
            if ($barberProfile) {
                $barberProfile->update([
                    'rating_avg' => round((float) $avgRating, 2),
                    'rating_count' => $countRating,
                ]);
            }

            return $review;
        });

        // Push notification & In-App notification to Barber
        try {
            $barber = User::find($order->barber_id);
            if ($barber) {
                $orderNum = '#' . str_pad($order->id, 7, '0', STR_PAD_LEFT);
                $custName = $customer->name ?? 'Pelanggan';
                $stars = str_repeat('⭐', max(1, min(5, $rating)));
                $title = "Penilaian Pelanggan Baru ({$stars} {$rating}.0)";

                if (!empty($comment)) {
                    $body = "{$custName} memberikan rating {$rating} bintang pada pesanan {$orderNum}: \"{$comment}\".";
                } else {
                    $body = "{$custName} memberikan rating {$rating} bintang pada pesanan {$orderNum}. Terus pertahankan pelayanan terbaik Anda!";
                }

                SendPushNotificationJob::dispatch(
                    $barber,
                    $title,
                    $body,
                    [
                        'order_id' => (string) $order->id,
                        'type' => 'order_review',
                        'category' => 'order',
                        'rating' => (string) $rating,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Push notification review to barber failed: ' . $e->getMessage());
        }

        return $review;
    }

    public function getBarberReviews(User $barber, int $perPage = 15): LengthAwarePaginator
    {
        return BarberReview::where('barber_id', $barber->id)
            ->with('customer:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
