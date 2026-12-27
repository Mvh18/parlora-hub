<?php

namespace App\Http\Controllers;

use App\Access\LevelAccess;
use App\Enums\LessonStatus;
use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use App\Models\VocabularyItem;
use App\Study\LessonPassages;
use App\Study\LevelSummary;
use App\Study\PracticeCount;
use App\Study\PracticeProgress;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Lessons section: the course index and the lesson page. Every
 * progress figure comes from StudyProgress; this class only shapes props.
 */
class LessonController extends Controller
{
    /**
     * Every level with lessons, its units and their lessons in course order,
     * with the learner's status per lesson and whether the level is locked
     * for them (a locked level still lists its lessons, which the page shows
     * without links). Levels without lessons follow as "coming soon".
     */
    public function index(#[CurrentUser] User $user, LevelAccess $access): Response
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
                'locked' => ! $access->isUnlocked($user, $summary->level),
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

    /**
     * One lesson of a level the learner has unlocked: 403 otherwise, before
     * the visit is recorded.
     *
     * The props are an explicit list: no exercises, solutions or transcripts.
     */
    public function show(#[CurrentUser] User $user, Lesson $lesson): Response
    {
        $lesson->load('unit.level');
        $this->authorize('study', $lesson->unit->level);

        $progress = new StudyProgress($user);
        $progress->recordView($lesson);
        $neighbours = $progress->neighbours($lesson);

        return Inertia::render('lessons/show', [
            'lesson' => [
                'key' => $lesson->key,
                'type' => $lesson->type->value,
                'title' => $lesson->title,
                'theory' => array_filter(
                    $lesson->getTranslations('theory'),
                    fn (mixed $text): bool => is_string($text) && $text !== '',
                ),
                'vocabulary' => $this->vocabulary($lesson),
                'passages' => LessonPassages::of($lesson),
                'status' => ($progress->statusOf($lesson) ?? LessonStatus::InProgress)->value,
                'unit' => [
                    'key' => $lesson->unit->key,
                    'position' => $lesson->unit->position,
                    'title' => $lesson->unit->title,
                ],
                'level' => [
                    'key' => $lesson->unit->level->key,
                    'code' => $lesson->unit->level->code->value,
                    'title' => $lesson->unit->level->title,
                ],
            ],
            'theoryLocale' => $user->theory_locale,
            'previous' => $this->link($neighbours['previous']),
            'next' => $this->link($neighbours['next']),
            // Counts only: the lesson page never carries an exercise.
            'practice' => ((new PracticeProgress($user))->lessonProgress()[$lesson->id] ?? new PracticeCount(0, 0))->toArray(),
        ]);
    }

    /**
     * The lesson's active vocabulary in position order. The meaning comes in
     * every available locale; the page shows the theory locale and falls back
     * to English.
     *
     * @return array<int, array{key: string, term: string, kind: string, meaning: array<string>, example: string|null}>
     */
    private function vocabulary(Lesson $lesson): array
    {
        return $lesson->vocabularyItems()->active()->get()
            ->map(fn (VocabularyItem $item) => [
                'key' => $item->key,
                'term' => $item->term,
                'kind' => $item->kind->value,
                'meaning' => array_filter(
                    $item->getTranslations('meaning'),
                    fn (mixed $text): bool => is_string($text) && $text !== '',
                ),
                'example' => $item->example,
            ])->values()->all();
    }

    /**
     * @return array{key: string, title: string}|null
     */
    private function link(?Lesson $lesson): ?array
    {
        return $lesson === null ? null : ['key' => $lesson->key, 'title' => $lesson->title];
    }
}
