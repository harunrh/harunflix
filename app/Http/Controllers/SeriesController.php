<?php

// responsible for all TV series pages: the series index (category sliders),
// TV search, a series detail page (season scores + latest reviews) and a
// per-season detail/review page. Series data comes from TMDB /tv endpoints
// combined with HarunFlix series reviews stored in the series_reviews table.
// Kept completely separate from movies.

namespace App\Http\Controllers;

use App\Models\SeriesReview;
use App\Models\SeriesWatchlist;
use App\Models\WatchedSeason;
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
        $popular  = $this->tmdb->getPopularTv();
        $topRated = $this->tmdb->getTopRatedTv(1);

        // top rated series on HarunFlix, scored as the average of their season ratings
        $topRatedOnHarunflix = SeriesReview::seriesScores()->take(15);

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

        // HarunFlix average and review count for each season (keyed by season_number)
        $seasonStats = SeriesReview::where('tmdb_series_id', $id)
            ->selectRaw('season_number, COUNT(*) as cnt, AVG(rating) as avg_rating')
            ->groupBy('season_number')
            ->get()
            ->keyBy('season_number');

        // the series' HarunFlix score is the average of its season averages
        $seriesScore  = $seasonStats->isNotEmpty() ? $seasonStats->avg('avg_rating') : null;
        $reviewCount  = $seasonStats->sum('cnt');

        // latest season reviews for this series, across all seasons
        $reviews = SeriesReview::where('tmdb_series_id', $id)
            ->with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // seasons the logged in user has already reviewed, so the picker can say so
        $userSeasons = auth()->check()
            ? SeriesReview::where('tmdb_series_id', $id)->where('user_id', auth()->id())->pluck('season_number')->all()
            : [];

        // the user's watchlist state and the seasons they have watched
        $inWatchlist    = false;
        $watchedSeasons = [];
        if (auth()->check()) {
            $inWatchlist = SeriesWatchlist::where('user_id', auth()->id())->where('tmdb_series_id', $id)->exists();
            $watchedSeasons = WatchedSeason::where('user_id', auth()->id())
                ->where('tmdb_series_id', $id)
                ->pluck('season_number')
                ->all();
        }

        return view('series.show', [
            'series'         => $series,
            'seasons'        => $series['seasons'] ?? [],
            'reviews'        => $reviews,
            'seriesScore'    => $seriesScore,
            'reviewCount'    => $reviewCount,
            'seasonStats'    => $seasonStats,
            'userSeasons'    => $userSeasons,
            'inWatchlist'    => $inWatchlist,
            'watchedSeasons' => $watchedSeasons,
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

        $seasonWatched = auth()->check() && WatchedSeason::where('user_id', auth()->id())
            ->where('tmdb_series_id', $id)
            ->where('season_number', $seasonNumber)
            ->exists();

        return view('series.season', [
            'series'        => $series,
            'season'        => $season,
            'seasonNumber'  => (int) $seasonNumber,
            'reviews'       => $reviews,
            'seasonAverage' => $seasonAverage,
            'seasonCount'   => $seasonCount,
            'userReview'    => $userReview,
            'seasonWatched' => $seasonWatched,
        ]);
    }
}
