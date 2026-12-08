<?php

namespace App\Grading;

use App\Enums\AttemptStatus;
use InvalidArgumentException;

/**
 * What a grader decided about one answer.
 *
 * `isCorrect` is true exactly when `score` is 100: partial credit is never
 * "correct". A self-assessed answer has neither, and a status that says the
 * learner still has to score it.
 */
final readonly class GradeResult
{
    /**
     * @param  list<array{id: string, correct: bool, expected: string|null}>  $items  one entry per thing that was marked
     * @param  array<string, mixed>  $expected  the canonical answer, in the shape of the answer class
     */
    private function __construct(
        public ?int $score,
        public ?bool $isCorrect,
        public AttemptStatus $status,
        public array $items,
        public array $expected,
    ) {}

    /**
     * @param  list<array{id: string, correct: bool, expected: string|null}>  $items
     * @param  array<string, mixed>  $expected
     */
    public static function graded(int $score, array $items, array $expected): self
    {
        if ($score < 0 || $score > 100) {
            throw new InvalidArgumentException("A score must be between 0 and 100, [{$score}] given.");
        }

        return new self($score, $score === 100, AttemptStatus::Graded, $items, $expected);
    }

    /**
     * @param  array<string, mixed>  $expected  what the learner compares their answer with: the rubric and the model answer
     */
    public static function awaitingSelfAssessment(array $expected): self
    {
        return new self(null, null, AttemptStatus::AwaitingSelfAssessment, [], $expected);
    }
}
