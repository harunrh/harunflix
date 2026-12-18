<?php

// responsible for creating, updating and deleting TV series reviews.
// one review per user per series per season_number (0 = overall series review).
// uses standard form POST + redirect back with a flash message.

namespace App\Http\Controllers;

use App\Models\SeriesReview;
use Illuminate\Http\Request;

class SeriesReviewController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tmdb_series_id' => 'required|integer',
            'series_name'    => 'required|string|max:255',
            'poster_path'    => 'nullable|string',
            'first_air_year' => 'nullable|string|max:4',
            'season_number'  => 'required|integer|min:0',
            'season_name'    => 'nullable|string|max:255',
            'rating'         => 'required|numeric|min:0|max:10',
            'review_text'    => 'nullable|string|max:1000',
        ]);

        // updateOrCreate enforces "one review per user per series per season"
        SeriesReview::updateOrCreate(
            [
                'user_id'        => auth()->id(),
                'tmdb_series_id' => $validated['tmdb_series_id'],
                'season_number'  => $validated['season_number'],
            ],
            [
                'series_name'    => $validated['series_name'],
                'poster_path'    => $validated['poster_path'] ?? null,
                'first_air_year' => $validated['first_air_year'] ?? null,
                'season_name'    => $validated['season_name'] ?? null,
                'rating'         => $validated['rating'],
                'review_text'    => $validated['review_text'] ?? null,
            ]
        );

        $message = $validated['season_number'] == 0
            ? 'Series review saved!'
            : 'Season review saved!';

        return redirect()->back()->with('success', $message);
    }

    public function destroy($id)
    {
        $review = SeriesReview::findOrFail($id);

        // only the author can delete their own review
        if ($review->user_id !== auth()->id()) {
            return redirect()->back()->with('error', 'Unauthorized action.');
        }

        $review->delete();

        return redirect()->back()->with('success', 'Review deleted successfully!');
    }
}
