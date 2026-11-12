<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'category',
        'name',
        'price',
        'estimated_duration_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        $cat = strtolower($this->category ?? '');
        if (str_contains($cat, 'haircut') || str_contains($cat, 'potong')) {
            return 'Potong Rambut';
        }
        if (str_contains($cat, 'shav') || str_contains($cat, 'jenggot') || str_contains($cat, 'kumis')) {
            return 'Cukur Kumis & Jenggot';
        }
        if (str_contains($cat, 'styl') || str_contains($cat, 'penataan') || str_contains($cat, 'pomade')) {
            return 'Penataan Rambut';
        }
        return $this->category ?? 'Lainnya';
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
