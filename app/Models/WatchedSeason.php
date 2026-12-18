<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// one season of a TV series that a user has marked as watched
class WatchedSeason extends Model
{
    protected $fillable = [
        'user_id',
        'tmdb_series_id',
        'series_name',
        'poster_path',
        'season_number',
        'season_name',
    ];
}
