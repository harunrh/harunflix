<?php

// handles a user's series watchlist and the seasons they have watched.
// uses standard form POST/DELETE + redirect back with a flash message, like
// the series review forms.

namespace App\Http\Controllers;

use App\Models\SeriesWatchlist;
use App\Models\WatchedSeason;
use Illuminate\Http\Request;

class SeriesListController extends Controller
{
    public function addToWatchlist(Request $request, $id)
    {
        $validated = $request->validate([
            'series_name' => 'required|string|max:255',
            'poster_path' => 'nullable|string|max:255',
        ]);

        SeriesWatchlist::updateOrCreate(
            ['user_id' => auth()->id(), 'tmdb_series_id' => $id],
            $validated
        );

        return redirect()->back()->with('success', 'Added to your series watchlist!');
    }

    public function removeFromWatchlist($id)
    {
        SeriesWatchlist::where('user_id', auth()->id())->where('tmdb_series_id', $id)->delete();

        return redirect()->back()->with('success', 'Removed from your series watchlist');
    }

    public function markSeasonWatched(Request $request, $id, $seasonNumber)
    {
        $validated = $request->validate([
            'series_name' => 'required|string|max:255',
            'poster_path' => 'nullable|string|max:255',
            'season_name' => 'nullable|string|max:255',
        ]);

        WatchedSeason::updateOrCreate(
            ['user_id' => auth()->id(), 'tmdb_series_id' => $id, 'season_number' => $seasonNumber],
            $validated
        );

        return redirect()->back()->with('success', ($validated['season_name'] ?? 'Season') . ' marked as watched!');
    }

    public function unmarkSeasonWatched($id, $seasonNumber)
    {
        WatchedSeason::where('user_id', auth()->id())
            ->where('tmdb_series_id', $id)
            ->where('season_number', $seasonNumber)
            ->delete();

        return redirect()->back()->with('success', 'Season unmarked as watched');
    }
}
