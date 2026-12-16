<?php

namespace App\Http\Controllers;

use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use App\Study\Accuracy;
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
 * The Practice section. Figures come from StudyProgress and
 * PracticeProgress; this class only shapes props, and the props carry
 * lesson identity, counts and percentages, never an exercise.
 */
class PracticeController extends Controller
{
    /**
     * What to practise next, then every level with lessons, its units and
     * their lessons with "answered of total", the lesson accuracy and the
     * action to offer.
     */
    public function index(#[CurrentUser] User $user): Response
    {
        $study = new StudyProgress($user);
        $practice = new PracticeProgress($user);
        $counts = $practice->lessonProgress();
        $accuracies = $practice->lessonAccuracies();

        // Phase 4: a level the learner may not study shows as one locked row.
        $levels = $study->levelSummaries()
            ->reject(fn (LevelSummary $summary) => $summary->state === LevelState::ComingSoon);

        (new EloquentCollection($levels->map(fn (LevelSummary $summary) => $summary->level)->all()))
            ->load(['units' => fn (HasMany $units) => $units->active()->with([
                'lessons' => fn (HasMany $lessons) => $lessons->active(),
            ])]);

        $continue = $levels->isEmpty() ? null : $study->continueLesson();

        return Inertia::render('practice/index', [
            'continueLesson' => $continue === null ? null : [
                'key' => $continue->key,
                'title' => $continue->title,
                'type' => $continue->type->value,
                'unit' => ['position' => $continue->unit->position, 'title' => $continue->unit->title],
                'level' => ['code' => $continue->unit->level->code->value],
                'exercises' => $this->countOf($counts, $continue)->toArray(),
            ],
            'levels' => $levels->map(function (LevelSummary $summary) use ($counts, $accuracies): array {
                $units = $summary->level->units->filter(fn (Unit $unit) => $unit->lessons->isNotEmpty());

                return [
                    'key' => $summary->level->key,
                    'code' => $summary->level->code->value,
                    'title' => $summary->level->title,
                    'accuracy' => $this->levelAccuracy($units, $accuracies),
                    'units' => $units->map(fn (Unit $unit) => [
                        'key' => $unit->key,
                        'position' => $unit->position,
                        'title' => $unit->title,
                        'lessons' => $unit->lessons->map(fn (Lesson $lesson) => $this->lessonRow(
                            $lesson,
                            $this->countOf($counts, $lesson),
                            $accuracies[$lesson->id] ?? null,
                        ))->values()->all(),
                    ])->values()->all(),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * @return array{key: string, title: string, type: string, exercises: array{answered: int, total: int}, accuracy: int|null, action: string|null}
     */
    private function lessonRow(Lesson $lesson, PracticeCount $count, ?Accuracy $accuracy): array
    {
        return [
            'key' => $lesson->key,
            'title' => $lesson->title,
            'type' => $lesson->type->value,
            'exercises' => $count->toArray(),
            // "P% right" only once an auto-graded exercise has an answer.
            'accuracy' => $accuracy !== null && $accuracy->answered > 0 ? $accuracy->percentage : null,
            'action' => match (true) {
                $count->total === 0 => null,
                $count->answered === 0 => 'start',
                $count->answered < $count->total => 'continue',
                default => 'again',
            },
        ];
    }

    /**
     * The level's practice accuracy from its lessons' figures: the same
     * definition as PracticeProgress::levelAccuracy() without another query.
     *
     * @param  iterable<Unit>  $units
     * @param  array<int, Accuracy>  $accuracies
     */
    private function levelAccuracy(iterable $units, array $accuracies): ?int
    {
        $correct = 0;
        $total = 0;

        foreach ($units as $unit) {
            foreach ($unit->lessons as $lesson) {
                if (isset($accuracies[$lesson->id])) {
                    $correct += $accuracies[$lesson->id]->correct;
                    $total += $accuracies[$lesson->id]->total;
                }
            }
        }

        return (new Accuracy(0, $correct, $total))->percentage;
    }

    /** @param  array<int, PracticeCount>  $counts */
    private function countOf(array $counts, Lesson $lesson): PracticeCount
    {
        return $counts[$lesson->id] ?? new PracticeCount(0, 0);
    }
}
