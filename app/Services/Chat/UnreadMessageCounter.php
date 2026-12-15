<?php

namespace App\Services\Chat;

use App\Contracts\UnreadMessageCounterInterface;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnreadMessageCounter implements UnreadMessageCounterInterface
{
    public function countForUser(User $user): int
    {
        return ChatMessage::query()
            ->whereNull('read_at')
            ->where(function ($q) use ($user) {
                $q->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $user->id);
            })
            ->whereHas('room', function ($q) use ($user) {
                $q->where('driver_id', $user->id)
                    ->orWhere('passenger_id', $user->id);
            })
            ->count();
    }

    public function countPerRoom(User $user): array
    {
        return ChatMessage::query()
            ->select('room_id', DB::raw('COUNT(*) as aggregate'))
            ->whereNull('read_at')
            ->where(function ($q) use ($user) {
                $q->whereNull('sender_id')
                    ->orWhere('sender_id', '!=', $user->id);
            })
            ->whereHas('room', function ($q) use ($user) {
                $q->where('driver_id', $user->id)
                    ->orWhere('passenger_id', $user->id);
            })
            ->groupBy('room_id')
            ->pluck('aggregate', 'room_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }
}
