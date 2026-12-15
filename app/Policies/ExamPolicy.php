<?php

namespace App\Policies;

use App\Access\ExamEligibility;
use App\Models\Exam;
use App\Models\User;

/**
 * Admin panel rules for Exam rows (see ContentPolicy), plus the learner
 * ability `take`, which follows the exam eligibility rules. Admins get no
 * bypass: when they take an exam they are learners.
 */
class ExamPolicy extends ContentPolicy
{
    public function __construct(private readonly ExamEligibility $eligibility) {}

    public function take(User $user, Exam $exam): bool
    {
        return $this->eligibility->for($user, $exam)->allowed;
    }
}
