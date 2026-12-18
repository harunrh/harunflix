<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TV series / season reviews. Kept completely separate from the `reviews`
     * table (which is movies only). season_number = 0 means an overall series
     * review; 1, 2, 3... are per-season reviews.
     */
    public function up(): void
    {
        Schema::create('series_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->integer('tmdb_series_id');
            $table->string('series_name');
            $table->string('poster_path')->nullable();
            $table->string('first_air_year', 4)->nullable();
            $table->integer('season_number')->default(0); // 0 = overall series review
            $table->string('season_name')->nullable();
            $table->decimal('rating', 3, 1);
            $table->text('review_text')->nullable();
            $table->timestamps();

            // one review per user per series per season (0 = overall)
            $table->unique(['user_id', 'tmdb_series_id', 'season_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series_reviews');
    }
};
