<?php

namespace App\Policies;

use App\Models\ChatRoom;
use App\Models\User;

class ChatRoomPolicy
{
    public function participate(User $user, ChatRoom $room): bool
    {
        return $room->driver_id === $user->id || $room->passenger_id === $user->id;
    }
}
