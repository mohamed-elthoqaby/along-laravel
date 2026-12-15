<?php

namespace App\Http\Resources;

use App\Services\Luggage\StandardTrunkLuggageEvaluator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $maxLuggage = (int) ($this->vehicle?->trunk_capacity_units ?? 6);
        $usedLuggage = app(StandardTrunkLuggageEvaluator::class)->usedUnitsForRide($this->resource);
        $standbyCount = (int) ($this->standby_count ?? 0);
        $driverAvg = $this->relationLoaded('driver') && $this->driver && $this->driver->average_rating !== null
            ? (float) $this->driver->average_rating
            : null;
        $driverReviewCount = $this->relationLoaded('driver') && $this->driver
            ? (int) $this->driver->reviewsReceived()->count()
            : 0;
        $amenities = is_array($this->amenities) ? array_values($this->amenities) : [];

        return [
            'id' => (string) $this->id,
            'driverId' => (string) $this->driver_id,
            'driver_id' => $this->driver_id,
            'vehicleId' => (string) $this->vehicle_id,
            'vehicle_id' => $this->vehicle_id,
            'originName' => $this->origin_name,
            'origin_name' => $this->origin_name,
            'originLat' => (float) $this->origin_lat,
            'origin_lat' => (float) $this->origin_lat,
            'originLng' => (float) $this->origin_lng,
            'origin_lng' => (float) $this->origin_lng,
            'destName' => $this->destination_name,
            'destinationName' => $this->destination_name,
            'destination_name' => $this->destination_name,
            'destLat' => (float) $this->destination_lat,
            'destinationLat' => (float) $this->destination_lat,
            'destination_lat' => (float) $this->destination_lat,
            'destLng' => (float) $this->destination_lng,
            'destinationLng' => (float) $this->destination_lng,
            'destination_lng' => (float) $this->destination_lng,
            'departureTime' => $this->departure_time?->toIso8601String(),
            'departure_time' => $this->departure_time?->toIso8601String(),
            'estimatedArrivalTime' => $this->departure_time?->copy()->addMinutes(95)->toIso8601String(),
            'totalSeats' => (int) $this->total_seats,
            'total_seats' => (int) $this->total_seats,
            'availableSeats' => (int) $this->available_seats,
            'available_seats' => (int) $this->available_seats,
            'price' => (float) $this->price_per_seat,
            'pricePerSeat' => (float) $this->price_per_seat,
            'price_per_seat' => (float) $this->price_per_seat,
            'instantBooking' => (bool) $this->instant_booking,
            'instant_booking' => (bool) $this->instant_booking,
            'amenities' => $amenities,
            'status' => $this->status,
            'driverAverageRating' => $driverAvg,
            'driverReviewCount' => $driverReviewCount,
            'maxLuggageUnits' => $maxLuggage,
            'usedLuggageUnits' => $usedLuggage,
            'driverLat' => $this->driver_lat !== null ? (float) $this->driver_lat : null,
            'driver_lat' => $this->driver_lat !== null ? (float) $this->driver_lat : null,
            'driverLng' => $this->driver_lng !== null ? (float) $this->driver_lng : null,
            'driver_lng' => $this->driver_lng !== null ? (float) $this->driver_lng : null,
            'driverHeading' => $this->driver_heading !== null ? (float) $this->driver_heading : null,
            'driver_heading' => $this->driver_heading !== null ? (float) $this->driver_heading : null,
            'liveLocationSharingEnabled' => (bool) $this->live_location_sharing_enabled,
            'live_location_sharing_enabled' => (bool) $this->live_location_sharing_enabled,
            'driverLocationUpdatedAt' => $this->driver_location_updated_at?->toIso8601String(),
            'driver_location_updated_at' => $this->driver_location_updated_at?->toIso8601String(),
            'distanceKm' => $this->distance_km ?? null,
            'distance_km' => $this->distance_km ?? null,
            'standbyCount' => $standbyCount,
            'standby_count' => $standbyCount,
            '_count' => [
                'standbyRequests' => $standbyCount,
                'bookings' => $this->bookings_count ?? 0,
            ],
            'driver' => $this->whenLoaded('driver', fn () => [
                'id' => (string) $this->driver->id,
                'name' => $this->driver->full_name,
                'fullName' => $this->driver->full_name,
                'full_name' => $this->driver->full_name,
                'email' => $this->driver->email,
                'phone' => $this->driver->phone,
                'bio' => $this->driver->bio ?? '',
                'kycStatus' => $this->driver->kyc_status,
                'kyc_status' => $this->driver->kyc_status,
                'averageRating' => $driverAvg,
                'average_rating' => $driverAvg,
                'stats' => [
                    'averageRating' => $driverAvg,
                    'totalReviews' => $driverReviewCount,
                ],
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => (new VehicleResource($this->vehicle))->resolve()),
            'bookings' => $this->whenLoaded('bookings', fn () => BookingResource::collection($this->bookings)->resolve()),
            'standbyRequests' => $this->whenLoaded('standbyRequests', fn () => $this->standbyRequests->map(fn ($s) => [
                'id' => (string) $s->id,
                'rideId' => (string) $s->ride_id,
                'passengerId' => (string) $s->passenger_id,
                'seatsRequested' => (int) $s->seats_requested,
                'status' => $s->status,
                'passenger' => $s->relationLoaded('passenger') && $s->passenger ? [
                    'id' => (string) $s->passenger->id,
                    'name' => $s->passenger->full_name,
                ] : null,
            ])->values()->all()),
            'reviews' => $this->whenLoaded('reviews', fn () => $this->reviews->map(fn ($rev) => [
                'id' => (string) $rev->id,
                'rating' => (int) $rev->rating,
                'comment' => $rev->comment,
                'createdAt' => $rev->created_at?->toIso8601String(),
                'reviewer' => $rev->relationLoaded('reviewer') && $rev->reviewer ? [
                    'id' => (string) $rev->reviewer->id,
                    'name' => $rev->reviewer->full_name,
                ] : null,
            ])->values()->all()),
        ];
    }
}
