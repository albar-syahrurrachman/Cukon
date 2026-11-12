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

    public function getNameAttribute($value): string
    {
        $name = (string) $value;
        $name = str_ireplace('Hair Styling + Pomade', 'Penataan Rambut + Pomade', $name);
        $name = str_ireplace('Hair Styling', 'Penataan Rambut', $name);
        $name = str_ireplace('(Hair Wash)', '', $name);
        $name = str_ireplace('+ Cuci', '+ Cuci Rambut', $name);
        $name = str_ireplace('+ Cuci Rambut Rambut', '+ Cuci Rambut', $name);
        return trim($name);
    }

    public function getCategoryAttribute($value): string
    {
        $cat = strtolower((string) $value);
        if (str_contains($cat, 'haircut') || str_contains($cat, 'potong')) {
            return 'Potong Rambut';
        }
        if (str_contains($cat, 'shav') || str_contains($cat, 'jenggot') || str_contains($cat, 'kumis')) {
            return 'Cukur Kumis & Jenggot';
        }
        if (str_contains($cat, 'styl') || str_contains($cat, 'penataan') || str_contains($cat, 'pomade')) {
            return 'Penataan Rambut';
        }
        return $value ?: 'Lainnya';
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category;
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
