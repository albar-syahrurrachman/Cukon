<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'duration_days',
        'free_travel_fee',
        'discount_percentage',
        'badge_icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_days' => 'integer',
            'free_travel_fee' => 'boolean',
            'discount_percentage' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function userMemberships(): HasMany
    {
        return $this->hasMany(UserMembership::class);
    }
}
