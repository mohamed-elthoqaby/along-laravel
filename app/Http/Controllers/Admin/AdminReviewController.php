<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteReviewAndRecalculateRatingAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminFilterRequest;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatRoom;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminReviewController extends Controller
{
    public function index(AdminFilterRequest $request): Response
    {
        $lowOnly = $request->boolean('lowOnly');

        $query = Review::query()
            ->with([
                'reviewer:id,full_name,email',
                'reviewee:id,full_name,email,average_rating',
                'ride:id,origin_name,destination_name',
            ])
            ->latest();

        if ($lowOnly) {
            $query->where('rating', '<=', 2);
        }

        $reviews = $query->get()->map(fn ($r) => [
            'id' => (string) $r->id,
            'rating' => (int) $r->rating,
            'comment' => $r->comment,
            'createdAt' => $r->created_at?->toIso8601String(),
            'reviewer' => $r->reviewer ? [
                'id' => (string) $r->reviewer->id,
                'name' => $r->reviewer->full_name,
                'email' => $r->reviewer->email,
            ] : null,
            'reviewee' => $r->reviewee ? [
                'id' => (string) $r->reviewee->id,
                'name' => $r->reviewee->full_name,
                'averageRating' => $r->reviewee->average_rating !== null ? (float) $r->reviewee->average_rating : null,
            ] : null,
            'ride' => $r->ride ? [
                'id' => (string) $r->ride->id,
                'originName' => $r->ride->origin_name,
                'destName' => $r->ride->destination_name,
            ] : null,
        ])->values()->all();

        $chatRooms = ChatRoom::with([
            'ride:id,origin_name,destination_name',
            'driver:id,full_name',
            'passenger:id,full_name',
        ])->withCount('messages')->latest('updated_at')->limit(20)->get()->map(fn ($room) => [
            'id' => (string) $room->id,
            'messagesCount' => (int) $room->messages_count,
            'driverName' => $room->driver?->full_name,
            'passengerName' => $room->passenger?->full_name,
            'route' => $room->ride ? "{$room->ride->origin_name} → {$room->ride->destination_name}" : "Ride #{$room->ride_id}",
        ])->values()->all();

        return Inertia::render('Admin/Reviews', [
            'reviews' => $reviews,
            'chatRooms' => $chatRooms,
            'filters' => ['lowOnly' => $lowOnly],
            'adminBadges' => [
                'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
            ],
        ]);
    }

    public function destroy(
        Review $review,
        DeleteReviewAndRecalculateRatingAction $deleteReview
    ): JsonResponse {
        $newAverage = $deleteReview($review);

        return response()->json([
            'deleted' => true,
            'newAverageRating' => $newAverage,
        ]);
    }

    public function chatTranscript(ChatRoom $room): JsonResponse
    {
        $room->load(['ride:id,origin_name,destination_name', 'driver:id,full_name', 'passenger:id,full_name']);
        $messages = $room->messages()->with('sender:id,full_name')->orderBy('created_at')->get();

        return response()->json([
            'room' => [
                'id' => (string) $room->id,
                'driverName' => $room->driver?->full_name,
                'passengerName' => $room->passenger?->full_name,
                'route' => $room->ride ? "{$room->ride->origin_name} → {$room->ride->destination_name}" : "Ride #{$room->ride_id}",
            ],
            'messages' => ChatMessageResource::collection($messages)->resolve(),
        ]);
    }
}
