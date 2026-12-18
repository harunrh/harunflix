<?php

// responsible for the home page. fetches top rated, popular and trending movies
// from the TMDB API, retrieves recent reviews from the database, and collects
// random movie posters for the animated hero banner background.

namespace App\Http\Controllers;

use App\Services\TmdbService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    protected $tmdb;

    // TmdbService is injected automatically by Laravel's service container
    public function __construct(TmdbService $tmdb)
    {
        $this->tmdb = $tmdb;
    }

    public function index()
    {
        // fetch movie data from the TMDB API for the home page sliders
        $topRatedMovies = $this->tmdb->getTopRatedMovies(1);
        $popularMovies  = $this->tmdb->getPopularMovies(1);
        $trendingMovies = $this->tmdb->getTrendingMovies('week');
        $genres         = $this->tmdb->getGenres();
        $trendingSeries = $this->tmdb->getTrendingTv('week');

        // grab 14 random posters to use as the animated hero banner background
        $heroPosters = $this->tmdb->getRandomPosters(14);

        // fetch the 6 most recent reviews from my own database for the activity feed
        $recentReviews = \App\Models\Review::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        return view('home', [
            'topRatedMovies' => $topRatedMovies['results'] ?? [],
            'popularMovies'  => $popularMovies['results'] ?? [],
            'trendingMovies' => $trendingMovies['results'] ?? [],
            'trendingSeries' => $trendingSeries['results'] ?? [],
            'heroPosters'    => $heroPosters,
            'recentReviews'  => $recentReviews,
            'genres'         => $genres
        ]);
    }
}