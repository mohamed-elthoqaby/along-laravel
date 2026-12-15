<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'roomId' => (string) $this->room_id,
            'room_id' => $this->room_id,
            'senderId' => $this->sender_id !== null ? (string) $this->sender_id : null,
            'sender_id' => $this->sender_id,
            'content' => $this->content,
            'readAt' => $this->read_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
            'createdAt' => $this->created_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'sender' => $this->whenLoaded('sender', fn () => $this->sender ? [
                'id' => (string) $this->sender->id,
                'name' => $this->sender->full_name,
                'fullName' => $this->sender->full_name,
            ] : null),
        ];
    }
}
