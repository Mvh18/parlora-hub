<?php

use App\Access\ExamEligibility;
use App\Access\ExamHistory;
use App\Access\ExamHistorySummary;
use App\Enums\CefrLevel;
use App\Enums\ExamBlockReason;
use App\Models\Exam;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use Carbon\CarbonImmutable;

/*
 * Spec exam-eligibility. The learner is created after A1, so A1 is unlocked
 * (`initial`); A2 is created later and stays locked unless a test unlocks it.
 */

/** Binds an ExamHistory that answers the same summary for every exam. */
function fakeExamHistory(ExamHistorySummary $summary): void
{
    app()->instance(ExamHistory::class, new class($summary) implements ExamHistory
    {
        public function __construct(private readonly ExamHistorySummary $summary) {}

        public function for(User $user, Exam $exam): ExamHistorySummary
        {
            return $this->summary;
        }
    });
}

function eligibility(): ExamEligibility
{
    return app(ExamEligibility::class);
}

/** Creates `$count` lessons in the level (unit 1) and returns them. */
function levelLessons(string $level, int $count): array
{
    return array_map(fn (int $position): Lesson => studyLesson($level, 1, $position), range(1, $count));
}

function completeLessons(User $user, array $lessons): void
{
    foreach ($lessons as $lesson) {
        LessonProgress::factory()->for($user)->for($lesson)->completed()->create();
    }
}

/** `$total` auto-graded exercises in the lesson, the first `$correct` answered right and the rest wrong. */
function practiseLesson(User $user, Lesson $lesson, int $total, int $correct): void
{
    foreach (range(1, $total) as $index) {
        $attempt = ExerciseAttempt::factory()->for($user)->for(Exercise::factory()->for($lesson)->create());

        ($index <= $correct ? $attempt : $attempt->wrong())->create();
    }
}

beforeEach(function () {
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->exam = Exam::factory()->forLevel($this->a1)->create(['cooldown_hours' => 24, 'max_attempts' => null]);
    $this->learner = User::factory()->create();
    $this->now = CarbonImmutable::parse('2026-12-14 12:00:00');
});

test('lessons pending, with the number left', function () {
    $lessons = levelLessons('A1', 4);
    completeLessons($this->learner, array_slice($lessons, 0, 1));

    $verdict = eligibility()->for($this->learner, $this->exam, $this->now);

    expect($verdict->allowed)->toBeFalse()
        ->and($verdict->reason)->toBe(ExamBlockReason::LessonsPending)
        ->and($verdict->remaining)->toBe(3);
});

test('accuracy below 80, with the figure', function () {
    $lessons = levelLessons('A1', 1);
    completeLessons($this->learner, $lessons);
    practiseLesson($this->learner, $lessons[0], total: 25, correct: 18);

    $verdict = eligibility()->for($this->learner, $this->exam, $this->now);

    expect($verdict->reason)->toBe(ExamBlockReason::AccuracyLow)
        ->and($verdict->accuracy)->toBe(72);
});

test('79 % is not enough', function () {
    $lessons = levelLessons('A1', 1);
    completeLessons($this->learner, $lessons);
    practiseLesson($this->learner, $lessons[0], total: 24, correct: 19);

    expect(eligibility()->for($this->learner, $this->exam, $this->now)->accuracy)->toBe(79);
});

test('exactly 80 % is ready', function () {
    $lessons = levelLessons('A1', 1);
    completeLessons($this->learner, $lessons);
    practiseLesson($this->learner, $lessons[0], total: 5, correct: 4);

    $verdict = eligibility()->for($this->learner, $this->exam, $this->now);

    expect($verdict->allowed)->toBeTrue()
        ->and($verdict->reason)->toBe(ExamBlockReason::Ready);
});

test('a level with nothing auto-graded needs completion only', function () {
    completeLessons($this->learner, levelLessons('A1', 2));

    expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
});

test('a locked level is level_locked even with every lesson completed', function () {
    $a2 = Level::factory()->code(CefrLevel::A2)->create();
    $exam = Exam::factory()->forLevel($a2)->create();
    completeLessons($this->learner, levelLessons('A2', 2));

    expect(eligibility()->for($this->learner, $exam, $this->now)->reason)->toBe(ExamBlockReason::LevelLocked);

    unlockLevel($this->learner, $a2);

    expect(eligibility()->for($this->learner, $exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
});

test('an archived lesson does not count as pending', function () {
    $lessons = levelLessons('A1', 3);
    completeLessons($this->learner, array_slice($lessons, 0, 2));
    $lessons[2]->archive();

    expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
});

test('the placement exam and an archived exam are unavailable', function () {
    $placement = Exam::factory()->placement()->create();
    $this->exam->archive();

    expect(eligibility()->for($this->learner, $placement, $this->now)->reason)->toBe(ExamBlockReason::Unavailable)
        ->and(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Unavailable);
});

test('the first failing check gives the reason', function () {
    $lessons = levelLessons('A1', 2);
    completeLessons($this->learner, array_slice($lessons, 0, 1));
    practiseLesson($this->learner, $lessons[0], total: 2, correct: 0);
    $this->exam->update(['max_attempts' => 1]);
    fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, lastFailedAt: $this->now->subHour()));

    expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::LessonsPending);

    completeLessons($this->learner, array_slice($lessons, 1));

    expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::AccuracyLow);
});

describe('cooldown and attempt limit', function () {
    beforeEach(fn () => completeLessons($this->learner, levelLessons('A1', 1)));

    test('inside the cooldown, with the time it ends', function () {
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, lastFailedAt: $this->now->subHours(23)));

        $verdict = eligibility()->for($this->learner, $this->exam, $this->now);

        expect($verdict->reason)->toBe(ExamBlockReason::CoolingDown)
            ->and($verdict->availableAt?->equalTo($this->now->addHour()))->toBeTrue();
    });

    test('the cooldown is over after exactly 24 hours', function () {
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, lastFailedAt: $this->now->subHours(24)));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
    });

    test('cooldown_hours 0 means no cooldown', function () {
        $this->exam->update(['cooldown_hours' => 0]);
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, lastFailedAt: $this->now->subMinute()));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
    });

    test('attempts exhausted', function () {
        $this->exam->update(['max_attempts' => 3]);
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 3, lastFailedAt: $this->now->subDays(5)));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::AttemptsExhausted);
    });

    test('attempts exhausted comes before the cooldown', function () {
        $this->exam->update(['max_attempts' => 3]);
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 3, lastFailedAt: $this->now->subHour()));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::AttemptsExhausted);
    });

    test('a null max_attempts is unlimited', function () {
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 50, lastFailedAt: $this->now->subDays(2)));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
    });

    test('an open attempt does not affect eligibility', function () {
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, hasOpenAttempt: true));

        expect(eligibility()->for($this->learner, $this->exam, $this->now)->reason)->toBe(ExamBlockReason::Ready);
    });

    test('without a given time the clock is used', function () {
        $this->travelTo($this->now);
        fakeExamHistory(new ExamHistorySummary(attemptsUsed: 1, lastFailedAt: $this->now->subHours(2)));

        expect(eligibility()->for($this->learner, $this->exam)->reason)->toBe(ExamBlockReason::CoolingDown);
    });
});
