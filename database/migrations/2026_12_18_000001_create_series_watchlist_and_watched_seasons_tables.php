<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Series a user wants to watch, and the individual seasons they have
     * watched. Kept separate from the movie watchlist / watched_movies tables.
     */
    public function up(): void
    {
        Schema::create('series_watchlist', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->integer('tmdb_series_id');
            $table->string('series_name');
            $table->string('poster_path')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tmdb_series_id']);
        });

        Schema::create('watched_seasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->integer('tmdb_series_id');
            $table->string('series_name');
            $table->string('poster_path')->nullable();
            $table->integer('season_number');
            $table->string('season_name')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tmdb_series_id', 'season_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watched_seasons');
        Schema::dropIfExists('series_watchlist');
    }
};
