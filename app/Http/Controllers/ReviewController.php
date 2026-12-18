<?php

// responsible for creating, updating and deleting reviews.
// the store method handles both new reviews and edits (one review per user per movie),
// returns JSON so the page updates without a reload. also provides the my-reviews page.

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'movie_id'    => 'required|integer',
            'movie_title' => 'required|string|max:255',
            'poster_path' => 'nullable|string',
            'release_year'=> 'nullable|string|max:4',
            'rating'      => 'required|numeric|min:0|max:10',
            'review_text' => 'nullable|string|max:1000'
        ]);

        $reviewData = [
            'user_id'      => auth()->id(),
            'movie_id'     => $validated['movie_id'],
            'movie_title'  => $validated['movie_title'],
            'poster_path'  => $validated['poster_path'] ?? null,
            'release_year' => $validated['release_year'] ?? null,
            'rating'       => $validated['rating'],
            'review_text'  => $validated['review_text'] ?? null
        ];

        // if the user has already reviewed this movie, update it instead
        // of creating a duplicate - one review per user per movie
        $existingReview = Review::where('movie_id', $validated['movie_id'])
            ->where('user_id', auth()->id())
            ->first();

        if ($existingReview) {
            $existingReview->update($reviewData);
            $review  = $existingReview;
            $message = 'Review updated successfully!';
        } else {
            $review  = Review::create($reviewData);
            $message = 'Review added successfully!';
        }

        // recalculate the community rating after saving so the UI updates instantly
        $newCount   = Review::where('movie_id', $validated['movie_id'])->count();
        $newAverage = Review::where('movie_id', $validated['movie_id'])->avg('rating');

        // return JSON instead of a page redirect because this is submitted via fetch (Ajax)
        return response()->json([
            'success'     => true,
            'message'     => $message,
            'review'      => $review,
            'new_count'   => $newCount,
            'new_average' => round($newAverage, 1)
        ]);
    }

    public function destroy($id)
    {
        $review = Review::where('review_id', $id)->firstOrFail();

        // make sure only the author can delete their own review
        if ($review->user_id !== auth()->id()) {
            return back()->with('error', 'Unauthorized action.');
        }

        $movieId = $review->movie_id;
        $review->delete();

        return redirect()->route('movie.show', $movieId)
            ->with('success', 'Review deleted successfully!');
    }

    public function myReviews()
    {
        $reviews = Review::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        // series/season reviews live in a separate table
        $seriesReviews = \App\Models\SeriesReview::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('reviews.my-reviews', compact('reviews', 'seriesReviews'));
    }
}