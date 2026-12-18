<?php

namespace App\Console\Commands;

use App\Models\Review;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One-time migration command.
 *
 * Imports the movie reviews/ratings from the OLD Harunflix website
 * (a phpMyAdmin SQL dump placed in database/imports/) into the NEW Laravel
 * `reviews` table.
 *
 * Safety guarantees:
 *  - The old SQL file is NEVER executed against the Laravel database. It is
 *    parsed in PHP and rows are inserted one-by-one through Eloquent.
 *  - No table structure is touched.
 *  - A review is skipped if one already exists for (user_id, movie_id), so the
 *    command can be run repeatedly without creating duplicates.
 *  - All work runs inside a transaction; --dry-run rolls everything back.
 *  - Old passwords are only carried over as their existing bcrypt hash (which
 *    Laravel supports natively) and never re-hashed.
 */
class ImportOldReviews extends Command
{
    protected $signature = 'harunflix:import-old-reviews
        {--user= : Existing Laravel user_id that will own every imported review}
        {--create-owner : Recreate/reuse the original "harunr" account from the SQL dump and assign the reviews to it}
        {--file= : Path to the old .sql dump (defaults to OLD_REVIEWS_DUMP, then the first .sql in database/imports/)}
        {--dry-run : Parse and report only; write nothing to the database}';

    protected $description = 'Import old Harunflix movie reviews/ratings from an SQL dump into the Laravel reviews table (safe, idempotent).';

    public function handle(): int
    {
        $path = $this->resolveFile();
        if (!$path) {
            $this->error('No SQL dump found. Pass --file=path/to/dump.sql or place one in database/imports/.');
            return self::FAILURE;
        }
        $this->info("Reading: {$path}");
        $sql = file_get_contents($path);

        // --- parse the old data (no SQL executed) -----------------------------
        $reviewRows = $this->parseTable($sql, 'reviews');
        if (empty($reviewRows)) {
            $this->error('Could not find any rows in the `reviews` table of the dump.');
            return self::FAILURE;
        }
        $this->info('Parsed ' . count($reviewRows) . ' review rows from the dump.');

        // --- decide who owns the imported reviews -----------------------------
        $ownerId = $this->resolveOwner($sql);
        if ($ownerId === null) {
            return self::FAILURE;
        }
        $owner = User::find($ownerId);
        $this->info("Imported reviews will be owned by user_id={$ownerId} ({$owner->username}).");

        $dryRun = (bool) $this->option('dry-run');

        $imported = 0;
        $skipped  = 0;
        $skippedTitles = [];

        DB::beginTransaction();
        try {
            foreach ($reviewRows as $row) {
                $movieId = (int) ($row['movie_id'] ?? 0);
                if ($movieId <= 0) {
                    continue;
                }

                // dedupe: one review per user per movie
                $exists = Review::where('user_id', $ownerId)
                    ->where('movie_id', $movieId)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    $skippedTitles[] = $this->decode($row['movie_title'] ?? (string) $movieId);
                    continue;
                }

                $text = $row['review_text'] ?? null;
                $text = ($text === null || trim($text) === '') ? null : $this->decode($text);

                $createdAt = !empty($row['created_at'])
                    ? Carbon::parse($row['created_at'])
                    : now();

                $review = Review::make([
                    'user_id'      => $ownerId,
                    'movie_id'     => $movieId,
                    'movie_title'  => $this->decode($row['movie_title'] ?? ''),
                    'poster_path'  => null,
                    'release_year' => null,
                    'rating'       => (float) ($row['rating'] ?? 0),
                    'review_text'  => $text,
                ]);
                // preserve the original date; setting these makes them "dirty"
                // so Eloquent will not overwrite them with the current time
                $review->created_at = $createdAt;
                $review->updated_at = $createdAt;
                $review->save();

                $imported++;
            }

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

        $this->newLine();
        $this->table(['Result', 'Count'], [
            ['Parsed from dump', count($reviewRows)],
            ['Imported', $imported],
            ['Skipped (already existed)', $skipped],
        ]);

        if ($skipped > 0) {
            $this->line('Skipped (already in DB): ' . implode(', ', array_slice($skippedTitles, 0, 20))
                . (count($skippedTitles) > 20 ? ' …' : ''));
        }

        $this->info($dryRun ? 'Dry run complete.' : 'Import complete.');
        return self::SUCCESS;
    }

    /**
     * Work out which Laravel user_id should own the reviews, based on the
     * --create-owner / --user options.
     */
    private function resolveOwner(string $sql): ?int
    {
        if ($this->option('create-owner')) {
            $userRows = $this->parseTable($sql, 'users');

            // the reviews all belong to old user_id=1; grab that user's row
            $ownerRow = collect($userRows)->firstWhere('user_id', '1')
                ?? collect($userRows)->first();

            if (!$ownerRow) {
                $this->error('--create-owner was set but no users were found in the dump.');
                return null;
            }

            $username = $this->decode($ownerRow['username'] ?? 'harunr');
            $email    = $this->decode($ownerRow['email'] ?? 'harunr@example.com');

            // reuse an existing account if the username/email already exists
            $existing = User::where('email', $email)->orWhere('username', $username)->first();
            if ($existing) {
                $this->info("Owner account already exists (user_id={$existing->user_id}); reusing it.");
                return (int) $existing->user_id;
            }

            if ($this->option('dry-run')) {
                $this->warn("DRY RUN: would create owner account '{$username}' <{$email}>. Using a placeholder id for reporting.");
                // can't create in dry-run; bail so we don't need a real id
                $this->error('Re-run with --create-owner WITHOUT --dry-run to actually create the owner, or use --user=<id> for a dry run.');
                return null;
            }

            $user = new User();
            $user->username = $username;
            $user->email    = $email;
            // the User model casts `password` as "hashed"; assigning an already
            // bcrypt-hashed value is detected and stored as-is (NOT re-hashed)
            $user->password = $ownerRow['password'] ?? bcrypt(str()->random(32));
            $user->save();

            $this->info("Created owner account '{$username}' <{$email}> (user_id={$user->user_id}).");
            return (int) $user->user_id;
        }

        $userOption = $this->option('user');
        if ($userOption !== null && $userOption !== '') {
            $user = User::find((int) $userOption);
            if (!$user) {
                $this->error("No Laravel user found with user_id={$userOption}. Create the account first, or use --create-owner.");
                return null;
            }
            return (int) $user->user_id;
        }

        $this->error('Specify who owns the reviews: use --create-owner (recreate the original "harunr" account) or --user=<existing user_id>.');
        return null;
    }

