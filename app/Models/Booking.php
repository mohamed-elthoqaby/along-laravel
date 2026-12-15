<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'ride_id',
        'passenger_id',
        'seats_booked',
        'luggage_size',
        'status',
        'offered_price',
        'counter_offer_price',
        'agreed_price',
        'pickup_name',
        'pickup_lat',
        'pickup_lng',
        'pickup_stage',
        'arrived_at',
        'passenger_coming_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'seats_booked' => 'integer',
            'offered_price' => 'float',
            'counter_offer_price' => 'float',
            'agreed_price' => 'float',
            'pickup_lat' => 'float',
            'pickup_lng' => 'float',
            'arrived_at' => 'datetime',
            'passenger_coming_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }
}
