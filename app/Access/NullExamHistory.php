<?php

namespace App\Access;

use App\Models\Exam;
use App\Models\User;

/** No exam can be attempted yet, so nobody has attempts. */
final class NullExamHistory implements ExamHistory
{
    public function for(User $user, Exam $exam): ExamHistorySummary
    {
        return ExamHistorySummary::none();
    }
}
