<?php

namespace App\Access;

use App\Models\User;

/** No exam can be taken yet, so no level is passed. */
final class NullExamResults implements ExamResults
{
    public function bestPassingScores(User $user): array
    {
        return [];
    }
}
