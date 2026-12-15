<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $map = [
            'plateNumber' => 'plate_number',
            'maxSeats' => 'max_seats',
            'maxPassengerSeats' => 'max_seats',
            'maxLuggageUnits' => 'trunk_capacity_units',
            'trunkCapacityUnits' => 'trunk_capacity_units',
            'trunkDesc' => 'trunk_description',
            'trunkDescription' => 'trunk_description',
        ];

        $merge = [];
        foreach ($map as $camel => $snake) {
            if (! $this->has($snake) && $this->has($camel)) {
                $merge[$snake] = $this->input($camel);
            }
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:2030'],
            'color' => ['required', 'string', 'max:40'],
            'plate_number' => ['required', 'string', 'max:40'],
            'max_seats' => ['nullable', 'integer', 'min:1', 'max:8'],
            'trunk_capacity_units' => ['nullable', 'integer', 'min:0', 'max:12'],
            'trunk_description' => ['nullable', 'string', 'max:200'],
        ];
    }
}
