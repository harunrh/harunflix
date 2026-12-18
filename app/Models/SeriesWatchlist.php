<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// a TV series on a user's watchlist
class SeriesWatchlist extends Model
{
    protected $table = 'series_watchlist';

    protected $fillable = [
        'user_id',
        'tmdb_series_id',
        'series_name',
        'poster_path',
    ];
}
