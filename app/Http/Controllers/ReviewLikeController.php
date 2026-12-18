<?php

// responsible for handling likes and dislikes on reviews.
// supports toggling (clicking the same button removes the reaction) and switching
// (clicking the opposite button updates it). returns updated counts as JSON.
// also provides the reactions modal data showing which users reacted.

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ReviewLike;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;

class ReviewLikeController extends Controller
{
    public function react(Request $request, $reviewId)
    {
        $user = Auth::user();
        $type = $request->type; // 'like' or 'dislike'

        // check if this user has already reacted to this review
        $existing = ReviewLike::where('user_id', $user->user_id)
            ->where('review_id', $reviewId)
            ->first();

        if ($existing) {
            if ($existing->type === $type) {
                // clicking the same button again removes the reaction (toggle off)
                $existing->delete();
                $userReaction = null;
            } else {
                // clicking the opposite button switches the reaction
                $existing->type = $type;
                $existing->save();
                $userReaction = $type;
            }
        } else {
            // no existing reaction - create a new one
            ReviewLike::create([
                'user_id'   => $user->user_id,
                'review_id' => $reviewId,
                'type'      => $type,
            ]);
            $userReaction = $type;
        }

        // return updated counts so the UI can update without a page reload
        $review = Review::with('likes', 'dislikes')->find($reviewId);

        return response()->json([
            'likes'        => $review->likes->count(),
            'dislikes'     => $review->dislikes->count(),
            'userReaction' => $userReaction,
        ]);
    }

    // returns the list of usernames who liked/disliked a review,
    // used by the reactions modal to show who reacted
    public function reactions($reviewId)
    {
        $review = Review::findOrFail($reviewId);

        $likes = ReviewLike::where('review_id', $reviewId)
            ->where('type', 'like')
            ->with('user')
            ->get()
            ->map(fn($r) => $r->user->username);

        $dislikes = ReviewLike::where('review_id', $reviewId)
            ->where('type', 'dislike')
            ->with('user')
            ->get()
            ->map(fn($r) => $r->user->username);

        return response()->json([
            'likes'    => $likes,
            'dislikes' => $dislikes,
        ]);
    }
}