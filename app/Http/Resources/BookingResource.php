<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $unitPrice = (float) ($this->agreed_price ?? $this->offered_price ?? $this->ride?->price_per_seat ?? 0);
        $seats = (int) $this->seats_booked;

        return [
            'id' => (string) $this->id,
            'rideId' => (string) $this->ride_id,
            'ride_id' => $this->ride_id,
            'passengerId' => (string) $this->passenger_id,
            'passenger_id' => $this->passenger_id,
            'seatsBooked' => $seats,
            'seatsRequested' => $seats,
            'seats_booked' => $seats,
            'totalFare' => round($unitPrice * $seats, 2),
            'luggageSize' => $this->luggage_size,
            'luggage_size' => $this->luggage_size,
            'status' => $this->status,
            'paymentStatus' => $this->status === 'CONFIRMED' ? 'SIMULATED_PAID' : 'NONE',
            'offeredPrice' => $this->offered_price !== null ? (float) $this->offered_price : null,
            'offered_price' => $this->offered_price !== null ? (float) $this->offered_price : null,
            'counterOfferPrice' => $this->counter_offer_price !== null ? (float) $this->counter_offer_price : null,
            'counter_offer_price' => $this->counter_offer_price !== null ? (float) $this->counter_offer_price : null,
            'agreedPrice' => $this->agreed_price !== null ? (float) $this->agreed_price : null,
            'agreed_price' => $this->agreed_price !== null ? (float) $this->agreed_price : null,
            'pickupName' => $this->pickup_name,
            'pickupNote' => $this->pickup_name,
            'pickup_name' => $this->pickup_name,
            'pickupLat' => $this->pickup_lat !== null ? (float) $this->pickup_lat : null,
            'pickup_lat' => $this->pickup_lat !== null ? (float) $this->pickup_lat : null,
            'pickupLng' => $this->pickup_lng !== null ? (float) $this->pickup_lng : null,
            'pickup_lng' => $this->pickup_lng !== null ? (float) $this->pickup_lng : null,
            'pickupStage' => $this->pickup_stage,
            'pickup_stage' => $this->pickup_stage,
            'arrivedAt' => $this->arrived_at?->toIso8601String(),
            'passengerComingAt' => $this->passenger_coming_at?->toIso8601String(),
            'cancelledAt' => $this->cancelled_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
            'ride' => $this->whenLoaded('ride', fn () => (new RideResource($this->ride))->resolve()),
            'passenger' => $this->whenLoaded('passenger', fn () => [
                'id' => (string) $this->passenger->id,
                'name' => $this->passenger->full_name,
                'fullName' => $this->passenger->full_name,
                'full_name' => $this->passenger->full_name,
                'phone' => $this->passenger->phone ?? '',
                'averageRating' => $this->passenger->average_rating !== null ? (float) $this->passenger->average_rating : null,
                'reviewCount' => (int) $this->passenger->reviewsReceived()->count(),
                'kycStatus' => $this->passenger->kyc_status,
            ]),
        ];
    }
}
