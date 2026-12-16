<?php

namespace App\Access;

use App\Models\Exam;
use App\Models\User;

/**
 * A learner's attempts at one exam, as the eligibility rules need them.
 * `add-level-exams` implements it on top of `exam_attempts`; until then
 * {@see NullExamHistory} reports no attempts.
 */
interface ExamHistory
{
    public function for(User $user, Exam $exam): ExamHistorySummary;
}
