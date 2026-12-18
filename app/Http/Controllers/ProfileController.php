<?php

// responsible for user profile pages. handles the logged in user's own profile,
// public profiles for any member, and the members directory. builds profile stats
// including average rating, total watch time, and favourite genre by querying
// the database and cross-referencing genre data from the TMDB API.

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Review;
use App\Models\Watchlist;
use App\Models\WatchedMovie;
use App\Services\TmdbService;

class ProfileController extends Controller
{
    protected $tmdb;

    public function __construct(TmdbService $tmdb)
    {
        $this->tmdb = $tmdb;
    }

    public function index()
    {
        $user = Auth::user();

        $reviews       = Review::where('user_id', $user->user_id)->orderBy('created_at', 'desc')->get();
        $watchlist     = Watchlist::where('user_id', $user->user_id)->orderBy('created_at', 'desc')->get();
        $watchedMovies = WatchedMovie::where('user_id', $user->user_id)->orderBy('created_at', 'desc')->get();

        // TV series/season reviews (separate table from movie reviews)
        $seriesReviews = \App\Models\SeriesReview::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')->get();

        [$seriesWatchlist, $watchedSeasons] = $this->getSeriesLists($user);

        // any movie the user has reviewed counts as watched even if they
        // didn't explicitly click "mark as watched", so both lists get merged
        $watchedMovieIds = $watchedMovies->pluck('movie_id')->toArray();

        $reviewedAsWatched = $reviews->filter(function ($review) use ($watchedMovieIds) {
            return !in_array($review->movie_id, $watchedMovieIds);
        })->map(function ($review) {
            return (object) [
                'movie_id'    => $review->movie_id,
                'movie_title' => $review->movie_title,
                'poster_path' => $review->poster_path ?? null,
                'created_at'  => $review->created_at,
                'from_review' => true,
            ];
        });

        $allWatched = collect($watchedMovies->all())
            ->concat($reviewedAsWatched)
            ->sortByDesc('created_at')
            ->values();

        $averageRating = $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : null;

        // sum up runtime of all watched movies to show total hours watched
        $totalWatchTime = $watchedMovies->sum('runtime');
        $totalHours     = floor($totalWatchTime / 60);
        $totalMinutes   = $totalWatchTime % 60;

        $favouriteGenre = $this->getFavouriteGenre($reviews);

        $stats = [
            'review_count'    => $reviews->count(),
            'series_review_count' => $seriesReviews->count(),
            'total_review_count'  => $reviews->count() + $seriesReviews->count(),
            'series_tab_count'    => $this->seriesTabCount($seriesReviews, $seriesWatchlist, $watchedSeasons),
            'average_rating'  => $averageRating,
            'watchlist_count' => $watchlist->count(),
            'watched_count'   => $allWatched->count(),
            'total_hours'     => $totalHours,
            'total_minutes'   => $totalMinutes,
            'favourite_genre' => $favouriteGenre,
        ];

        return view('profile.index', compact(
            'user', 'reviews', 'seriesReviews', 'seriesWatchlist', 'watchedSeasons', 'watchlist', 'watchedMovies', 'allWatched', 'stats'
        ));
    }

    // a user's series watchlist, and their watched seasons grouped by series
    private function getSeriesLists($user): array
    {
        $seriesWatchlist = \App\Models\SeriesWatchlist::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')->get();
        $watchedSeasons = \App\Models\WatchedSeason::where('user_id', $user->user_id)
            ->orderBy('season_number')->get()
            ->groupBy('tmdb_series_id');

        return [$seriesWatchlist, $watchedSeasons];
    }

    // everything on the Series tab: season reviews, watchlisted series and watched seasons
    private function seriesTabCount($seriesReviews, $seriesWatchlist, $watchedSeasons): int
    {
        return $seriesReviews->count() + $seriesWatchlist->count() + $watchedSeasons->flatten()->count();
    }

    // determines the user's favourite genre by fetching each reviewed movie
    // from TMDB and counting which genre appears most across all their reviews
    private function getFavouriteGenre($reviews)
    {
        if ($reviews->count() === 0) return null;

        $genreCounts = [];

        foreach ($reviews as $review) {
            try {
                $movie = $this->tmdb->getMovieDetails($review->movie_id);
                if (isset($movie['genres'])) {
                    foreach ($movie['genres'] as $genre) {
                        $genreCounts[$genre['name']] = ($genreCounts[$genre['name']] ?? 0) + 1;
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        if (empty($genreCounts)) return null;

        arsort($genreCounts);
        return array_key_first($genreCounts);
    }

    public function allUsers()
    {
        // order members by how many reviews they have written, movies and series together
        $users = \App\Models\User::withCount(['reviews', 'seriesReviews'])
            ->orderByRaw('reviews_count + series_reviews_count DESC')
            ->paginate(20);

        return view('users.index', compact('users'));
    }

    public function show($username)
    {
        // public profile page - works the same as index() but for any user
        $user = \App\Models\User::where('username', $username)->firstOrFail();

        $reviews       = Review::where('user_id', $user->user_id)->orderBy('created_at', 'desc')->get();
        $watchlist     = Watchlist::where('user_id', $user->user_id)->get();
        $watchedMovies = WatchedMovie::where('user_id', $user->user_id)->get();

        // TV series/season reviews (separate table from movie reviews)
        $seriesReviews = \App\Models\SeriesReview::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')->get();

        [$seriesWatchlist, $watchedSeasons] = $this->getSeriesLists($user);

        $watchedMovieIds   = $watchedMovies->pluck('movie_id')->toArray();

        $reviewedAsWatched = $reviews->filter(function ($review) use ($watchedMovieIds) {
            return !in_array($review->movie_id, $watchedMovieIds);
        })->map(function ($review) {
            return (object) [
                'movie_id'    => $review->movie_id,
                'movie_title' => $review->movie_title,
                'poster_path' => $review->poster_path ?? null,
                'created_at'  => $review->created_at,
            ];
        });

        $allWatched     = collect($watchedMovies->all())->concat($reviewedAsWatched)->sortByDesc('created_at')->values();
        $averageRating  = $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : null;
        $favouriteGenre = $this->getFavouriteGenre($reviews);

        $stats = [
            'review_count'        => $reviews->count(),
            'series_review_count' => $seriesReviews->count(),
            'total_review_count'  => $reviews->count() + $seriesReviews->count(),
            'series_tab_count'    => $this->seriesTabCount($seriesReviews, $seriesWatchlist, $watchedSeasons),
            'average_rating'      => $averageRating,
            'watchlist_count'     => $watchlist->count(),
            'watched_count'       => $allWatched->count(),
            'favourite_genre'     => $favouriteGenre,
        ];

        return view('users.show', compact('user', 'reviews', 'seriesReviews', 'seriesWatchlist', 'watchedSeasons', 'watchlist', 'allWatched', 'stats'));
    }
}