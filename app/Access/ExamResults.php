<?php

namespace App\Access;

use App\Models\User;

/**
 * Which levels a learner has passed, for "Passed with N%". `add-level-exams`
 * implements it on top of `exam_attempts`; until then {@see NullExamResults}
 * reports none.
 */
interface ExamResults
{
    /**
     * The best passing score (0–100) per passed level, keyed by level id. A
     * retake can never hide a pass.
     *
     * @return array<int, int>
     */
    public function bestPassingScores(User $user): array;
}
