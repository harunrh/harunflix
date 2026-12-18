<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// a review of one season of a TV series. season_number follows TMDB, where
// season 0 is "Specials" - there are no whole-series reviews.
class SeriesReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tmdb_series_id',
        'series_name',
        'poster_path',
        'first_air_year',
        'season_number',
        'season_name',
        'rating',
        'review_text',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // link to the season page this review belongs to
    public function getUrlAttribute(): string
    {
        return route('series.season', ['id' => $this->tmdb_series_id, 'season_number' => $this->season_number]);
    }

    // e.g. "Season 2", or the season's own name from TMDB
    public function getSeasonLabelAttribute(): string
    {
        if ($this->season_name) {
            return $this->season_name;
        }

        return $this->season_number == 0 ? 'Specials' : 'Season ' . $this->season_number;
    }

    /**
     * HarunFlix scores for series. A series' score is the average of its
     * season averages, so every reviewed season counts equally no matter how
     * many reviews it has. Optionally limited to the given series ids.
     *
     * Returns rows of tmdb_series_id, series_name, poster_path, score,
     * review_count and season_count, highest score first.
     */
    public static function seriesScores(?array $seriesIds = null)
    {
        $perSeason = DB::table('series_reviews')
            ->select('tmdb_series_id', 'season_number')
            ->selectRaw('AVG(rating) as season_avg, COUNT(*) as cnt')
            ->when($seriesIds !== null, fn ($q) => $q->whereIn('tmdb_series_id', $seriesIds))
            ->groupBy('tmdb_series_id', 'season_number');

        return DB::query()
            ->fromSub($perSeason, 's')
            ->select('s.tmdb_series_id')
            ->selectRaw('AVG(s.season_avg) as score, SUM(s.cnt) as review_count, COUNT(*) as season_count')
            // any review row will do for the display name and poster
            ->selectRaw('(SELECT series_name FROM series_reviews r WHERE r.tmdb_series_id = s.tmdb_series_id LIMIT 1) as series_name')
            ->selectRaw('(SELECT poster_path FROM series_reviews r WHERE r.tmdb_series_id = s.tmdb_series_id LIMIT 1) as poster_path')
            ->groupBy('s.tmdb_series_id')
            ->orderByDesc('score')
            ->get();
    }
}
