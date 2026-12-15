<?php

namespace App\Actions\Chat;

use App\Models\ChatRoom;
use App\Models\User;

class MarkRoomAsReadAction
{
    public function __invoke(ChatRoom $room, User $reader): int
    {
        return $room->messages()
            ->whereNull('read_at')
            ->where(function ($q) use ($reader) {
                $q->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $reader->id);
            })
            ->update(['read_at' => now()]);
    }
}
