<?php

namespace App\Study;

use App\Enums\LevelState;
use App\Models\Level;

/**
 * One level as a learner sees it on Home and in the Lessons index: how many
 * lessons it has, how many they completed and where that leaves them.
 */
final readonly class LevelSummary
{
    /**
     * @param  int|null  $percentage  Completed share rounded down; null while the level is coming soon.
     */
    public function __construct(
        public Level $level,
        public int $total,
        public int $completed,
        public ?int $percentage,
        public LevelState $state,
    ) {}
}
