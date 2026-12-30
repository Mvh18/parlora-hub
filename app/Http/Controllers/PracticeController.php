<?php

namespace App\Http\Controllers;

use App\Access\LevelAccess;
use App\Enums\ExerciseType;
use App\Enums\LevelState;
use App\Http\Presenters\LearnerExercise;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use App\Study\Accuracy;
use App\Study\LastResult;
use App\Study\LessonPassages;
use App\Study\LevelSummary;
use App\Study\PracticeCount;
use App\Study\PracticeProgress;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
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
     * action to offer. A level the learner may not study is one locked row:
     * its units and figures are not sent, and it is never what to continue.
     */
    public function index(#[CurrentUser] User $user, LevelAccess $access): Response
    {
        $study = new StudyProgress($user);
        $practice = new PracticeProgress($user);
        $counts = $practice->lessonProgress();
        $accuracies = $practice->lessonAccuracies();

        $levels = $study->levelSummaries()
            ->reject(fn (LevelSummary $summary) => $summary->state === LevelState::ComingSoon);

        $open = $levels->filter(fn (LevelSummary $summary) => $access->isUnlocked($user, $summary->level));

        (new EloquentCollection($open->map(fn (LevelSummary $summary) => $summary->level)->all()))
            ->load(['units' => fn (HasMany $units) => $units->active()->with([
                'lessons' => fn (HasMany $lessons) => $lessons->active(),
            ])]);

        $continue = $levels->isEmpty() ? null : $study->continueLesson();

        if ($continue !== null && ! $access->isUnlocked($user, $continue->unit->level)) {
            $continue = null;
        }

        return Inertia::render('practice/index', [
            'continueLesson' => $continue === null ? null : [
                'key' => $continue->key,
                'title' => $continue->title,
                'type' => $continue->type->value,
                'unit' => ['position' => $continue->unit->position, 'title' => $continue->unit->title],
                'level' => ['code' => $continue->unit->level->code->value],
                'exercises' => $this->countOf($counts, $continue)->toArray(),
            ],
            'levels' => $levels->map(function (LevelSummary $summary) use ($user, $access, $counts, $accuracies): array {
                if (! $access->isUnlocked($user, $summary->level)) {
                    return [
                        'key' => $summary->level->key,
                        'code' => $summary->level->code->value,
                        'title' => $summary->level->title,
                        'locked' => true,
                        'accuracy' => null,
                        'units' => [],
                    ];
                }

                $units = $summary->level->units->filter(fn (Unit $unit) => $unit->lessons->isNotEmpty());

                return [
                    'key' => $summary->level->key,
                    'code' => $summary->level->code->value,
                    'title' => $summary->level->title,
                    'locked' => false,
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
     * One lesson's exercise player. The props are an explicit list:
     * exercises only as LearnerExercise shapes and the last result of each
     * (status and score), never a solution, an explanation, a transcript or
     * a past answer. Opening the page does not touch lesson progress.
     */
    public function show(#[CurrentUser] User $user, Lesson $lesson): Response
    {
        $lesson->load('unit.level');
        $this->authorize('study', $lesson->unit->level);

        $practice = new PracticeProgress($user);
        $exercises = $lesson->exercises()->active()->with('passage')->orderBy('position')->get();
        $accuracy = $practice->levelAccuracy($lesson->unit->level);

        return Inertia::render('practice/show', [
            'lesson' => [
                'key' => $lesson->key,
                'title' => $lesson->title,
                'type' => $lesson->type->value,
                'status' => (new StudyProgress($user))->statusOf($lesson)->value ?? 'not_started',
                'level' => ['code' => $lesson->unit->level->code->value],
                'unit' => ['position' => $lesson->unit->position, 'title' => $lesson->unit->title],
            ],
            'exercises' => $exercises->map(fn (Exercise $exercise) => LearnerExercise::of($exercise))->values()->all(),
            'results' => array_map(fn (LastResult $result) => $result->toArray(), $practice->lastResults($lesson)),
            'passages' => collect(LessonPassages::of($lesson))
                ->mapWithKeys(fn (array $passage) => [$passage['key'] => Arr::except($passage, 'key')])
                ->all(),
            'audio' => $this->dictationAudio($exercises),
            'levelAccuracy' => [
                'percentage' => $accuracy->percentage,
                'answered' => $accuracy->answered,
                'total' => $accuracy->total,
            ],
            'learnerAudioMaxKb' => (int) config('hub.learner_audio_max_kb'),
        ]);
    }

    /**
     * The audio route of each dictation whose MP3 exists, keyed by exercise
     * key: the same rule ExerciseAudioController serves by.
     *
     * @param  EloquentCollection<int, Exercise>  $exercises
     * @return array<string, string>
     */
    private function dictationAudio(EloquentCollection $exercises): array
    {
        $disk = Storage::disk('content-audio');

        return $exercises
            ->filter(fn (Exercise $exercise) => $exercise->type === ExerciseType::Dictation
                && $exercise->audio_path !== null
                && strtolower(pathinfo($exercise->audio_path, PATHINFO_EXTENSION)) === 'mp3'
                && $disk->exists($exercise->audio_path))
            ->mapWithKeys(fn (Exercise $exercise) => [$exercise->key => route('exercises.audio', $exercise->key, false)])
            ->all();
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
