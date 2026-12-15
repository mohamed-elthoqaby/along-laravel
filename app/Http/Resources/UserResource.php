<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalReviews = $this->reviewsReceived()->count();
        $completedRides = $this->drivenRides()->where('status', 'COMPLETED')->count()
            + $this->bookings()->where('status', 'CONFIRMED')->where('pickup_stage', 'COMPLETED')->count();

        return [
            'id' => (string) $this->id,
            'fullName' => $this->full_name,
            'full_name' => $this->full_name,
            'name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'kycStatus' => $this->kyc_status,
            'kyc_status' => $this->kyc_status,
            'kycDocumentId' => $this->kyc_document_id,
            'kycNote' => $this->kyc_note,
            'isBanned' => (bool) $this->is_banned,
            'is_banned' => (bool) $this->is_banned,
            'averageRating' => $this->average_rating !== null ? (float) $this->average_rating : null,
            'average_rating' => $this->average_rating !== null ? (float) $this->average_rating : null,
            'hasVehicle' => $this->vehicles()->exists(),
            'bio' => $this->bio,
            'aiOverview' => $this->bio ?: "{$this->full_name} is a member of the Along community.",
            'stats' => [
                'averageRating' => $this->average_rating !== null ? (float) $this->average_rating : null,
                'totalReviews' => $totalReviews,
                'completedRides' => $completedRides,
                'reliabilityPct' => 98,
                'topTags' => ['Punctual', 'Clean Car', 'Friendly'],
            ],
            'vehicles' => $this->whenLoaded('vehicles', fn () => VehicleResource::collection($this->vehicles)->resolve()),
            'reviewsReceived' => $this->whenLoaded('reviewsReceived'),
        ];
    }
}
