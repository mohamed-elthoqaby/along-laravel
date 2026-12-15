<?php

namespace App\Actions\Chat;

use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\User;

class SendChatMessageAction
{
    public function __invoke(ChatRoom $room, User $sender, string $content): ChatMessage
    {
        $message = ChatMessage::create([
            'room_id' => $room->id,
            'sender_id' => $sender->id,
            'content' => trim($content),
            'read_at' => null,
        ]);

        $room->touch();

        return $message->load('sender:id,full_name');
    }
}
