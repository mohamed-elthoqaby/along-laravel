<?php

namespace App\Actions\Reviews;

use App\Exceptions\InvalidStateTransitionException;
use App\Models\Review;
use App\Models\Ride;
use App\Models\User;

class SubmitReviewAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(User $reviewer, array $data): Review
    {
        $ride = Ride::findOrFail($data['ride_id']);
        $revieweeId = (int) $data['reviewee_id'];

        if ($reviewer->id === $revieweeId) {
            throw new InvalidStateTransitionException('Cannot review yourself');
        }

        $exists = Review::where('ride_id', $ride->id)
            ->where('reviewer_id', $reviewer->id)
            ->where('reviewee_id', $revieweeId)
            ->exists();

        if ($exists) {
            throw new InvalidStateTransitionException('You have already reviewed this trip');
        }

        $review = Review::create([
            'ride_id' => $ride->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $revieweeId,
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        $avg = Review::where('reviewee_id', $revieweeId)->avg('rating');
        User::where('id', $revieweeId)->update([
            'average_rating' => $avg !== null ? round((float) $avg, 2) : null,
        ]);

        return $review->load('reviewer:id,full_name');
    }
}
