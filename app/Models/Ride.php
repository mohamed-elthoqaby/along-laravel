<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ride extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'vehicle_id',
        'origin_name',
        'origin_lat',
        'origin_lng',
        'destination_name',
        'destination_lat',
        'destination_lng',
        'departure_time',
        'total_seats',
        'available_seats',
        'price_per_seat',
        'instant_booking',
        'amenities',
        'status',
        'driver_lat',
        'driver_lng',
        'driver_heading',
        'live_location_sharing_enabled',
        'driver_location_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'origin_lat' => 'float',
            'origin_lng' => 'float',
            'destination_lat' => 'float',
            'destination_lng' => 'float',
            'departure_time' => 'datetime',
            'total_seats' => 'integer',
            'available_seats' => 'integer',
            'price_per_seat' => 'float',
            'instant_booking' => 'boolean',
            'amenities' => 'array',
            'driver_lat' => 'float',
            'driver_lng' => 'float',
            'driver_heading' => 'float',
            'live_location_sharing_enabled' => 'boolean',
            'driver_location_updated_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function standbyRequests(): HasMany
    {
        return $this->hasMany(StandbyRequest::class);
    }

    public function chatRooms(): HasMany
    {
        return $this->hasMany(ChatRoom::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
