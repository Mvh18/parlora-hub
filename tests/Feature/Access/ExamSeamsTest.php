<?php

use App\Access\ExamHistory;
use App\Access\ExamResults;
use App\Enums\CefrLevel;
use App\Models\Exam;
use App\Models\Level;
use App\Models\User;

/*
 * Until the level exams work adds `exam_attempts`, the seams are bound to null
 * implementations that report no history and no passed levels.
 */

test('the default bindings report no attempts and no passed levels', function () {
    $level = Level::factory()->code(CefrLevel::A1)->create();
    $exam = Exam::factory()->forLevel($level)->create();
    $learner = User::factory()->create();

    $summary = app(ExamHistory::class)->for($learner, $exam);

    expect($summary->attemptsUsed)->toBe(0)
        ->and($summary->lastFailedAt)->toBeNull()
        ->and($summary->hasOpenAttempt)->toBeFalse()
        ->and(app(ExamResults::class)->bestPassingScores($learner))->toBe([]);
});
