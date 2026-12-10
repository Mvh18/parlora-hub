<?php

namespace App\Study;

/**
 * How well a learner is doing on the auto-graded practice of a level or lesson.
 *
 * `total` counts the exercises that can be graded, `answered` those with at
 * least one attempt and `correct` those whose latest attempt is right. An
 * unanswered exercise therefore counts as wrong. `percentage` is floored, so
 * 100 means every exercise is right, and it is null when there is nothing to
 * grade.
 */
final readonly class Accuracy
{
    public ?int $percentage;

    public function __construct(
        public int $answered,
        public int $correct,
        public int $total,
    ) {
        $this->percentage = $total > 0 ? intdiv($correct * 100, $total) : null;
    }
}
