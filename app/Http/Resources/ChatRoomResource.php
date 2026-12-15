<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatRoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lastMessage = $this->relationLoaded('messages') ? $this->messages->first() : null;

        return [
            'id' => (string) $this->id,
            'rideId' => (string) $this->ride_id,
            'ride_id' => $this->ride_id,
            'driverId' => (string) $this->driver_id,
            'driver_id' => $this->driver_id,
            'passengerId' => (string) $this->passenger_id,
            'passenger_id' => $this->passenger_id,
            'unreadCount' => (int) ($this->unread_count ?? 0),
            'unread_count' => (int) ($this->unread_count ?? 0),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'ride' => $this->whenLoaded('ride', fn () => [
                'id' => (string) $this->ride->id,
                'originName' => $this->ride->origin_name,
                'destName' => $this->ride->destination_name,
                'departureTime' => $this->ride->departure_time?->toIso8601String(),
                'status' => $this->ride->status,
            ]),
            'driver' => $this->whenLoaded('driver', fn () => [
                'id' => (string) $this->driver->id,
                'name' => $this->driver->full_name,
                'kycStatus' => $this->driver->kyc_status,
            ]),
            'passenger' => $this->whenLoaded('passenger', fn () => [
                'id' => (string) $this->passenger->id,
                'name' => $this->passenger->full_name,
                'kycStatus' => $this->passenger->kyc_status,
            ]),
            'lastMessage' => $lastMessage ? [
                'id' => (string) $lastMessage->id,
                'content' => $lastMessage->content,
                'createdAt' => $lastMessage->created_at?->toIso8601String(),
                'senderId' => $lastMessage->sender_id ? (string) $lastMessage->sender_id : null,
            ] : null,
            'messages' => $this->whenLoaded('messages', fn () => ChatMessageResource::collection($this->messages)->resolve()),
        ];
    }
}
