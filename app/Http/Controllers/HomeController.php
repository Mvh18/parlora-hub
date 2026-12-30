<?php

namespace App\Http\Controllers;

use App\Access\ExamEligibility;
use App\Access\ExamResults;
use App\Access\LevelAccess;
use App\Enums\ExamBlockReason;
use App\Enums\ExamKind;
use App\Enums\LevelState;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\User;
use App\Study\LevelSummary;
use App\Study\PracticeCount;
use App\Study\PracticeProgress;
use App\Study\StudyProgress;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home: the greeting plus the study widgets. Figures come from
 * StudyProgress and PracticeProgress, access from LevelAccess and
 * ExamResults, and the exam notice from ExamEligibility; this class only
 * shapes props.
 */
class HomeController extends Controller
{
    /** The eligibility reasons Home explains; the others belong to the Exams page. */
    private const NOTICE_REASONS = [
        ExamBlockReason::LessonsPending,
        ExamBlockReason::AccuracyLow,
        ExamBlockReason::Ready,
    ];

    /**
     * What to continue and how far each level has got. With no lessons
     * imported there is nothing to show: `levels` is empty and the page keeps
     * its empty state.
     */
    public function __invoke(
        #[CurrentUser] User $user,
        LevelAccess $access,
        ExamResults $results,
        ExamEligibility $eligibility,
    ): Response {
        $progress = new StudyProgress($user);
        $summaries = $progress->levelSummaries();
        $hasLessons = $summaries->contains(fn (LevelSummary $summary) => $summary->state !== LevelState::ComingSoon);
        $unlocked = $access->unlockedLevelIds($user);
        $continue = $hasLessons ? $progress->continueLesson($unlocked) : null;
        $passed = $hasLessons ? $results->bestPassingScores($user) : [];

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
                    'access' => $this->access($summary, $unlocked, $passed),
                ])->values()->all()
                : [],
            'examNotice' => $hasLessons ? $this->examNotice($user, $summaries, $unlocked, $passed, $eligibility) : null,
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

    /**
     * Whether the learner may study the level, and the best passing score
     * once its exam is passed. A coming-soon level still carries it: the page
     * decides that "Coming soon" wins.
     *
     * @param  list<int>  $unlocked
     * @param  array<int, int>  $passed
     * @return array{status: 'locked'|'available'|'passed', score: int|null}
     */
    private function access(LevelSummary $summary, array $unlocked, array $passed): array
    {
        $id = $summary->level->id;

        if (isset($passed[$id])) {
            return ['status' => 'passed', 'score' => $passed[$id]];
        }

        return ['status' => in_array($id, $unlocked, true) ? 'available' : 'locked', 'score' => null];
    }

    /**
     * Why the current level's exam is or is not open yet. The current level
     * is the highest-positioned unlocked one with lessons and an active level
     * exam that is not passed. Only the reasons Home explains give a notice.
     *
     * @param  Collection<int, LevelSummary>  $summaries
     * @param  list<int>  $unlocked
     * @param  array<int, int>  $passed
     * @return array{levelCode: string, reason: string, remaining: int|null, accuracy: int|null}|null
     */
    private function examNotice(User $user, Collection $summaries, array $unlocked, array $passed, ExamEligibility $eligibility): ?array
    {
        $candidates = $summaries
            ->filter(fn (LevelSummary $summary) => $summary->state !== LevelState::ComingSoon
                && in_array($summary->level->id, $unlocked, true)
                && ! isset($passed[$summary->level->id]))
            ->sortByDesc(fn (LevelSummary $summary) => $summary->level->position);

        if ($candidates->isEmpty()) {
            return null;
        }

        $exams = Exam::query()
            ->active()
            ->where('kind', ExamKind::Level)
            ->whereIn('level_id', $candidates->map(fn (LevelSummary $summary) => $summary->level->id)->values())
            ->get()
            ->keyBy('level_id');
        $level = $candidates->first(fn (LevelSummary $summary) => $exams->has($summary->level->id))?->level;
        $exam = $level === null ? null : $exams->get($level->id);

        if ($level === null || $exam === null) {
            return null;
        }

        $exam->setRelation('level', $level);
        $verdict = $eligibility->for($user, $exam);

        if (! in_array($verdict->reason, self::NOTICE_REASONS, true)) {
            return null;
        }

        return [
            'levelCode' => $level->code->value,
            'reason' => $verdict->reason->value,
            'remaining' => $verdict->remaining,
            'accuracy' => $verdict->accuracy,
        ];
    }
}
