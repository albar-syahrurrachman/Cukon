<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformFee extends Model
{
    protected $fillable = [
        'order_id',
        'barber_id',
        'service_price_base',
        'fee_rate',
        'fee_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'service_price_base' => 'decimal:2',
            'fee_rate' => 'decimal:4',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_id');
    }
}
