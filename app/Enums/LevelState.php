<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * How far a learner has got through a level's lessons. `Completed` means
 * every lesson is done, not that the level exam was passed (Phase 4).
 */
enum LevelState: string
{
    use HasValues;

    case ComingSoon = 'coming_soon';
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
