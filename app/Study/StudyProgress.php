<?php

namespace App\Study;

use App\Enums\LessonStatus;
use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;

/**
 * Where a learner is in the course. Home, the Lessons index and the lesson
 * page all read progress through this class, so the rules are the same on
 * every screen and are tested once.
 *
 * "In the course" always means active content: an archived lesson, unit or
 * level is invisible here, but its progress rows are kept so a restore
 * brings them back.
 */
final class StudyProgress
{
    public function __construct(private readonly User $user) {}

    /**
     * The lesson to offer under "Continue": the one opened most recently that
     * is not completed or, failing that, the first lesson not completed in
     * course order. Null when every lesson is completed (or there are none).
     * The lesson comes with its unit and level loaded.
     *
     * @param  list<int>|null  $levelIds  Only lessons of these levels, such as the unlocked ones; null for the whole course.
     */
    public function continueLesson(?array $levelIds = null): ?Lesson
    {
        $candidates = fn (): Builder => $this->courseOrder()
            ->when($levelIds !== null, fn (Builder $query) => $query->whereIn('levels.id', $levelIds));

        $lesson = $candidates()
            ->join('lesson_progress', 'lesson_progress.lesson_id', '=', 'lessons.id')
            ->where('lesson_progress.user_id', $this->user->id)
            ->where('lesson_progress.status', LessonStatus::InProgress->value)
            ->reorder('lesson_progress.last_viewed_at', 'desc')
            ->orderBy('levels.position')
            ->orderBy('units.position')
            ->orderBy('lessons.position')
            ->first();

        $lesson ??= $candidates()
            ->leftJoin('lesson_progress', function (JoinClause $join): void {
                $join->on('lesson_progress.lesson_id', '=', 'lessons.id')
                    ->where('lesson_progress.user_id', $this->user->id);
            })
            ->where(fn ($query) => $query
                ->whereNull('lesson_progress.id')
                ->orWhere('lesson_progress.status', '!=', LessonStatus::Completed->value))
            ->first();

        return $lesson?->loadMissing('unit.level');
    }

    /**
     * Every active level in course order, each with its lesson count,
     * completed count, percentage and state, from a single query.
     *
     * @return Collection<int, LevelSummary>
     */
    public function levelSummaries(): Collection
    {
        $completed = LessonStatus::Completed->value;

        return Level::query()
            ->active()
            ->select('levels.*')
            ->selectRaw('count(lessons.id) as lessons_total')
            ->selectRaw('count(lesson_progress.id) filter (where lesson_progress.status = ?) as lessons_completed', [$completed])
            ->selectRaw('count(lesson_progress.id) as lessons_opened')
            ->leftJoin('units', fn (JoinClause $join) => $join
                ->on('units.level_id', '=', 'levels.id')
                ->whereNull('units.archived_at'))
            ->leftJoin('lessons', fn (JoinClause $join) => $join
                ->on('lessons.unit_id', '=', 'units.id')
                ->whereNull('lessons.archived_at'))
            ->leftJoin('lesson_progress', fn (JoinClause $join) => $join
                ->on('lesson_progress.lesson_id', '=', 'lessons.id')
                ->where('lesson_progress.user_id', $this->user->id))
            ->groupBy('levels.id')
            ->orderBy('levels.position')
            ->get()
            ->map(fn (Level $level): LevelSummary => $this->summarise(
                $level,
                (int) $level->getAttribute('lessons_total'),
                (int) $level->getAttribute('lessons_completed'),
                (int) $level->getAttribute('lessons_opened'),
            ))
            ->values();
    }

    /**
     * The learner's status for every lesson they have opened, keyed by lesson
     * id. A lesson missing from the map has not been started.
     *
     * @return array<int, LessonStatus>
     */
    public function lessonStatuses(): array
    {
        return LessonProgress::query()
            ->where('user_id', $this->user->id)
            ->pluck('status', 'lesson_id')
            ->all();
    }

    /** The learner's status for one lesson, or null when they never opened it. */
    public function statusOf(Lesson $lesson): ?LessonStatus
    {
        $status = LessonProgress::query()
            ->where('user_id', $this->user->id)
            ->where('lesson_id', $lesson->id)
            ->value('status');

        return $status instanceof LessonStatus ? $status : null;
    }

    /**
     * The active lessons right before and after this one in its level, in
     * course order (unit position, then lesson position), crossing unit
     * boundaries. Either side is null at the edge of the level.
     *
     * @return array{previous: ?Lesson, next: ?Lesson}
     */
    public function neighbours(Lesson $lesson): array
    {
        $lessons = $this->courseOrder()
            ->where('units.level_id', $lesson->unit->level_id)
            ->get(['lessons.id', 'lessons.key', 'lessons.title'])
            ->values();

        $at = $lessons->search(fn (Lesson $candidate): bool => $candidate->id === $lesson->id);

        if ($at === false) {
            return ['previous' => null, 'next' => null];
        }

        return [
            'previous' => $at > 0 ? $lessons->get($at - 1) : null,
            'next' => $lessons->get($at + 1),
        ];
    }

    /**
     * The learner opened the lesson: remember it as in progress and touch
     * `last_viewed_at`. A completed lesson stays completed.
     */
    public function recordView(Lesson $lesson): void
    {
        $now = now();

        LessonProgress::query()->upsert([[
            'user_id' => $this->user->id,
            'lesson_id' => $lesson->id,
            'status' => LessonStatus::InProgress->value,
            'last_viewed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['user_id', 'lesson_id'], ['last_viewed_at', 'updated_at']);
    }

    /** The learner marked the lesson as complete. Completing twice keeps the first time. */
    public function complete(Lesson $lesson): void
    {
        $progress = LessonProgress::query()->firstOrNew([
            'user_id' => $this->user->id,
            'lesson_id' => $lesson->id,
        ]);

        if ($progress->status === LessonStatus::Completed) {
            return;
        }

        $now = now();

        $progress->fill([
            'status' => LessonStatus::Completed,
            'last_viewed_at' => $now,
            'completed_at' => $now,
        ])->save();
    }

    /** Back to in progress. A lesson that was never completed is left alone. */
    public function undo(Lesson $lesson): void
    {
        LessonProgress::query()
            ->where('user_id', $this->user->id)
            ->where('lesson_id', $lesson->id)
            ->where('status', LessonStatus::Completed->value)
            ->update([
                'status' => LessonStatus::InProgress->value,
                'completed_at' => null,
            ]);
    }

    /**
     * Active lessons of active units of active levels, in course order.
     *
     * @return Builder<Lesson>
     */
    private function courseOrder(): Builder
    {
        return Lesson::query()
            ->select('lessons.*')
            ->join('units', 'units.id', '=', 'lessons.unit_id')
            ->join('levels', 'levels.id', '=', 'units.level_id')
            ->whereNull('lessons.archived_at')
            ->whereNull('units.archived_at')
            ->whereNull('levels.archived_at')
            ->orderBy('levels.position')
            ->orderBy('units.position')
            ->orderBy('lessons.position');
    }

    private function summarise(Level $level, int $total, int $completed, int $opened): LevelSummary
    {
        if ($total === 0) {
            return new LevelSummary($level, 0, 0, null, LevelState::ComingSoon);
        }

        $state = match (true) {
            $completed === $total => LevelState::Completed,
            $opened > 0 => LevelState::InProgress,
            default => LevelState::NotStarted,
        };

        return new LevelSummary($level, $total, $completed, intdiv($completed * 100, $total), $state);
    }
}
