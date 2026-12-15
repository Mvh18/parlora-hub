<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Why a learner may or may not take a level exam now. `Ready` is the only
 * reason that allows it; the others are listed in the order they are checked.
 */
enum ExamBlockReason: string
{
    use HasValues;

    /** The exam is archived or is not a level exam. */
    case Unavailable = 'unavailable';

    /** The exam's level is not unlocked for the learner. */
    case LevelLocked = 'level_locked';

    /** Some active lessons of the level are not completed. */
    case LessonsPending = 'lessons_pending';

    /** The level's practice accuracy is below the required figure. */
    case AccuracyLow = 'accuracy_low';

    /** Every attempt allowed by `max_attempts` is used. */
    case AttemptsExhausted = 'attempts_exhausted';

    /** The cooldown after a failed attempt has not ended. */
    case CoolingDown = 'cooling_down';

    /** The learner may take the exam. */
    case Ready = 'ready';
}
