<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $map = [
            'vehicleId' => 'vehicle_id',
            'originName' => 'origin_name',
            'originLat' => 'origin_lat',
            'originLng' => 'origin_lng',
            'destName' => 'destination_name',
            'destinationName' => 'destination_name',
            'destLat' => 'destination_lat',
            'destinationLat' => 'destination_lat',
            'destLng' => 'destination_lng',
            'destinationLng' => 'destination_lng',
            'departureTime' => 'departure_time',
            'totalSeats' => 'total_seats',
            'price' => 'price_per_seat',
            'pricePerSeat' => 'price_per_seat',
            'instantBooking' => 'instant_booking',
            'liveLocationSharingEnabled' => 'live_location_sharing_enabled',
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
            'vehicle_id' => ['required', 'integer'],
            'origin_name' => ['required', 'string', 'max:200'],
            'origin_lat' => ['required', 'numeric', 'between:-90,90'],
            'origin_lng' => ['required', 'numeric', 'between:-180,180'],
            'destination_name' => ['required', 'string', 'max:200'],
            'destination_lat' => ['required', 'numeric', 'between:-90,90'],
            'destination_lng' => ['required', 'numeric', 'between:-180,180'],
            'departure_time' => ['required', 'date'],
            'total_seats' => ['required', 'integer', 'min:1', 'max:8'],
            'price_per_seat' => ['required', 'numeric', 'min:0'],
            'instant_booking' => ['required', 'boolean'],
            'amenities' => ['nullable', 'array'],
            'live_location_sharing_enabled' => ['nullable', 'boolean'],
        ];
    }
}
