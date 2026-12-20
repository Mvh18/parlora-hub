<?php

namespace App\Policies;

use App\Access\LevelAccess;
use App\Models\Level;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Admin panel rules for Level rows (see ContentPolicy), plus the learner
 * ability `study`: the level is active and unlocked for the learner. Admins
 * get no bypass: when they study they are learners.
 */
class LevelPolicy extends ContentPolicy
{
    public function __construct(private readonly LevelAccess $access) {}

    public function study(User $user, Level $level): Response
    {
        return $this->access->isUnlocked($user, $level)
            ? Response::allow()
            : Response::deny(trans('levels.locked'));
    }
}
