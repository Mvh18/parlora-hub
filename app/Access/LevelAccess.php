<?php

namespace App\Access;

use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only reader and writer of `level_unlocks`, the single source of truth
 * for which levels a learner may study.
 *
 * Granting is idempotent: a level that is already unlocked keeps the row and
 * the source it was first reached with. The unlocked level ids of each
 * learner are read once and remembered; the service is bound as `scoped`, so
 * the memo lives for one request (or one job) and every write clears it.
 */
final class LevelAccess
{
    /** @var array<int, list<int>> user id → unlocked level ids */
    private array $unlocked = [];

    /** Unlock a level for a learner. A level already unlocked keeps its first source. */
    public function grant(User $user, Level $level, UnlockSource $source): void
    {
        LevelUnlock::query()->insertOrIgnore([
            'user_id' => $user->id,
            'level_id' => $level->id,
            'source' => $source->value,
            'created_at' => now(),
        ]);

        unset($this->unlocked[$user->id]);
    }

    /**
     * Remove a level unlocked by hand. Unlocks with any other source are
     * earned or the default, and are never removed: false when nothing was
     * deleted.
     */
    public function revokeManual(User $user, Level $level): bool
    {
        $deleted = LevelUnlock::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($level)
            ->where('source', UnlockSource::Manual->value)
            ->delete();

        unset($this->unlocked[$user->id]);

        return $deleted > 0;
    }

    /** Whether the learner may study the level: it is unlocked and not archived. */
    public function isUnlocked(User $user, Level $level): bool
    {
        return ! $level->isArchived() && in_array($level->id, $this->unlockedLevelIds($user), true);
    }

    /** How the learner first reached the level, or null when it is not unlocked. */
    public function sourceOf(User $user, Level $level): ?UnlockSource
    {
        return LevelUnlock::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($level)
            ->first(['source'])
            ?->source;
    }

    /**
     * Ids of every level unlocked for the learner, archived ones included
     * (callers that list levels already keep to active ones). One query per
     * learner and request.
     *
     * @return list<int>
     */
    public function unlockedLevelIds(User $user): array
    {
        return $this->unlocked[$user->id] ??= array_values(LevelUnlock::query()
            ->whereBelongsTo($user)
            ->orderBy('level_id')
            ->pluck('level_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /** Unlock the first active level of the course for the learner. No level, no grant. */
    public function grantInitial(User $user): void
    {
        $first = $this->firstLevel();

        if ($first !== null) {
            $this->grant($user, $first, UnlockSource::Initial);
        }
    }

    /**
     * Unlock the first active level for every account, in one statement. Run
     * after an import, which may create the first level or change which one
     * it is.
     */
    public function grantInitialToAll(): void
    {
        $first = $this->firstLevel();

        if ($first === null) {
            return;
        }

        DB::table('level_unlocks')->insertOrIgnoreUsing(
            ['user_id', 'level_id', 'source', 'created_at'],
            DB::table('users')->selectRaw('id, ?::bigint, ?, ?::timestamp', [
                $first->id,
                UnlockSource::Initial->value,
                now()->toDateTimeString(),
            ]),
        );

        $this->unlocked = [];
    }

    private function firstLevel(): ?Level
    {
        return Level::query()->active()->orderBy('position')->first();
    }
}
