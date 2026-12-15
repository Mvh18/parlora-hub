<?php

namespace App\Access;

use App\Enums\ExamBlockReason;
use App\Enums\ExamKind;
use App\Models\Exam;
use App\Models\Level;
use App\Models\User;
use App\Study\LevelSummary;
use App\Study\PracticeProgress;
use App\Study\StudyProgress;
use Carbon\CarbonImmutable;

/**
 * Whether a learner may take a level exam now. The checks run in a fixed
 * order and the first that fails gives the reason:
 *
 * 1. the exam is an active level exam (`unavailable`);
 * 2. its level is unlocked (`level_locked`);
 * 3. every active lesson of the level is completed (`lessons_pending`);
 * 4. the level's practice accuracy is at least 80 % (`accuracy_low`); a level
 *    with nothing auto-graded passes;
 * 5. attempts are left under `max_attempts` (`attempts_exhausted`);
 * 6. the cooldown after the last failed attempt is over (`cooling_down`).
 *
 * No side effects. Progress is read only through StudyProgress,
 * PracticeProgress, LevelAccess and ExamHistory: the 80 % figure is
 * PracticeProgress's, never recomputed here.
 */
final class ExamEligibility
{
    /** The course rule for opening a level exam, in percent. */
    public const REQUIRED_ACCURACY = 80;

    public function __construct(
        private readonly LevelAccess $access,
        private readonly ExamHistory $history,
    ) {}

    public function for(User $user, Exam $exam, ?CarbonImmutable $now = null): ExamVerdict
    {
        $level = $exam->level;

        if ($exam->isArchived() || $exam->kind !== ExamKind::Level || ! $level instanceof Level) {
            return ExamVerdict::blocked(ExamBlockReason::Unavailable);
        }

        if (! $this->access->isUnlocked($user, $level)) {
            return ExamVerdict::blocked(ExamBlockReason::LevelLocked);
        }

        $remaining = $this->remainingLessons($user, $level);

        if ($remaining > 0) {
            return ExamVerdict::lessonsPending($remaining);
        }

        $accuracy = (new PracticeProgress($user))->levelAccuracy($level)->percentage;

        if ($accuracy !== null && $accuracy < self::REQUIRED_ACCURACY) {
            return ExamVerdict::accuracyLow($accuracy);
        }

        $history = $this->history->for($user, $exam);

        if ($exam->max_attempts !== null && $history->attemptsUsed >= $exam->max_attempts) {
            return ExamVerdict::blocked(ExamBlockReason::AttemptsExhausted);
        }

        if ($history->lastFailedAt !== null && $exam->cooldown_hours > 0) {
            $availableAt = $history->lastFailedAt->addHours($exam->cooldown_hours);

            if ($availableAt->isAfter($now ?? CarbonImmutable::now())) {
                return ExamVerdict::coolingDown($availableAt);
            }
        }

        return ExamVerdict::ready();
    }

    /** Active lessons of the level the learner has not completed. */
    private function remainingLessons(User $user, Level $level): int
    {
        $summary = (new StudyProgress($user))->levelSummaries()
            ->first(fn (LevelSummary $summary): bool => $summary->level->id === $level->id);

        return $summary === null ? 0 : $summary->total - $summary->completed;
    }
}
