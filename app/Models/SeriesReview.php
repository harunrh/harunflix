<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
