<?php

namespace App\Console\Commands;

use App\Services\TmdbService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fills in missing poster paths for reviews, watchlist and watched movies.
 *
 * Rows imported from the old site have no poster_path, so profile pages show
 * a grey placeholder. This collects every movie id with a missing poster
 * across the three tables, asks TMDB about each movie only once, and writes
 * the poster (and the release year for reviews) back to every matching row.
 * Rows that already have a poster are never touched, so it is safe to re-run.
 */
class BackfillPosters extends Command
{
    protected $signature = 'harunflix:backfill-posters
        {--dry-run : Report what would be updated; write nothing to the database}';

    protected $description = 'Fill missing poster paths for reviews, watchlist and watched movies from TMDB (one request per movie).';

    private const TABLES = ['reviews', 'watchlist', 'watched_movies'];

    public function handle(TmdbService $tmdb): int
    {
        $dryRun = (bool) $this->option('dry-run');

        // every distinct movie id that is missing a poster in any table
        $movieIds = collect(self::TABLES)
            ->flatMap(fn ($table) => DB::table($table)
                ->where(fn ($q) => $q->whereNull('poster_path')->orWhere('poster_path', ''))
                ->pluck('movie_id'))
            ->unique()
            ->values();

        if ($movieIds->isEmpty()) {
            $this->info('No rows are missing a poster.');
            return self::SUCCESS;
        }

        $this->info("Fetching {$movieIds->count()} movies from TMDB (once each)...");

        $updated  = array_fill_keys(self::TABLES, 0);
        $notFound = [];

        $this->withProgressBar($movieIds, function ($movieId) use ($tmdb, $dryRun, &$updated, &$notFound) {
            $movie = $tmdb->getMovieDetails($movieId);
            $poster = $movie['poster_path'] ?? null;

            if (!$poster) {
                $notFound[] = $movieId;
                return;
            }

            foreach (self::TABLES as $table) {
                $query = DB::table($table)
                    ->where('movie_id', $movieId)
                    ->where(fn ($q) => $q->whereNull('poster_path')->orWhere('poster_path', ''));

                if ($dryRun) {
                    $updated[$table] += $query->count();
                    continue;
                }

                $updated[$table] += $query->update(['poster_path' => $poster]);
            }

            // reviews also show the release year next to the title
            $year = substr($movie['release_date'] ?? '', 0, 4);
            if (!$dryRun && $year !== '') {
                DB::table('reviews')
                    ->where('movie_id', $movieId)
                    ->where(fn ($q) => $q->whereNull('release_year')->orWhere('release_year', ''))
                    ->update(['release_year' => $year]);
            }
        });

        $this->newLine(2);
        $this->table(
            ['Table', $dryRun ? 'Would update' : 'Updated'],
            collect($updated)->map(fn ($n, $t) => [$t, $n])->values()->all()
        );

        if ($notFound) {
            $this->warn('No poster found on TMDB for movie ids: ' . implode(', ', $notFound));
        }

        $this->info($dryRun ? 'Dry run complete.' : 'Backfill complete.');
        return self::SUCCESS;
    }
}
