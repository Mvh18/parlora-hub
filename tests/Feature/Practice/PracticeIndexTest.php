<?php

use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

/*
 * /practice: what to practise next and how far each lesson's exercises
 * have got. Counts and percentages only: no exercise ever reaches the page.
 */

// The first level exists before any account, so every learner starts with it unlocked.
beforeEach(function () {
    Level::factory()->code(CefrLevel::A1)->create();
});

/**
 * @return array<string, mixed>
 */
function practiceIndexProps(User $user): array
{
    $page = test()->actingAs($user)->get(route('practice.index'))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

/** `$count` multiple-choice exercises in the lesson. */
function practiceIndexExercises(Lesson $lesson, int $count): Collection
{
    return Exercise::factory()->for($lesson)->count($count)->create();
}

/** @return array<string, mixed> the lesson entry in the index props */
function practiceIndexLesson(array $props, string $key): array
{
    foreach ($props['levels'] as $level) {
        foreach ($level['units'] as $unit) {
            foreach ($unit['lessons'] as $lesson) {
                if ($lesson['key'] === $key) {
                    return $lesson;
                }
            }
        }
    }

    throw new RuntimeException("Lesson {$key} is not in the index.");
}

test('guests are redirected to the login page', function () {
    $this->get(route('practice.index'))->assertRedirect(route('login'));
});

test('unverified learners are sent to verify their email', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('practice.index'))
        ->assertRedirect(route('verification.notice'));
});

test('a new learner continues with the first lesson and starts every lesson', function () {
    $first = studyLesson('A1', 1, 1);
    $second = studyLesson('A1', 1, 2);
    practiceIndexExercises($first, 12);
    practiceIndexExercises($second, 12);

    $this->actingAs(User::factory()->create())
        ->get(route('practice.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('practice/index')
            ->has('continueLesson', fn (AssertableInertia $lesson) => $lesson
                ->where('key', 'a1.u01.l01')
                ->has('title')
                ->has('type')
                ->where('unit.position', 1)
                ->has('unit.title')
                ->where('level.code', 'A1')
                ->where('exercises', ['answered' => 0, 'total' => 12]))
            ->has('levels', 1)
            ->has('levels.0', fn (AssertableInertia $level) => $level
                ->where('key', 'a1')
                ->where('code', 'A1')
                ->has('title')
                ->where('locked', false)
                ->where('accuracy', 0)
                ->has('units', 1)
                ->has('units.0', fn (AssertableInertia $unit) => $unit
                    ->where('key', 'a1.u01')
                    ->where('position', 1)
                    ->has('title')
                    ->has('lessons', 2)
                    ->has('lessons.0', fn (AssertableInertia $lesson) => $lesson
                        ->where('key', 'a1.u01.l01')
                        ->has('title')
                        ->has('type')
                        ->where('exercises', ['answered' => 0, 'total' => 12])
                        ->where('accuracy', null)
                        ->where('action', 'start'))
                    ->where('lessons.1.action', 'start'))));
});

test('a lesson in progress shows its count, its accuracy and Continue', function () {
    $user = User::factory()->create();
    $lesson = studyLesson('A1', 1, 2);
    studyLesson('A1', 1, 1);
    $graded = practiceIndexExercises($lesson, 4);
    $speaking = Exercise::factory()->for($lesson)->count(8)->speaking()->create();

    ExerciseAttempt::factory()->for($user)->for($graded[0])->create();
    ExerciseAttempt::factory()->for($user)->for($graded[1])->create();
    ExerciseAttempt::factory()->for($user)->for($graded[2])->create();
    ExerciseAttempt::factory()->for($user)->for($graded[3])->wrong()->create();
    ExerciseAttempt::factory()->for($user)->for($speaking[0])->selfAssessed()->create();

    $entry = practiceIndexLesson(practiceIndexProps($user), 'a1.u01.l02');

    expect($entry['exercises'])->toBe(['answered' => 5, 'total' => 12])
        ->and($entry['accuracy'])->toBe(75)
        ->and($entry['action'])->toBe('continue');
});

test('a lesson with every exercise answered offers Practice again', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    practiceIndexExercises($lesson, 2)->each(
        fn (Exercise $exercise) => ExerciseAttempt::factory()->for($user)->for($exercise)->wrong()->create(),
    );

    $entry = practiceIndexLesson(practiceIndexProps($user), 'a1.u01.l01');

    expect($entry['exercises'])->toBe(['answered' => 2, 'total' => 2])
        ->and($entry['accuracy'])->toBe(0)
        ->and($entry['action'])->toBe('again');
});

