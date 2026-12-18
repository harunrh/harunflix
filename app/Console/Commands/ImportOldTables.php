<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time migration command for the live server.
 *
 * Copies users, reviews, watchlist and watched movies from the OLD Harunflix
 * tables (renamed to old_users, old_reviews, old_watchlist, old_watched_movies
 * inside the same database) into the new Laravel tables.
 *
 * Safety guarantees:
 *  - The old_ tables are only read, never modified.
 *  - Original user_id values are kept, so old links like profile.php?id=X map
 *    straight to the same user, and every review stays with its author.
 *  - Old passwords are already bcrypt hashes, which Laravel accepts, so they
 *    are copied as-is and users can log in with their existing password.
 *  - Rows that already exist are skipped, so the command can be re-run.
 *  - All work runs inside a transaction; --dry-run rolls everything back.
 */
class ImportOldTables extends Command
{
    protected $signature = 'harunflix:import-old-tables
        {--dry-run : Report what would be imported; write nothing to the database}';

    protected $description = 'Import users, reviews, watchlist and watched movies from the old_ tables into the Laravel tables (safe, idempotent).';

    public function handle(): int
    {
        foreach (['old_users', 'old_reviews'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->error("Table {$table} not found. Rename the old tables to old_<name> first.");
                return self::FAILURE;
            }
        }

        $dryRun = (bool) $this->option('dry-run');
        $counts = [];

        DB::beginTransaction();
        try {
            $counts['users']          = $this->importUsers();
            $counts['reviews']        = $this->importReviews();
            $counts['watchlist']      = $this->importMovieList('old_watchlist', 'watchlist');
            $counts['watched_movies'] = $this->importMovieList('old_watched_movies', 'watched_movies');

            if ($dryRun) {
                DB::rollBack();
                $this->warn('DRY RUN: rolled back — nothing was written.');
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Import aborted, all changes rolled back: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->table(
            ['Table', 'Old rows', 'Imported', 'Skipped (already existed)'],
            collect($counts)->map(fn ($c, $t) => [$t, $c['old'], $c['imported'], $c['skipped']])->values()->all()
        );

        $this->info($dryRun ? 'Dry run complete.' : 'Import complete.');
        return self::SUCCESS;
    }

    private function importUsers(): array
    {
        $old = DB::table('old_users')->orderBy('user_id')->get();
        $imported = 0;

        foreach ($old as $row) {
            $exists = DB::table('users')
                ->where('user_id', $row->user_id)
                ->orWhere('email', $row->email)
                ->orWhere('username', $row->username)
                ->exists();
            if ($exists) {
                continue;
            }

            // insert directly (not through the model) so the existing bcrypt
            // hash and the original user_id and dates are stored untouched
            DB::table('users')->insert([
                'user_id'         => $row->user_id,
                'username'        => $this->decode($row->username),
                'email'           => $row->email,
                'password'        => $row->password,
                'profile_picture' => $row->profile_picture ?: null,
                'created_at'      => $row->created_at ?? now(),
                'updated_at'      => $row->created_at ?? now(),
            ]);
            $imported++;
        }

        return ['old' => $old->count(), 'imported' => $imported, 'skipped' => $old->count() - $imported];
    }

    private function importReviews(): array
    {
        $old = DB::table('old_reviews')->orderBy('review_id')->get();
        $imported = 0;

        foreach ($old as $row) {
            // one review per user per movie, and only for users that exist
            $exists = DB::table('reviews')
                ->where('user_id', $row->user_id)
                ->where('movie_id', $row->movie_id)
                ->exists();
            $userExists = DB::table('users')->where('user_id', $row->user_id)->exists();
            if ($exists || !$userExists) {
                continue;
            }

            $text = $row->review_text;
            $text = ($text === null || trim($text) === '') ? null : $this->decode($text);

            DB::table('reviews')->insert([
                'user_id'      => $row->user_id,
                'movie_id'     => $row->movie_id,
                'movie_title'  => $this->decode($row->movie_title),
                'poster_path'  => null,
                'release_year' => null,
                'rating'       => $row->rating,
                'review_text'  => $text,
                'created_at'   => $row->created_at ?? now(),
                'updated_at'   => $row->created_at ?? now(),
            ]);
            $imported++;
        }

        return ['old' => $old->count(), 'imported' => $imported, 'skipped' => $old->count() - $imported];
    }

    /** Copy old_watchlist / old_watched_movies rows into their Laravel table. */
    private function importMovieList(string $from, string $to): array
    {
        if (!Schema::hasTable($from)) {
            return ['old' => 0, 'imported' => 0, 'skipped' => 0];
        }

        $old = DB::table($from)->get();
        $imported = 0;

        foreach ($old as $row) {
            $exists = DB::table($to)
                ->where('user_id', $row->user_id)
                ->where('movie_id', $row->movie_id)
                ->exists();
            $userExists = DB::table('users')->where('user_id', $row->user_id)->exists();
            if ($exists || !$userExists) {
                continue;
            }

            $data = [
                'user_id'     => $row->user_id,
                'movie_id'    => $row->movie_id,
                'movie_title' => $this->decode($row->movie_title),
                'added_date'  => $row->added_date ?? now(),
                'created_at'  => $row->added_date ?? now(),
                'updated_at'  => $row->added_date ?? now(),
            ];
            if ($to === 'watched_movies') {
                $data['watched_date'] = $row->watched_date ?? null;
                $data['runtime']      = $row->runtime ?? null;
            }

            DB::table($to)->insert($data);
            $imported++;
        }

        return ['old' => $old->count(), 'imported' => $imported, 'skipped' => $old->count() - $imported];
    }

    /** Decode HTML entities the old app stored (e.g. &#039; &quot; &amp;). */
    private function decode(string $value): string
    {
        return trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
