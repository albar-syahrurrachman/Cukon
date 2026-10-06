<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'barber_id', 'status',
        'address_lat', 'address_lng', 'address_detail',
        'service_price_subtotal', 'travel_fee', 'total_price',
        'payment_method', 'payment_status',
        'accepted_at', 'started_at', 'completed_at', 'canceled_at',
        'canceled_by', 'cancel_reason', 'cancellation_reason',
        'cancellation_fee', 'cancellation_fee_owed', 'cancellation_fee_paid_at',
        'added_cancellation_fee',
    ];

    protected function casts(): array
    {
        return [
            'address_lat' => 'decimal:7',
            'address_lng' => 'decimal:7',
            'service_price_subtotal' => 'decimal:2',
            'travel_fee' => 'decimal:2',
            'total_price' => 'decimal:2',
            'cancellation_fee' => 'decimal:2',
            'cancellation_fee_owed' => 'decimal:2',
            'added_cancellation_fee' => 'decimal:2',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'canceled_at' => 'datetime',
            'cancellation_fee_paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(OrderProduct::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(BarberReview::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
