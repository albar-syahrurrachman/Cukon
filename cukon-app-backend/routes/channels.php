<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('private-order.{orderId}', function (User $user, int $orderId) {
    $order = Order::find($orderId);

    return $order !== null && (
        $user->id === $order->customer_id ||
        $user->id === $order->barber_id
    );
});

Broadcast::channel('private-barber.{barberId}', function (User $user, int $barberId) {
    return $user->id === $barberId && $user->role === 'barber';
});

Broadcast::channel('private-admin.dashboard', function (User $user) {
    return $user->role === 'admin';
});
