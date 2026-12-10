<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'car_id',
    'user_id',
    'customer_name',
    'customer_email',
    'tour_date',
    'pickup_address',
    'destination_address',
    'route_points',
    'route_distance_km',
    'estimated_duration_minutes',
    'base_fee_tnd',
    'price_per_km_tnd',
    'total_price_tnd',
    'status',
])]
class Tour extends Model
{
    protected function casts(): array
    {
        return [
            'tour_date' => 'date',
            'route_points' => 'array',
            'route_distance_km' => 'decimal:2',
            'base_fee_tnd' => 'decimal:2',
            'price_per_km_tnd' => 'decimal:3',
            'total_price_tnd' => 'decimal:2',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
