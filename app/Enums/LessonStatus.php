<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Where a learner stands with a lesson they have opened. A lesson never
 * opened has no row at all.
 */
enum LessonStatus: string
{
    use HasValues;

    case InProgress = 'in_progress';
    case Completed = 'completed';
}
