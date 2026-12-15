<?php

namespace App\Contracts;

use App\Models\User;

interface UnreadMessageCounterInterface
{
    public function countForUser(User $user): int;

    /**
     * @return array<int, int> Map of room_id => unread_count
     */
    public function countPerRoom(User $user): array;
}
