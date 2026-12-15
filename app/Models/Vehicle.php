<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'make',
        'model',
        'year',
        'color',
        'plate_number',
        'max_seats',
        'trunk_capacity_units',
        'trunk_description',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'max_seats' => 'integer',
            'trunk_capacity_units' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rides(): HasMany
    {
        return $this->hasMany(Ride::class);
    }
}
