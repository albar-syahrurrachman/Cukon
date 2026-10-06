<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'customer' && $order->customer_id === $user->id) {
            return true;
        }

        if ($user->role === 'barber' && $order->barber_id === $user->id) {
            return true;
        }

        return false;
    }

    public function update(User $user, Order $order): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'barber' && $order->barber_id === $user->id) {
            return true;
        }

        return false;
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'customer' && $order->customer_id === $user->id) {
            return true;
        }

        if ($user->role === 'barber' && $order->barber_id === $user->id) {
            return true;
        }

        return false;
    }
}
