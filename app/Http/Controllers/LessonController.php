<?php

namespace App\Http\Controllers;

use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use App\Study\LevelSummary;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Lessons section: the course index and (next) the lesson page. Every
 * progress figure comes from StudyProgress; this class only shapes props.
 */
class LessonController extends Controller
{
    /**
     * Every level with lessons, its units and their lessons in course order,
     * with the learner's status per lesson. Levels without lessons follow as
     * "coming soon".
     */
    public function index(#[CurrentUser] User $user): Response
    {
        $progress = new StudyProgress($user);
        $statuses = $progress->lessonStatuses();
        $summaries = $progress->levelSummaries();
        $withLessons = $summaries->reject(fn (LevelSummary $summary) => $summary->state === LevelState::ComingSoon);
        $comingSoon = $summaries->filter(fn (LevelSummary $summary) => $summary->state === LevelState::ComingSoon);

        // The summaries already hold the active levels in order; load their
        // active units and lessons in two more queries.
        (new EloquentCollection($withLessons->map(fn (LevelSummary $summary) => $summary->level)->all()))
            ->load(['units' => fn (HasMany $units) => $units->active()->with([
                'lessons' => fn (HasMany $lessons) => $lessons->active(),
            ])]);

        return Inertia::render('lessons/index', [
            'levels' => $withLessons->map(fn (LevelSummary $summary) => [
                'key' => $summary->level->key,
                'code' => $summary->level->code->value,
                'title' => $summary->level->title,
                'percentage' => $summary->percentage,
                'state' => $summary->state->value,
                'units' => $summary->level->units
                    ->filter(fn (Unit $unit) => $unit->lessons->isNotEmpty())
                    ->map(fn (Unit $unit) => [
                        'key' => $unit->key,
                        'position' => $unit->position,
                        'title' => $unit->title,
                        'lessons' => $unit->lessons->map(fn (Lesson $lesson) => [
                            'key' => $lesson->key,
                            'type' => $lesson->type->value,
                            'title' => $lesson->title,
                            'status' => isset($statuses[$lesson->id]) ? $statuses[$lesson->id]->value : 'not_started',
                        ])->values()->all(),
                    ])->values()->all(),
            ])->values()->all(),
            'comingSoon' => $comingSoon->map(fn (LevelSummary $summary) => [
                'key' => $summary->level->key,
                'code' => $summary->level->code->value,
                'title' => $summary->level->title,
            ])->values()->all(),
            'continueUnit' => $progress->continueLesson()?->unit->key,
        ]);
    }
}
