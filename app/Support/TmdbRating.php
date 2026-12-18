<?php

namespace App\Support;

/**
 * Formats a TMDB rating for the rating badges. Brand new movies and series have
 * no votes yet, and TMDB reports their average as 0, which looks like a
 * terrible score - so those show "New" instead.
 */
class TmdbRating
{
    public static function hasVotes(array $item): bool
    {
        if (isset($item['vote_count'])) {
            return $item['vote_count'] > 0;
        }

        return ($item['vote_average'] ?? 0) > 0;
    }

    public static function format(array $item): string
    {
        return self::hasVotes($item) ? number_format($item['vote_average'], 1) : 'New';
    }
}
