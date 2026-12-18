<?php

// responsible for all TV series pages: the series index (category sliders),
// TV search, a series detail page (overall reviews + seasons list) and a
// per-season detail/review page. Series data comes from TMDB /tv endpoints
// combined with HarunFlix series reviews stored in the series_reviews table.
// Kept completely separate from movies.

namespace App\Http\Controllers;

use App\Models\SeriesReview;
use App\Services\TmdbService;
use Illuminate\Http\Request;

class SeriesController extends Controller
{
    protected $tmdb;

    public function __construct(TmdbService $tmdb)
    {
        $this->tmdb = $tmdb;
    }

    public function index()
    {
        $trending = $this->tmdb->getTrendingTv('week');
        $popular  = $this->tmdb->getPopularTv(1);
        $topRated = $this->tmdb->getTopRatedTv(1);

        // top rated overall-series reviews on HarunFlix (season 0 only)
        $topRatedOnHarunflix = SeriesReview::select('tmdb_series_id', 'series_name', 'poster_path')
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as review_count')
            ->where('season_number', 0)
            ->groupBy('tmdb_series_id', 'series_name', 'poster_path')
            ->having('review_count', '>=', 1)
            ->orderByDesc('avg_rating')
            ->limit(15)
            ->get();

        return view('series.index', [
            'trending'            => $trending['results'] ?? [],
            'popular'             => $popular['results'] ?? [],
            'topRated'            => $topRated['results'] ?? [],
            'topRatedOnHarunflix' => $topRatedOnHarunflix,
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->input('query');

        if (empty($query)) {
            return redirect()->route('series.index');
        }

        $results = $this->tmdb->searchTv($query);

        return view('series.search', [
            'query'        => $query,
            'series'       => $results['results'] ?? [],
            'totalResults' => $results['total_results'] ?? 0,
        ]);
    }

    public function show($id)
    {
        $series = $this->tmdb->getTvDetails($id);

        if (!$series) {
            abort(404, 'Series not found');
        }

        // overall series reviews (season_number = 0)
        $reviews = SeriesReview::where('tmdb_series_id', $id)
            ->where('season_number', 0)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        $overallAverage = $reviews->avg('rating');
        $overallCount   = $reviews->count();

        // how many HarunFlix reviews exist per season (keyed by season_number)
        $seasonStats = SeriesReview::where('tmdb_series_id', $id)
            ->selectRaw('season_number, COUNT(*) as cnt, AVG(rating) as avg_rating')
            ->groupBy('season_number')
            ->get()
            ->keyBy('season_number');

        $userReview = null;
        if (auth()->check()) {
            $userReview = SeriesReview::where('tmdb_series_id', $id)
                ->where('season_number', 0)
                ->where('user_id', auth()->id())
                ->first();
        }

        return view('series.show', [
            'series'         => $series,
            'seasons'        => $series['seasons'] ?? [],
            'reviews'        => $reviews,
            'overallAverage' => $overallAverage,
            'overallCount'   => $overallCount,
            'seasonStats'    => $seasonStats,
            'userReview'     => $userReview,
        ]);
    }

    public function season($id, $seasonNumber)
    {
        $series = $this->tmdb->getTvDetails($id);
        if (!$series) {
            abort(404, 'Series not found');
        }

        $season = $this->tmdb->getTvSeasonDetails($id, $seasonNumber);
        if (!$season) {
            abort(404, 'Season not found');
        }

        $reviews = SeriesReview::where('tmdb_series_id', $id)
            ->where('season_number', $seasonNumber)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        $seasonAverage = $reviews->avg('rating');
        $seasonCount   = $reviews->count();

        $userReview = null;
        if (auth()->check()) {
            $userReview = SeriesReview::where('tmdb_series_id', $id)
                ->where('season_number', $seasonNumber)
                ->where('user_id', auth()->id())
                ->first();
        }

        return view('series.season', [
            'series'        => $series,
            'season'        => $season,
            'seasonNumber'  => (int) $seasonNumber,
            'reviews'       => $reviews,
            'seasonAverage' => $seasonAverage,
            'seasonCount'   => $seasonCount,
            'userReview'    => $userReview,
        ]);
    }
}
