<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class TmdbService
{
    private $apiKey;
    private $baseUrl;
    private $imageBaseUrl;

    public function __construct()
    {
        // read credentials from config (config/services.php) rather than env()
        // directly, so the app keeps working after `php artisan config:cache`
        $this->apiKey = config('services.tmdb.api_key');
        $this->baseUrl = config('services.tmdb.base_url') ?: 'https://api.themoviedb.org/3';
        $this->imageBaseUrl = config('services.tmdb.image_base_url') ?: 'https://image.tmdb.org/t/p/w500';
    }

    /**
     * Build a TMDB HTTP client with a sensible timeout and retry policy so a
     * slow or flaky TMDB response never hangs or crashes a page.
     */
    private function http()
    {
        return Http::timeout(5)->retry(2, 200);
    }

    /**
     * Get popular movies
     */
    public function getPopularMovies($page = 1)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/movie/popular", [
                'api_key' => $this->apiKey,
                'page' => $page
            ]);

            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Get top rated movies
     */
    public function getTopRatedMovies($page = 1)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/movie/top_rated", [
                'api_key' => $this->apiKey,
                'page' => $page
            ]);

            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Get trending movies
     */
    public function getTrendingMovies($timeWindow = 'week')
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/trending/movie/{$timeWindow}", [
                'api_key' => $this->apiKey
            ]);

            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Search movies
     */
    public function searchMovies($query, $page = 1)
    {
        try {
            $cacheKey = 'search_' . md5($query . $page);
            return Cache::remember($cacheKey, 300, function () use ($query, $page) {
                $response = $this->http()->get("{$this->baseUrl}/search/movie", [
                    'api_key' => $this->apiKey,
                    'query' => $query,
                    'page' => $page
                ]);
                return $response->json();
            });
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Get movie details
     */
    public function getMovieDetails($movieId)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/movie/{$movieId}", [
                'api_key' => $this->apiKey,
                'append_to_response' => 'credits,videos,similar'
            ]);

            // TMDB returns a truthy JSON body ({"success":false,...}) on a 404,
            // so we must check the HTTP status explicitly - otherwise an invalid
            // movie id would slip past the null-check in the controller and the
            // view would blow up on undefined array keys.
            if (!$response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get poster URL
     */
    public function getPosterUrl($posterPath, $size = 'w500')
    {
        if (!$posterPath) {
            return asset('images/no-poster.jpg');
        }
        return "https://image.tmdb.org/t/p/{$size}{$posterPath}";
    }

    /**
     * Get backdrop URL
     */
    public function getBackdropUrl($backdropPath, $size = 'original')
    {
        if (!$backdropPath) {
            return null;
        }
        return "https://image.tmdb.org/t/p/{$size}{$backdropPath}";
    }

    /**
     * Get random posters for hero banner
     */
    public function getRandomPosters($count = 14)
    {
        // Cache this for 1 hour to avoid too many API calls
        return Cache::remember('hero_posters', 3600, function () use ($count) {
            $popular = $this->getPopularMovies(1);
            $topRated = $this->getTopRatedMovies(1);
            
            $allMovies = array_merge(
                $popular['results'] ?? [],
                $topRated['results'] ?? []
            );

            // Shuffle and get random posters
            shuffle($allMovies);
            $posters = [];
            
            foreach ($allMovies as $movie) {
                if (!empty($movie['poster_path'])) {
                    $posters[] = $movie['poster_path'];
                }
                if (count($posters) >= $count) {
                    break;
                }
            }

            return $posters;
        });
    }

        /**
     * Get all movie genres
     */
    public function getGenres()
    {
        return Cache::remember('movie_genres', 86400, function () {
            try {
                $response = $this->http()->get("{$this->baseUrl}/genre/movie/list", [
                    'api_key' => $this->apiKey
                ]);
                return $response->json()['genres'] ?? [];
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    /**
     * Discover movies by genre
     */
    public function getMoviesByGenre($genreId, $page = 1)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/discover/movie", [
                'api_key'      => $this->apiKey,
                'with_genres'  => $genreId,
                'sort_by'      => 'popularity.desc',
                'page'         => $page
            ]);
            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    public function getNowPlayingMovies($page = 1)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/movie/now_playing", [
                'api_key' => $this->apiKey,
                'page'    => $page
            ]);
            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /* -----------------------------------------------------------------------
     |  TV SERIES endpoints (separate from movies; use /tv/* TMDB endpoints)
     * ----------------------------------------------------------------------- */

    // TMDB TV genre ids left out of Popular and Trending: News, Soap and Talk.
    // Daily talk shows and news programmes crowd out actual series otherwise.
    private const EXCLUDED_TV_GENRES = [10763, 10766, 10767];

    /**
     * Fetch a TV list endpoint, drop the excluded genres, and keep reading
     * further pages (up to $maxPages) until there are $wanted results.
     */
    private function getFilteredTvList(string $endpoint, int $wanted = 20, int $maxPages = 3): array
    {
        $results = [];

        for ($page = 1; $page <= $maxPages && count($results) < $wanted; $page++) {
            try {
                $response = $this->http()->get("{$this->baseUrl}/{$endpoint}", [
                    'api_key' => $this->apiKey,
                    'page'    => $page
                ]);
            } catch (\Exception $e) {
                break;
            }

            foreach ($response->json('results') ?? [] as $show) {
                if (!array_intersect($show['genre_ids'] ?? [], self::EXCLUDED_TV_GENRES)) {
                    $results[$show['id']] = $show;
                }
            }
        }

        return ['results' => array_slice(array_values($results), 0, $wanted)];
    }

    /**
     * Get popular TV series (without talk shows, news and soaps)
     */
    public function getPopularTv()
    {
        return $this->cachedTvList('tv_popular_filtered', 'tv/popular');
    }

    /** Cache a filtered list for an hour, but never cache an empty (failed) one. */
    private function cachedTvList(string $key, string $endpoint): array
    {
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $list = $this->getFilteredTvList($endpoint);
        if (!empty($list['results'])) {
            Cache::put($key, $list, 3600);
        }

        return $list;
    }

    /**
     * Get top rated TV series
     */
    public function getTopRatedTv($page = 1)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/tv/top_rated", [
                'api_key' => $this->apiKey,
                'page'    => $page
            ]);
            return $response->json();
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Get trending TV series (without talk shows, news and soaps)
     */
    public function getTrendingTv($timeWindow = 'week')
    {
        return $this->cachedTvList("tv_trending_filtered_{$timeWindow}", "trending/tv/{$timeWindow}");
    }

    /**
     * Search TV series
     */
    public function searchTv($query, $page = 1)
    {
        try {
            $cacheKey = 'tv_search_' . md5($query . $page);
            return Cache::remember($cacheKey, 300, function () use ($query, $page) {
                $response = $this->http()->get("{$this->baseUrl}/search/tv", [
                    'api_key' => $this->apiKey,
                    'query'   => $query,
                    'page'    => $page
                ]);
                return $response->json();
            });
        } catch (\Exception $e) {
            return ['results' => []];
        }
    }

    /**
     * Get TV series details (returns null on a failed/invalid response so
     * callers can cleanly 404).
     */
    public function getTvDetails($seriesId)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/tv/{$seriesId}", [
                'api_key'            => $this->apiKey,
                'append_to_response' => 'credits,videos,similar'
            ]);

            if (!$response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get details for a single season of a TV series (returns null on a
     * failed/invalid response so callers can cleanly 404).
     */
    public function getTvSeasonDetails($seriesId, $seasonNumber)
    {
        try {
            $response = $this->http()->get("{$this->baseUrl}/tv/{$seriesId}/season/{$seasonNumber}", [
                'api_key' => $this->apiKey
            ]);

            if (!$response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            return null;
        }
    }
}