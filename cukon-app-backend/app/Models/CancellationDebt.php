<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationDebt extends Model
{
    protected $fillable = [
        'customer_id',
        'original_order_id',
        'aggrieved_barber_id',
        'amount',
        'is_settled',
        'settled_by_order_id',
        'settled_by_admin_id',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_settled' => 'boolean',
            'settled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'original_order_id');
    }

    public function aggrievedBarber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aggrieved_barber_id');
    }
}