    private function resolveFile(): ?string
    {
        $file = $this->option('file');
        if ($file) {
            return is_file($file) ? $file : null;
        }
        // the dump's filename comes from OLD_REVIEWS_DUMP in .env (relative to
        // database/imports/, or an absolute path), so no database name lives in code
        $default = config('services.old_reviews.dump');
        if ($default) {
            $path = is_file($default) ? $default : database_path('imports/' . $default);
            if (is_file($path)) {
                return $path;
            }
        }
        $matches = glob(database_path('imports/*.sql'));
        return $matches[0] ?? null;
    }

    /** Decode HTML entities the old app stored (e.g. &#039; &quot; &amp;). */
    private function decode(string $value): string
    {
        return trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Parse the INSERT rows for a given table out of a phpMyAdmin dump into an
     * array of associative rows (column => value). The dump is only read, never
     * executed. Handles quoted strings, escaped quotes and NULLs.
     *
     * @return array<int, array<string, ?string>>
     */
    private function parseTable(string $sql, string $table): array
    {
        // capture the column list and the start of the VALUES block
        $pattern = '/INSERT\s+INTO\s+`' . preg_quote($table, '/') . '`\s*\(([^)]*)\)\s*VALUES\s*/i';
        if (!preg_match($pattern, $sql, $m, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $columns = array_map(
            fn ($c) => trim($c, " `\t\r\n"),
            explode(',', $m[1][0])
        );

        // values start right after the matched "... VALUES "
        $start = $m[0][1] + strlen($m[0][0]);
        $tuples = $this->tokenizeTuples($sql, $start);

        $rows = [];
        foreach ($tuples as $tuple) {
            if (count($tuple) !== count($columns)) {
                // column/value count mismatch — skip defensively
                continue;
            }
            $rows[] = array_combine($columns, $tuple);
        }

        return $rows;
    }

    /**
     * Walk the VALUES section starting at $start and return an array of tuples,
     * each an array of interpreted field values. Stops at the top-level ';'
     * that terminates the INSERT statement (so it won't bleed into the next one).
     *
     * @return array<int, array<int, ?string>>
     */
    private function tokenizeTuples(string $s, int $start): array
    {
        $rows = [];
        $len  = strlen($s);
        $i    = $start;

        while ($i < $len) {
            // skip whitespace / commas between tuples
            while ($i < $len && (ctype_space($s[$i]) || $s[$i] === ',')) {
                $i++;
            }
            // end of statement or no more tuples
            if ($i >= $len || $s[$i] === ';' || $s[$i] !== '(') {
                break;
            }
            $i++; // consume '('

            $fields   = [];
            $current  = '';
            $inString = false;

            while ($i < $len) {
                $ch = $s[$i];

                if ($inString) {
                    if ($ch === '\\' && $i + 1 < $len) {
                        $current .= $ch . $s[$i + 1]; // keep escape sequence intact
                        $i += 2;
                        continue;
                    }
                    if ($ch === "'") {
                        if ($i + 1 < $len && $s[$i + 1] === "'") { // doubled '' escape
                            $current .= "''";
                            $i += 2;
                            continue;
                        }
                        $current .= $ch;
                        $inString = false;
                        $i++;
                        continue;
                    }
                    $current .= $ch;
                    $i++;
                    continue;
                }

                // not in a string
                if ($ch === "'") {
                    $inString = true;
                    $current .= $ch;
                    $i++;
                    continue;
                }
                if ($ch === ',') {
                    $fields[] = $this->interpretValue($current);
                    $current = '';
                    $i++;
                    continue;
                }
                if ($ch === ')') {
                    $fields[] = $this->interpretValue($current);
                    $i++;
                    $rows[] = $fields;
                    break;
                }
                $current .= $ch;
                $i++;
            }
        }

        return $rows;
    }

    /** Turn a raw SQL field token into its PHP value (string / null). */
    private function interpretValue(string $raw): ?string
    {
        $raw = trim($raw);

        if ($raw === '' || strcasecmp($raw, 'NULL') === 0) {
            return $raw === '' ? null : null;
        }

        if (strlen($raw) >= 2 && $raw[0] === "'" && substr($raw, -1) === "'") {
            $inner = substr($raw, 1, -1);
            // unescape, protecting literal backslashes first
            $inner = str_replace('\\\\', "\x00", $inner);
            $inner = str_replace(
                ["''", "\\'", '\\"', '\\n', '\\r', '\\0', '\\t'],
                ["'", "'", '"', "\n", "\r", "\0", "\t"],
                $inner
            );
            $inner = str_replace("\x00", '\\', $inner);
            return $inner;
        }

        return $raw; // numeric / unquoted literal
    }
}
