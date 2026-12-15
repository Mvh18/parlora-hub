<?php

namespace App\Access;

use Carbon\CarbonImmutable;

/**
 * What the eligibility rules need to know about a learner's attempts at one
 * exam: how many count against `max_attempts`, when the last failed one ended
 * (for the cooldown) and whether one is still open.
 */
final readonly class ExamHistorySummary
{
    public function __construct(
        public int $attemptsUsed = 0,
        public ?CarbonImmutable $lastFailedAt = null,
        public bool $hasOpenAttempt = false,
    ) {}

    /** A learner who never started the exam. */
    public static function none(): self
    {
        return new self;
    }
}
