<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
