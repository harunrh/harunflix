<?php

// responsible for building the public activity feed shown on the /activity page.
// fetches recent reviews and reactions from the database, merges them into a
// single chronological feed, and passes it to the activity view.

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewLike;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index()
    {
        // fetch the 50 most recent reviews with their associated user
        $reviews = Review::with('user')
            ->latest()
            ->take(50)
            ->get()
            ->map(function ($review) {
                // normalise each review into a flat array so it can be
                // merged with reactions into a single unified feed
                return [
                    'type'       => 'review',
                    'time'       => $review->created_at,
                    'username'   => $review->user->username ?? 'Unknown',
                    'movie_id'   => $review->movie_id,
                    'movie_title'=> $review->movie_title,
                    'poster_path'=> $review->poster_path,
                    'rating'     => $review->rating,
                    'review_text'=> $review->review_text,
                ];
            });

        // fetch the 50 most recent likes/dislikes with their user and parent review
        $reactions = ReviewLike::with(['user', 'review'])
            ->latest()
            ->take(50)
            ->get()
            // skip any reactions where the user or review has been deleted
            ->filter(fn($like) => $like->user && $like->review)
            ->map(function ($like) {
                return [
                    'type'       => 'reaction',
                    'time'       => $like->created_at,
                    'username'   => $like->user->username,
                    'reaction'   => $like->type, // 'like' or 'dislike'
                    'movie_id'   => $like->review->movie_id,
                    'movie_title'=> $like->review->movie_title,
                    'poster_path'=> $like->review->poster_path,
                    'reviewed_by'=> $like->review->user->username ?? 'someone',
                ];
            });

        // merge both collections and sort by most recent first
        $feed = $reviews->concat($reactions)
            ->sortByDesc('time')
            ->take(40)
            ->values();

        return view('activity.index', compact('feed'));
    }
}