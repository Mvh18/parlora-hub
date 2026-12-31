<?php

use App\Access\ExamResults;
use App\Enums\CefrLevel;
use App\Models\Exam;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

/*
 * Spec lesson-progress, "Home study widgets": each level in the Level path
 * carries the learner's access, and Home carries the exam notice for the
 * current level (design D9). The learner registers after A1 exists, so A1 is
 * their `initial` level; A2 stays locked unless a test unlocks it.
 */

beforeEach(function () {
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->learner = User::factory()->create();
});

/** @return array<string, mixed> */
function homeAccessProps(User $user): array
{
    $page = test()->actingAs($user)->get(route('home'))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

/** Binds an ExamResults that reports the given best passing scores, keyed by level id. */
function fakeExamResults(array $scores): void
{
    app()->instance(ExamResults::class, new class($scores) implements ExamResults
    {
        /** @param array<int, int> $scores */
        public function __construct(private readonly array $scores) {}

        public function bestPassingScores(User $user): array
        {
            return $this->scores;
        }
    });
}

/** `$count` A1 lessons in unit 1, the first `$completed` of them completed by the learner. */
function homeA1Lessons(User $user, int $count, int $completed): array
{
    $lessons = array_map(fn (int $position): Lesson => studyLesson('A1', 1, $position), range(1, $count));

    foreach (array_slice($lessons, 0, $completed) as $lesson) {
        LessonProgress::factory()->for($user)->for($lesson)->completed()->create();
    }

    return $lessons;
}

/** `$total` auto-graded exercises in the lesson, the first `$correct` answered right. */
function homePractise(User $user, Lesson $lesson, int $total, int $correct): void
{
    foreach (range(1, $total) as $index) {
        $attempt = ExerciseAttempt::factory()->for($user)->for(Exercise::factory()->for($lesson)->create());

        ($index <= $correct ? $attempt : $attempt->wrong())->create();
    }
}

test('the unlocked A1 is available and a locked A2 with lessons is locked', function () {
    studyLesson('A1');
    studyLesson('A2');

    $levels = homeAccessProps($this->learner)['levels'];

    expect($levels[0]['code'])->toBe('A1')
        ->and($levels[0]['access'])->toBe(['status' => 'available', 'score' => null])
        ->and($levels[1]['code'])->toBe('A2')
        ->and($levels[1]['access'])->toBe(['status' => 'locked', 'score' => null]);
});

test('a manual unlock makes A2 available', function () {
    studyLesson('A1');
    unlockLevel($this->learner, studyLesson('A2')->unit->level);

    expect(homeAccessProps($this->learner)['levels'][1]['access']['status'])->toBe('available');
});

test('a coming-soon level still carries its access', function () {
    studyLesson('A1');
    Level::factory()->code(CefrLevel::A2)->create();

    $a2 = homeAccessProps($this->learner)['levels'][1];

    expect($a2['state'])->toBe('coming_soon')
        ->and($a2['access'])->toBe(['status' => 'locked', 'score' => null]);
});

test('a passed level carries its best passing score', function () {
    studyLesson('A1');
    fakeExamResults([$this->a1->id => 86]);

    expect(homeAccessProps($this->learner)['levels'][0]['access'])->toBe(['status' => 'passed', 'score' => 86]);
});

test('the existing level keys keep their names and meaning', function () {
    studyLesson('A1');

    $this->actingAs($this->learner)
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('levels.0', fn (AssertableInertia $level) => $level
                ->where('key', 'a1')
                ->where('code', 'A1')
                ->has('title')
                ->where('percentage', 0)
                ->where('state', 'not_started')
                ->where('access', ['status' => 'available', 'score' => null]))
            ->has('continueLesson')
            ->has('currentUnit'));
});

test('home never offers to continue a lesson of a locked level', function () {
    homeA1Lessons($this->learner, 1, 1);
    $a2 = studyLesson('A2');

    $props = homeAccessProps($this->learner);

    expect($props['continueLesson'])->toBeNull()
        ->and($props['currentUnit'])->toBeNull();

    unlockLevel($this->learner, $a2->unit->level);

    expect(homeAccessProps($this->learner)['continueLesson']['key'])->toBe($a2->key);
});

test('a lesson left open in a locked level gives way to the next unlocked one', function () {
    [$next] = homeA1Lessons($this->learner, 1, 0);
    LessonProgress::factory()->for($this->learner)->for(studyLesson('A2'))->create();

    expect(homeAccessProps($this->learner)['continueLesson']['key'])->toBe($next->key);
});

