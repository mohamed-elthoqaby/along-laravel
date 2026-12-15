<?php

namespace App\Services\Chat;

use App\Contracts\SystemMessageWriterInterface;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\Ride;
use App\Models\User;

class SystemMessageWriter implements SystemMessageWriterInterface
{
    public function postBookingEvent(Ride $ride, User $passenger, string $message): void
    {
        $room = ChatRoom::firstOrCreate([
            'ride_id' => $ride->id,
            'driver_id' => $ride->driver_id,
            'passenger_id' => $passenger->id,
        ]);

        ChatMessage::create([
            'room_id' => $room->id,
            'sender_id' => null,
            'content' => $message,
        ]);

        $room->touch();
    }
}
