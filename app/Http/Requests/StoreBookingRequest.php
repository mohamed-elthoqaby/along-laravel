<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $map = [
            'rideId' => 'ride_id',
            'seatsBooked' => 'seats_booked',
            'seatsRequested' => 'seats_booked',
            'luggageSize' => 'luggage_size',
            'offeredPrice' => 'offered_price',
            'pickupName' => 'pickup_name',
            'pickupNote' => 'pickup_name',
            'pickupLat' => 'pickup_lat',
            'pickupLng' => 'pickup_lng',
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
            'ride_id' => ['required', 'integer', 'exists:rides,id'],
            'seats_booked' => ['nullable', 'integer', 'min:1', 'max:6'],
            'luggage_size' => ['nullable', 'string', 'in:NONE,SMALL,MEDIUM,LARGE'],
            'offered_price' => ['nullable', 'numeric', 'min:1'],
            'pickup_name' => ['nullable', 'string', 'max:200'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
