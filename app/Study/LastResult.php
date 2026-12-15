<?php

namespace App\Study;

use App\Enums\AttemptStatus;

/**
 * The learner's latest attempt at one exercise, reduced to what a page may
 * show before the learner answers again: never the answer, the per-item
 * breakdown or anything derived from the solution.
 *
 * The attempt id is only kept while the attempt awaits self-assessment, so
 * the player can resume the rubric step.
 */
final readonly class LastResult
{
    public function __construct(
        public AttemptStatus $status,
        public ?int $score,
        public ?bool $isCorrect,
        public ?int $attemptId,
    ) {}

    /** @return array{status: string, score: int|null, isCorrect: bool|null, attemptId?: int} */
    public function toArray(): array
    {
        $result = [
            'status' => $this->status->value,
            'score' => $this->score,
            'isCorrect' => $this->isCorrect,
        ];

        if ($this->status === AttemptStatus::AwaitingSelfAssessment && $this->attemptId !== null) {
            $result['attemptId'] = $this->attemptId;
        }

        return $result;
    }
}
