<?php

namespace App\Http\Controllers;

use App\Actions\Reviews\SubmitReviewAction;
use App\Http\Requests\StoreReviewRequest;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, SubmitReviewAction $submitReview): JsonResponse
    {
        $review = $submitReview($request->user(), $request->validated());

        return response()->json(['review' => $review], 201);
    }
}
