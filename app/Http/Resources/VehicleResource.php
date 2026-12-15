<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'ownerId' => (string) $this->owner_id,
            'owner_id' => $this->owner_id,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'color' => $this->color,
            'plateNumber' => $this->plate_number,
            'plate_number' => $this->plate_number,
            'maxSeats' => $this->max_seats,
            'maxPassengerSeats' => $this->max_seats,
            'max_seats' => $this->max_seats,
            'maxLuggageUnits' => $this->trunk_capacity_units,
            'trunkCapacityUnits' => $this->trunk_capacity_units,
            'trunk_capacity_units' => $this->trunk_capacity_units,
            'trunkDesc' => $this->trunk_description ?: 'Standard sedan trunk',
            'trunkDescription' => $this->trunk_description ?: 'Standard sedan trunk',
            'trunk_description' => $this->trunk_description,
        ];
    }
}
