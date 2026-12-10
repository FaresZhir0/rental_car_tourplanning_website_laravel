<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug',
    'make',
    'model',
    'year',
    'category',
    'seats',
    'transmission',
    'fuel_type',
    'price_per_day',
    'price_per_km_tnd',
    'image_url',
    'description',
    'is_active',
])]
class Car extends Model
{
    protected function casts(): array
    {
        return [
            'price_per_day' => 'decimal:2',
            'price_per_km_tnd' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }
}
