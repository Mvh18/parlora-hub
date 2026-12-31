<?php

use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

/*
 * Home is the authenticated landing page; the kit's Dashboard no longer exists.
 */

test('guests are redirected from home to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('authenticated learners can visit home', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('home'));
});

test('guests see the landing page at the root', function () {
    $this->get('/')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('welcome'));
});

test('authenticated learners are redirected from the root to home', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('home', absolute: false));
});

test('fortify sends learners to home after signing in', function () {
    expect(config('fortify.home'))->toBe('/home');
});

test('the dashboard route is gone', function () {
    expect(Route::has('dashboard'))->toBeFalse();

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertNotFound();
});

test('home shares the translations it renders', function () {
    $page = $this->actingAs(User::factory()->create())->get(route('home'))->viewData('page');

    expect($page['props']['translations']['home']['greeting'])
        ->toHaveKeys(['morning', 'afternoon', 'evening'])
        ->and($page['props']['translations']['nav']['home'])->toBe('Home');
});

/*
 * Home's study props come from StudyProgress: what to continue and how far
 * each level has got.
 */

/**
 * @return array<string, mixed>
 */
function homeProps(User $user): array
{
    $page = test()->actingAs($user)->get(route('home'))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('home without lessons has nothing to continue and no level path', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->where('continueLesson', null)
            ->where('currentUnit', null)
            ->where('levels', []));
});

test('levels without any lesson keep the empty state props', function () {
    Level::factory()->code(CefrLevel::A1)->create();

    expect(homeProps(User::factory()->create())['levels'])->toBe([]);
});

test('a new learner starts the first lesson and sees the level path', function () {
    studyLesson('A1', 1, 1);
    studyLesson('A1', 1, 2);
    Level::factory()->code(CefrLevel::A2)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->has('continueLesson', fn (AssertableInertia $lesson) => $lesson
                ->where('key', 'a1.u01.l01')
                ->where('status', 'not_started')
                ->has('title')
                ->has('type')
                ->where('unit.position', 1)
                ->has('unit.title')
                ->where('level.code', 'A1')
                ->where('exercises', ['answered' => 0, 'total' => 0]))
            ->where('currentUnit.position', 1)
            ->where('currentUnit.levelCode', 'A1')
            ->has('currentUnit.title')
            ->has('levels', 2)
            ->has('levels.0', fn (AssertableInertia $level) => $level
                ->where('code', 'A1')
                ->has('key')
                ->has('title')
                ->where('percentage', 0)
                ->where('state', 'not_started')
                ->where('access', ['status' => 'available', 'score' => null]))
            ->has('levels.1', fn (AssertableInertia $level) => $level
                ->where('code', 'A2')
                ->has('key')
                ->has('title')
                ->where('percentage', null)
                ->where('state', 'coming_soon')
                ->where('access', ['status' => 'locked', 'score' => null])));
});

test('a learner in unit 5 continues there', function () {
    foreach ([1, 5] as $unit) {
        foreach ([1, 2] as $lesson) {
            studyLesson('A1', $unit, $lesson);
        }
    }

    $user = User::factory()->create();
    (new StudyProgress($user))->recordView(studyLesson('A1', 5, 1));

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('continueLesson.key', 'a1.u05.l01')
            ->where('continueLesson.status', 'in_progress')
            ->where('currentUnit.position', 5)
            ->where('currentUnit.levelCode', 'A1'));
});

test('a learner who completed a lesson sees the level percentage', function () {
    foreach ([1, 2, 3, 4] as $lesson) {
        studyLesson('A1', 1, $lesson);
    }

    $user = User::factory()->create();
    (new StudyProgress($user))->complete(studyLesson('A1', 1, 1));

    $props = homeProps($user);

    expect($props['levels'][0]['percentage'])->toBe(25)
        ->and($props['levels'][0]['state'])->toBe('in_progress')
        ->and($props['continueLesson']['key'])->toBe('a1.u01.l02')
        ->and($props['continueLesson']['status'])->toBe('not_started');
});

test('when every lesson is completed there is nothing to continue', function () {
    $lessons = [studyLesson('A1', 1, 1), studyLesson('A1', 1, 2)];
    $user = User::factory()->create();
    $progress = new StudyProgress($user);
    array_walk($lessons, fn (Lesson $lesson) => $progress->complete($lesson));

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('continueLesson', null)
            ->where('currentUnit', null)
            ->has('levels', 1)
            ->where('levels.0.percentage', 100)
            ->where('levels.0.state', 'completed'));
});

test('home never sends solutions or transcripts', function () {
    studyLesson();

    $json = json_encode(homeProps(User::factory()->create()), JSON_THROW_ON_ERROR);

    expect($json)->not->toContain('solution')
        ->and($json)->not->toContain('transcript');
});

/*
 * The Continue card also says how many of the lesson's exercises are
 * answered: auto-graded ones with any attempt plus scored writing and
 * speaking.
 */

test('the continue lesson carries its exercise count', function () {
    $lesson = studyLesson();
    $user = User::factory()->create();
    $graded = Exercise::factory()->for($lesson)->count(3)->create();
    Exercise::factory()->for($lesson)->count(7)->create();
    $speaking = Exercise::factory()->for($lesson)->speaking()->create();
    $writing = Exercise::factory()->for($lesson)->writing()->create();

    $graded->each(fn (Exercise $exercise) => ExerciseAttempt::factory()->for($user)->for($exercise)->create());
    ExerciseAttempt::factory()->for($user)->for($speaking)->selfAssessed()->create();
    ExerciseAttempt::factory()->for($user)->for($writing)->awaitingSelfAssessment()->create();

    expect(homeProps($user)['continueLesson']['exercises'])->toBe(['answered' => 4, 'total' => 12]);
});

test('a learner without attempts has answered nothing', function () {
    $lesson = studyLesson();
    Exercise::factory()->for($lesson)->count(12)->create();

    expect(homeProps(User::factory()->create())['continueLesson']['exercises'])
        ->toBe(['answered' => 0, 'total' => 12]);
});
