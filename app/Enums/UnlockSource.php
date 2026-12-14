<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Why a learner may study a level. Access never depends on the source: a row
 * in `level_unlocks` is enough. The source records how the level was first
 * reached.
 */
enum UnlockSource: string
{
    use HasValues;

    /** The first level of the course, granted to every account. */
    case Initial = 'initial';

    /** The previous level's exam was passed. */
    case Exam = 'exam';

    /** The placement exam freed the level. */
    case Placement = 'placement';

    /** Granted by hand with `php artisan hub:unlock-level`. */
    case Manual = 'manual';
}
