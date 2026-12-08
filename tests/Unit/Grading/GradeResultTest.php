<?php

use App\Enums\AttemptStatus;
use App\Grading\GradeResult;

test('a graded result is correct exactly when the score is 100', function (int $score, bool $correct) {
    $result = GradeResult::graded($score, items: [], expected: ['text' => 'x']);

    expect($result->score)->toBe($score)
        ->and($result->isCorrect)->toBe($correct)
        ->and($result->status)->toBe(AttemptStatus::Graded);
})->with([[0, false], [1, false], [99, false], [100, true]]);

test('a score outside 0 to 100 is refused', function (int $score) {
    expect(fn () => GradeResult::graded($score, [], []))->toThrow(InvalidArgumentException::class);
})->with([-1, 101, 1000]);

test('a result waiting for self-assessment has no score and no verdict', function () {
    $result = GradeResult::awaitingSelfAssessment(['model_answer' => 'x']);

    expect($result->score)->toBeNull()
        ->and($result->isCorrect)->toBeNull()
        ->and($result->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
        ->and($result->items)->toBe([])
        ->and($result->expected)->toBe(['model_answer' => 'x']);
});
