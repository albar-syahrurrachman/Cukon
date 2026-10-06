<?php

namespace App\Services;

use App\Models\BarberProfile;
use App\Models\BarberReview;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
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

        return DB::transaction(function () use ($customer, $order, $rating, $comment) {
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
    }

    public function getBarberReviews(User $barber, int $perPage = 15): LengthAwarePaginator
    {
        return BarberReview::where('barber_id', $barber->id)
            ->with('customer:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