test('only self-assessed answers leave the accuracy empty', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    $writing = Exercise::factory()->for($lesson)->writing()->create();
    practiceIndexExercises($lesson, 1);

    ExerciseAttempt::factory()->for($user)->for($writing)->selfAssessed()->create();

    $entry = practiceIndexLesson(practiceIndexProps($user), 'a1.u01.l01');

    expect($entry['exercises'])->toBe(['answered' => 1, 'total' => 2])
        ->and($entry['accuracy'])->toBeNull()
        ->and($entry['action'])->toBe('continue');
});

test('a lesson without exercises has no action', function () {
    studyLesson();

    $entry = practiceIndexLesson(practiceIndexProps(User::factory()->create()), 'a1.u01.l01');

    expect($entry['exercises'])->toBe(['answered' => 0, 'total' => 0])
        ->and($entry['action'])->toBeNull();
});

test('the level accuracy is the practice accuracy of the level', function () {
    $user = User::factory()->create();
    $first = studyLesson('A1', 1, 1);
    $second = studyLesson('A2', 1, 1);
    unlockLevel($user, $second->unit->level);
    $a1 = practiceIndexExercises($first, 5);
    practiceIndexExercises($second, 1);

    $a1->take(4)->each(fn (Exercise $exercise) => ExerciseAttempt::factory()->for($user)->for($exercise)->create());

    $levels = practiceIndexProps($user)['levels'];

    expect(array_column($levels, 'accuracy', 'code'))->toBe(['A1' => 80, 'A2' => 0]);
});

test('levels without lessons are not listed', function () {
    studyLesson('A1');
    Level::factory()->code(CefrLevel::B1)->create();

    expect(array_column(practiceIndexProps(User::factory()->create())['levels'], 'code'))->toBe(['A1']);
});

test('archived lessons and units are left out', function () {
    $kept = studyLesson('A1', 1, 1);
    studyLesson('A1', 1, 2)->archive();
    studyLesson('A1', 2, 1)->unit->archive();

    $units = practiceIndexProps(User::factory()->create())['levels'][0]['units'];

    expect($units)->toHaveCount(1)
        ->and(array_column($units[0]['lessons'], 'key'))->toBe([$kept->key]);
});

test('units and lessons come in course order', function () {
    foreach ([2, 1] as $unit) {
        foreach ([2, 1] as $position) {
            studyLesson('A1', $unit, $position);
        }
    }

    $units = practiceIndexProps(User::factory()->create())['levels'][0]['units'];

    expect(array_column($units, 'position'))->toBe([1, 2])
        ->and(array_column($units[0]['lessons'], 'key'))->toBe(['a1.u01.l01', 'a1.u01.l02']);
});

test('with every lesson completed there is nothing to continue', function () {
    $user = User::factory()->create();
    (new StudyProgress($user))->complete(studyLesson());

    $props = practiceIndexProps($user);

    expect($props['continueLesson'])->toBeNull()
        ->and($props['levels'])->toHaveCount(1);
});

test('the empty course has no levels and nothing to continue', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('practice.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('practice/index')
            ->where('continueLesson', null)
            ->where('levels', []));
});

test('other learners do not count', function () {
    $lesson = studyLesson();
    $exercise = practiceIndexExercises($lesson, 1)->first();
    ExerciseAttempt::factory()->for(User::factory()->create())->for($exercise)->create();

    expect(practiceIndexLesson(practiceIndexProps(User::factory()->create()), 'a1.u01.l01')['exercises']['answered'])
        ->toBe(0);
});

test('the page never reveals a solution', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    $exercises = collect([
        Exercise::factory()->for($lesson)->multipleChoice()->create(['explanation' => 'Because of the subject.']),
        Exercise::factory()->for($lesson)->fillGap()->create(),
        Exercise::factory()->for($lesson)->reorder()->create(),
        Exercise::factory()->for($lesson)->matching()->create(),
        Exercise::factory()->for($lesson)->transformation()->create(),
        Exercise::factory()->for($lesson)->dictation()->withAudio()->create(),
        Exercise::factory()->for($lesson)->writing()->create(),
        Exercise::factory()->for($lesson)->speaking()->create(),
    ]);
    ExerciseAttempt::factory()->for($user)->for($exercises[0])->create();

    $response = $this->actingAs($user)->get(route('practice.index'))->assertOk();

    expect($response)->toRevealNoSolutionOf(...$exercises->all());
});

test('the page runs a fixed number of queries', function () {
    $user = User::factory()->create();

    foreach (range(1, 4) as $unit) {
        foreach (range(1, 4) as $position) {
            practiceIndexExercises(studyLesson('A1', $unit, $position), 2);
        }
    }

    $this->actingAs($user)->get(route('practice.index'))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($user)->get(route('practice.index'))->assertOk();
    $small = count(DB::getQueryLog());

    foreach (range(5, 8) as $unit) {
        foreach (range(1, 4) as $position) {
            practiceIndexExercises(studyLesson('A1', $unit, $position), 2);
        }
    }

    DB::flushQueryLog();
    $this->actingAs($user)->get(route('practice.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBe($small);
});
