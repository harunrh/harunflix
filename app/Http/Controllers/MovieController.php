<?php

// responsible for all movie-related pages. handles showing a single movie's details
// (fetched from TMDB combined with Harunflix reviews), the movies index page with
// category sliders, genre filtering, full search, and the live search dropdown.

namespace App\Http\Controllers;

use App\Services\TmdbService;
use App\Support\TmdbRating;
use App\Models\Review;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    protected $tmdb;

    // TmdbService is injected automatically by Laravels service container
    public function __construct(TmdbService $tmdb)
    {
        $this->tmdb = $tmdb;
    }

    public function show($id)
    {
        // fetch full movie details from TMDB including cast via getMovieDetails
        $movie = $this->tmdb->getMovieDetails($id);

        if (!$movie) {
            abort(404, 'Movie not found');
        }

        // load all reviews for this movie along with their reactions
        $reviews = Review::where('movie_id', $id)
            ->with(['user', 'likes', 'dislikes', 'allReactions'])
            ->orderBy('created_at', 'desc')
            ->get();

        // if the user is logged in, fetch their own reactions so we can
        // highlight which buttons they have already clicked
        $userReactions = [];
        if (auth()->check()) {
            $userReactions = \App\Models\ReviewLike::where('user_id', auth()->id())
                ->whereIn('review_id', $reviews->pluck('review_id'))
                ->pluck('type', 'review_id')
                ->toArray();
        }

        // calculate the HarunFlix community rating from our own database
        $ourAverageRating = $reviews->avg('rating');
        $ourReviewCount   = $reviews->count();

        $userReview  = null;
        $inWatchlist = false;
        $inWatched   = false;

        if (auth()->check()) {
            $userId = auth()->id();

            // check if the logged in user has already reviewed this movie
            $userReview = Review::where('movie_id', $id)
                ->where('user_id', $userId)
                ->first();

            // check watchlist and watched status to set the correct button state
            $inWatchlist = \App\Models\Watchlist::where('user_id', $userId)
                ->where('movie_id', $id)
                ->exists();

            $inWatched = \App\Models\WatchedMovie::where('user_id', $userId)
                ->where('movie_id', $id)
                ->exists();
        }

        return view('movies.show', [
            'movie'            => $movie,
            'reviews'          => $reviews,
            'ourAverageRating' => $ourAverageRating,
            'ourReviewCount'   => $ourReviewCount,
            'userReview'       => $userReview,
            'inWatchlist'      => $inWatchlist,
            'inWatched'        => $inWatched,
            'userReactions'    => $userReactions,
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->input('query');

        if (empty($query)) {
            return redirect()->route('home');
        }

        // search TMDB for both movies and series; the page shows them in two tabs
        $movieResults  = $this->tmdb->searchMovies($query);
        $seriesResults = $this->tmdb->searchTv($query);

        return view('movies.search', [
            'query'       => $query,
            'movies'      => $movieResults['results'] ?? [],
            'series'      => $seriesResults['results'] ?? [],
            'movieTotal'  => $movieResults['total_results'] ?? 0,
            'seriesTotal' => $seriesResults['total_results'] ?? 0,
        ]);
    }

    // live search returns JSON instead of a full page - used by the
    // search bar dropdown that updates as the user types
    public function liveSearch(Request $request)
    {
        $query = $request->input('query');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $movies = collect($this->tmdb->searchMovies($query)['results'] ?? [])->take(5)
            ->map(fn ($movie) => [
                'type'       => 'movie',
                'title'      => $movie['title'],
                'date'       => $movie['release_date'] ?? '',
                'poster'     => $movie['poster_path'] ?? null,
                'item'       => $movie,
                'url'        => route('movie.show', $movie['id']),
            ]);

        $series = collect($this->tmdb->searchTv($query)['results'] ?? [])->take(5)
            ->map(fn ($show) => [
                'type'       => 'series',
                'title'      => $show['name'],
                'date'       => $show['first_air_date'] ?? '',
                'poster'     => $show['poster_path'] ?? null,
                'item'       => $show,
                'url'        => route('series.show', $show['id']),
            ]);

        // mix movies and series, most popular first, so the best match leads
        $formatted = $movies->concat($series)
            ->sortByDesc(fn ($r) => $r['item']['popularity'] ?? 0)
            ->take(8)
            ->map(fn ($r) => [
                'type'   => $r['type'],
                'title'  => $r['title'],
                'year'   => $r['date'] ? substr($r['date'], 0, 4) : 'N/A',
                'poster' => $r['poster'] ? 'https://image.tmdb.org/t/p/w92' . $r['poster'] : null,
                'rating' => TmdbRating::format($r['item']),
                'url'    => $r['url'],
            ])
            ->values();

        return response()->json($formatted);
    }

    public function byGenre(Request $request, $id)
    {
        $page    = $request->get('page', 1);
        $results = $this->tmdb->getMoviesByGenre($id, $page);
        $genres  = $this->tmdb->getGenres();
        $genre   = collect($genres)->firstWhere('id', (int)$id);

        return view('movies.genre', [
            'movies'      => $results['results'] ?? [],
            'totalPages'  => $results['total_pages'] ?? 1,
            'currentPage' => $page,
            'genreId'     => $id,
            'genreName'   => $genre['name'] ?? 'Unknown',
            'genres'      => $genres,
        ]);
    }

    public function index(Request $request)
    {
        $genreId = $request->get('genre');
        $page    = $request->get('page', 1);
        $genres  = $this->tmdb->getGenres();

        // if a genre filter is selected, switch to a paginated grid view
        if ($genreId) {
            $results           = $this->tmdb->getMoviesByGenre($genreId, $page);
            $selectedGenre     = collect($genres)->firstWhere('id', (int)$genreId);
            $selectedGenreName = $selectedGenre['name'] ?? 'All Movies';

            return view('movies.index', [
                'genreView'         => true,
                'movies'            => $results['results'] ?? [],
                'totalPages'        => $results['total_pages'] ?? 1,
                'currentPage'       => $page,
                'genres'            => $genres,
                'selectedGenreId'   => $genreId,
                'selectedGenreName' => $selectedGenreName,
            ]);
        }

        // default view - show category sliders mixing TMDB data and our own database
        $newReleases    = $this->tmdb->getNowPlayingMovies();
        $popularMovies  = $this->tmdb->getPopularMovies(1);
        $trendingMovies = $this->tmdb->getTrendingMovies('week');

        // top rated by HarunFlix users - from Harunflix reviews table
        $topRatedByUsers = \App\Models\Review::select('movie_id', 'movie_title', 'poster_path')
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as review_count')
            ->groupBy('movie_id', 'movie_title', 'poster_path')
            ->having('review_count', '>=', 1)
            ->orderByDesc('avg_rating')
            ->limit(15)
            ->get();

        // most reviewed - movies with the highest number of reviews on HarunFlix
        $mostReviewed = \App\Models\Review::select('movie_id', 'movie_title', 'poster_path')
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as avg_rating')
            ->groupBy('movie_id', 'movie_title', 'poster_path')
            ->orderByDesc('review_count')
            ->limit(15)
            ->get();

        // recently rated - latest reviews, deduplicated so each movie appears once
        $recentlyRated = \App\Models\Review::select('movie_id', 'movie_title', 'poster_path', 'rating', 'created_at')
            ->orderByDesc('created_at')
            ->limit(15)
            ->get()
            ->unique('movie_id')
            ->values();

        return view('movies.index', [
            'genreView'       => false,
            'genres'          => $genres,
            'selectedGenreId' => null,
            'newReleases'     => $newReleases['results'] ?? [],
            'popularMovies'   => $popularMovies['results'] ?? [],
            'trendingMovies'  => $trendingMovies['results'] ?? [],
            'topRatedByUsers' => $topRatedByUsers,
            'mostReviewed'    => $mostReviewed,
            'recentlyRated'   => $recentlyRated,
        ]);
    }
}