<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarberProfile extends Model
{
    protected $fillable = [
        'user_id',
        'availability_status',
        'last_lat',
        'last_lng',
        'platform_fee_rate',
        'outstanding_balance',
        'rating_avg',
        'rating_count',
    ];

    protected function casts(): array
    {
        return [
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'platform_fee_rate' => 'decimal:4',
            'outstanding_balance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
