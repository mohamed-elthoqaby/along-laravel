<?php

namespace App\Actions\Admin;

use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteReviewAndRecalculateRatingAction
{
    public function __invoke(Review $review): ?float
    {
        return DB::transaction(function () use ($review) {
            $revieweeId = $review->reviewee_id;
            $review->delete();

            $avg = Review::where('reviewee_id', $revieweeId)->avg('rating');
            $rounded = $avg !== null ? round((float) $avg, 2) : null;

            User::where('id', $revieweeId)->update([
                'average_rating' => $rounded,
            ]);

            return $rounded;
        });
    }
}