test('lessons pending give the remaining count', function () {
    homeA1Lessons($this->learner, 32, 29);
    Exam::factory()->forLevel($this->a1)->create();

    expect(homeAccessProps($this->learner)['examNotice'])->toBe([
        'levelCode' => 'A1',
        'reason' => 'lessons_pending',
        'remaining' => 3,
        'accuracy' => null,
    ]);
});

test('low accuracy gives the current figure', function () {
    $lessons = homeA1Lessons($this->learner, 2, 2);
    homePractise($this->learner, $lessons[0], 25, 18);
    Exam::factory()->forLevel($this->a1)->create();

    expect(homeAccessProps($this->learner)['examNotice'])->toBe([
        'levelCode' => 'A1',
        'reason' => 'accuracy_low',
        'remaining' => null,
        'accuracy' => 72,
    ]);
});

test('an eligible level gives the ready notice', function () {
    $lessons = homeA1Lessons($this->learner, 2, 2);
    homePractise($this->learner, $lessons[0], 20, 17);
    Exam::factory()->forLevel($this->a1)->create();

    expect(homeAccessProps($this->learner)['examNotice'])->toBe([
        'levelCode' => 'A1',
        'reason' => 'ready',
        'remaining' => null,
        'accuracy' => null,
    ]);
});

test('the notice describes the highest unlocked level with an exam', function () {
    homeA1Lessons($this->learner, 1, 1);
    Exam::factory()->forLevel($this->a1)->create();
    $a2 = studyLesson('A2', 1, 1)->unit->level;
    studyLesson('A2', 1, 2);
    Exam::factory()->forLevel($a2)->create();
    unlockLevel($this->learner, $a2);

    expect(homeAccessProps($this->learner)['examNotice'])
        ->toMatchArray(['levelCode' => 'A2', 'reason' => 'lessons_pending', 'remaining' => 2]);
});

test('a locked level never gives the notice', function () {
    homeA1Lessons($this->learner, 1, 1);
    Exam::factory()->forLevel($this->a1)->create();
    $a2 = studyLesson('A2')->unit->level;
    Exam::factory()->forLevel($a2)->create();

    expect(homeAccessProps($this->learner)['examNotice']['levelCode'])->toBe('A1');
});

test('there is no notice without an active exam', function (Closure $exam) {
    homeA1Lessons($this->learner, 2, 1);
    $exam($this->a1);

    expect(homeAccessProps($this->learner)['examNotice'])->toBeNull();
})->with([
    'no exam' => fn () => fn (Level $level) => null,
    'archived exam' => fn () => fn (Level $level) => Exam::factory()->forLevel($level)->create()->archive(),
    'placement exam only' => fn () => fn (Level $level) => Exam::factory()->placement()->create(),
]);

test('there is no notice once the current level is passed', function () {
    homeA1Lessons($this->learner, 2, 1);
    Exam::factory()->forLevel($this->a1)->create();
    fakeExamResults([$this->a1->id => 90]);

    expect(homeAccessProps($this->learner)['examNotice'])->toBeNull();
});

test('reasons the Exams page explains give no notice', function () {
    homeA1Lessons($this->learner, 1, 1);
    Exam::factory()->forLevel($this->a1)->create(['max_attempts' => 0]);

    expect(homeAccessProps($this->learner)['examNotice'])->toBeNull();
});

test('home without lessons sends no notice', function () {
    Exam::factory()->forLevel($this->a1)->create();

    expect(homeAccessProps($this->learner)['examNotice'])->toBeNull();
});

test('home runs a fixed number of queries whatever the course size', function () {
    homeA1Lessons($this->learner, 2, 1);
    Exam::factory()->forLevel($this->a1)->create();
    $this->actingAs($this->learner)->get(route('home'))->assertOk();

    DB::enableQueryLog();
    $this->get(route('home'))->assertOk();
    $small = count(DB::getQueryLog());

    foreach (range(1, 4) as $unit) {
        foreach (range(1, 4) as $position) {
            studyLesson('A1', $unit + 1, $position);
            studyLesson('A2', $unit, $position);
        }
    }
    Exam::factory()->forLevel(Level::query()->where('code', 'A2')->firstOrFail())->create();
    DB::flushQueryLog();
    $this->get(route('home'))->assertOk();

    expect(count(DB::getQueryLog()))->toBe($small);
});
