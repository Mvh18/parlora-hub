<?php

namespace App\Access;

use App\Enums\ExamBlockReason;
use Carbon\CarbonImmutable;

/**
 * Whether a learner may take a level exam now, with the one reason that
 * decided it and its detail: `remaining` lessons for `lessons_pending`, the
 * `accuracy` for `accuracy_low` and `availableAt` for `cooling_down`.
 */
final readonly class ExamVerdict
{
    public bool $allowed;

    private function __construct(
        public ExamBlockReason $reason,
        public ?int $remaining = null,
        public ?int $accuracy = null,
        public ?CarbonImmutable $availableAt = null,
    ) {
        $this->allowed = $reason === ExamBlockReason::Ready;
    }

    public static function ready(): self
    {
        return new self(ExamBlockReason::Ready);
    }

    public static function blocked(ExamBlockReason $reason): self
    {
        return new self($reason);
    }

    public static function lessonsPending(int $remaining): self
    {
        return new self(ExamBlockReason::LessonsPending, remaining: $remaining);
    }

    public static function accuracyLow(int $accuracy): self
    {
        return new self(ExamBlockReason::AccuracyLow, accuracy: $accuracy);
    }

    public static function coolingDown(CarbonImmutable $availableAt): self
    {
        return new self(ExamBlockReason::CoolingDown, availableAt: $availableAt);
    }
}
