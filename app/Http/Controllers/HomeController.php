<?php

namespace App\Http\Controllers;

use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\User;
use App\Study\LevelSummary;
use App\Study\PracticeCount;
use App\Study\PracticeProgress;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home: the greeting plus the study widgets. Figures come from
 * StudyProgress and PracticeProgress; this class only shapes props.
 */
class HomeController extends Controller
{
    /**
     * What to continue and how far each level has got. With no lessons
     * imported there is nothing to show: `levels` is empty and the page keeps
     * its empty state.
     */
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $progress = new StudyProgress($user);
        $summaries = $progress->levelSummaries();
        $hasLessons = $summaries->contains(fn (LevelSummary $summary) => $summary->state !== LevelState::ComingSoon);
        $continue = $hasLessons ? $progress->continueLesson() : null;

        return Inertia::render('home', [
            'continueLesson' => $continue === null ? null : [
                'key' => $continue->key,
                'title' => $continue->title,
                'type' => $continue->type->value,
                // Only a lesson the learner has opened can be "continued".
                'status' => $progress->statusOf($continue)->value ?? 'not_started',
                'unit' => ['position' => $continue->unit->position, 'title' => $continue->unit->title],
                'level' => ['code' => $continue->unit->level->code->value],
                'exercises' => ((new PracticeProgress($user))->lessonProgress()[$continue->id] ?? new PracticeCount(0, 0))->toArray(),
            ],
            'currentUnit' => $continue === null ? null : $this->currentUnit($continue),
            'levels' => $hasLessons
                ? $summaries->map(fn (LevelSummary $summary) => [
                    'key' => $summary->level->key,
                    'code' => $summary->level->code->value,
                    'title' => $summary->level->title,
                    'percentage' => $summary->percentage,
                    'state' => $summary->state->value,
                ])->values()->all()
                : [],
        ]);
    }

    /**
     * @return array{position: int, title: string, levelCode: string}
     */
    private function currentUnit(Lesson $lesson): array
    {
        return [
            'position' => $lesson->unit->position,
            'title' => $lesson->unit->title,
            'levelCode' => $lesson->unit->level->code->value,
        ];
    }
}
