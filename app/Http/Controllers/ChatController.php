<?php

namespace App\Http\Controllers;

use App\Actions\Chat\MarkRoomAsReadAction;
use App\Actions\Chat\SendChatMessageAction;
use App\Contracts\UnreadMessageCounterInterface;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\ChatMessageResource;
use App\Http\Resources\ChatRoomResource;
use App\Models\ChatRoom;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function __construct(
        private readonly UnreadMessageCounterInterface $unreadCounter,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Chat', [
            'initialRooms' => ChatRoomResource::collection(
                $this->getRoomsForUser($request->user())
            )->resolve(),
        ]);
    }

    public function rooms(Request $request): JsonResponse
    {
        return response()->json([
            'rooms' => ChatRoomResource::collection(
                $this->getRoomsForUser($request->user())
            )->resolve(),
        ]);
    }

    public function openOrCreate(Request $request): JsonResponse
    {
        if (! $request->has('ride_id') && $request->has('rideId')) {
            $request->merge(['ride_id' => $request->input('rideId')]);
        }
        if (! $request->has('passenger_id') && $request->has('passengerId')) {
            $request->merge(['passenger_id' => $request->input('passengerId')]);
        }

        $validated = $request->validate([
            'ride_id' => ['required', 'integer', 'exists:rides,id'],
            'passenger_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $user = $request->user();
        $ride = Ride::findOrFail($validated['ride_id']);

        if ($ride->driver_id === $user->id) {
            $passengerId = (int) ($validated['passenger_id'] ?? 0);
            if (! $passengerId || $passengerId === $user->id) {
                return response()->json(['error' => 'Cannot open a chat room with yourself'], 422);
            }
            $driverId = $user->id;
        } else {
            $driverId = $ride->driver_id;
            $passengerId = $user->id;
        }

        $room = ChatRoom::firstOrCreate([
            'ride_id' => $ride->id,
            'driver_id' => $driverId,
            'passenger_id' => $passengerId,
        ]);

        return response()->json([
            'room' => (new ChatRoomResource($room->load(['ride', 'driver:id,full_name', 'passenger:id,full_name'])))->resolve(),
        ], 201);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unreadCount' => $this->unreadCounter->countForUser($request->user()),
        ]);
    }

    public function messages(Request $request, ChatRoom $room, MarkRoomAsReadAction $markRead): JsonResponse
    {
        Gate::authorize('participate', $room);

        if ($request->boolean('markRead')) {
            $markRead($room, $request->user());
        }

        $messages = $room->messages()
            ->with('sender:id,full_name')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'messages' => ChatMessageResource::collection($messages)->resolve(),
        ]);
    }

    public function sendMessage(
        StoreMessageRequest $request,
        ChatRoom $room,
        SendChatMessageAction $sendMessage
    ): JsonResponse {
        Gate::authorize('participate', $room);

        $message = $sendMessage($room, $request->user(), $request->validated()['content']);

        return response()->json([
            'message' => (new ChatMessageResource($message))->resolve(),
        ], 201);
    }

    public function markRead(
        Request $request,
        ChatRoom $room,
        MarkRoomAsReadAction $markRead
    ): JsonResponse {
        Gate::authorize('participate', $room);

        return response()->json([
            'markedRead' => $markRead($room, $request->user()),
        ]);
    }

    private function getRoomsForUser(User $user)
    {
        $perRoom = $this->unreadCounter->countPerRoom($user);

        return ChatRoom::query()
            ->where(function ($q) use ($user) {
                $q->where('driver_id', $user->id)
                    ->orWhere('passenger_id', $user->id);
            })
            ->with([
                'ride:id,origin_name,destination_name,departure_time,status',
                'driver:id,full_name,kyc_status',
                'passenger:id,full_name,kyc_status',
                'messages' => fn ($q) => $q->latest()->limit(1),
            ])
            ->latest('updated_at')
            ->get()
            ->each(function (ChatRoom $room) use ($perRoom) {
                $room->setAttribute('unread_count', $perRoom[$room->id] ?? 0);
            });
    }
}
