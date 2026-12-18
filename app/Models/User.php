<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';
    protected $fillable = [
    'username',
    'email',
    'password',
    'profile_picture',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'user_id', 'user_id');
    }

    public function seriesReviews()
    {
        return $this->hasMany(SeriesReview::class, 'user_id', 'user_id');
    }

    public function seriesWatchlist()
    {
        return $this->hasMany(SeriesWatchlist::class, 'user_id', 'user_id');
    }

    public function watchedSeasons()
    {
        return $this->hasMany(WatchedSeason::class, 'user_id', 'user_id');
    }

    public function watchlist()
    {
        return $this->hasMany(Watchlist::class, 'user_id', 'user_id');
    }

    public function watchedMovies()
    {
        return $this->hasMany(WatchedMovie::class, 'user_id', 'user_id');
    }
}
