<?php

namespace App\Grading;

/**
 * The one way a share of right items becomes a score.
 *
 * The score is rounded down, never to the nearest: 100 means everything is
 * right, and 99 is the most a learner can have with something still wrong.
 */
final class Score
{
    /** floor(100 × part / whole), in integers so no float rounding can reach 100. */
    public static function share(int $part, int $whole): int
    {
        if ($whole <= 0) {
            return 0;
        }

        return intdiv(100 * max(0, min($part, $whole)), $whole);
    }
}
