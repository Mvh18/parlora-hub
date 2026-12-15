<?php

namespace App\Study;

/**
 * How many of a lesson's exercises the learner has answered: a progress
 * figure, not a grade.
 *
 * `total` counts the active exercises, except dictations without audio.
 * `answered` counts auto-graded exercises with any attempt and writing or
 * speaking ones the learner has scored; a pending self-assessment does not
 * count. Practice accuracy (Accuracy) stays a separate, auto-graded figure.
 */
final readonly class PracticeCount
{
    public function __construct(
        public int $answered,
        public int $total,
    ) {}

    /** @return array{answered: int, total: int} */
    public function toArray(): array
    {
        return ['answered' => $this->answered, 'total' => $this->total];
    }
}
