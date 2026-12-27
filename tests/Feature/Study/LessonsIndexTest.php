<?php

use App\Enums\CefrLevel;
use App\Models\Level;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

/*
 * /lessons lists the course in order with the learner's status per lesson.
 */

/**
 * The A1 shape of the real course: 8 units of 4 lessons, created out of order
 * so the test proves the page sorts them.
 */
function seedA1Course(): void
{
    foreach ([8, 3, 1, 5, 2, 7, 4, 6] as $unit) {
        foreach ([4, 2, 1, 3] as $lesson) {
            studyLesson('A1', $unit, $lesson);
        }
    }
}

/**
 * @return array<string, mixed>
 */
function lessonsIndexProps(User $user): array
{
    $page = test()->actingAs($user)->get(route('lessons.index'))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('guests are redirected to the login page', function () {
    $this->get(route('lessons.index'))->assertRedirect(route('login'));
});

test('unverified learners are sent to verify their email', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('lessons.index'))
        ->assertRedirect(route('verification.notice'));
});

test('it renders the lessons index page', function () {
    studyLesson();

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('lessons/index')
            ->has('levels', 1)
            ->has('levels.0', fn (AssertableInertia $level) => $level
                ->where('key', 'a1')
                ->where('code', 'A1')
                ->has('title')
                ->where('percentage', 0)
                ->where('state', 'not_started')
                ->where('locked', false)
                ->has('units', 1)
                ->has('units.0', fn (AssertableInertia $unit) => $unit
                    ->where('key', 'a1.u01')
                    ->where('position', 1)
                    ->has('title')
                    ->has('lessons', 1)
                    ->has('lessons.0', fn (AssertableInertia $lesson) => $lesson
                        ->where('key', 'a1.u01.l01')
                        ->has('type')
                        ->has('title')
                        ->where('status', 'not_started')))));
});

test('levels, units and lessons come in course order', function () {
    seedA1Course();

    $levels = lessonsIndexProps(User::factory()->create())['levels'];

    expect($levels)->toHaveCount(1)
        ->and(array_column($levels[0]['units'], 'position'))->toBe(range(1, 8));

    foreach ($levels[0]['units'] as $unit) {
        expect(array_column($unit['lessons'], 'key'))->toBe(array_map(
            fn (int $lesson) => sprintf('%s.l%02d', $unit['key'], $lesson),
            range(1, 4),
        ));
    }
});

test('each lesson carries the learner status', function () {
    $user = User::factory()->create();
    seedA1Course();
    (new StudyProgress($user))->complete(studyLesson('A1', 1, 1));
    (new StudyProgress($user))->recordView(studyLesson('A1', 1, 2));

    $props = lessonsIndexProps($user);
    $statuses = collect($props['levels'][0]['units'])
        ->flatMap(fn (array $unit) => $unit['lessons'])
        ->pluck('status', 'key');

    expect($statuses['a1.u01.l01'])->toBe('completed')
        ->and($statuses['a1.u01.l02'])->toBe('in_progress')
        ->and($statuses->except(['a1.u01.l01', 'a1.u01.l02'])->unique()->values()->all())->toBe(['not_started'])
        ->and($props['levels'][0]['percentage'])->toBe(3)
        ->and($props['levels'][0]['state'])->toBe('in_progress')
        ->and($props['continueUnit'])->toBe('a1.u01');
});

test('another learner progress is not shown', function () {
    (new StudyProgress(User::factory()->create()))->complete(studyLesson());

    $lessons = lessonsIndexProps(User::factory()->create())['levels'][0]['units'][0]['lessons'];

    expect($lessons[0]['status'])->toBe('not_started');
});

test('the continue unit follows the continue lesson', function () {
    $user = User::factory()->create();
    seedA1Course();
    (new StudyProgress($user))->recordView(studyLesson('A1', 5, 3));

    expect(lessonsIndexProps($user)['continueUnit'])->toBe('a1.u05');
});

test('archived lessons, units and levels are hidden', function () {
    $user = User::factory()->create();
    studyLesson('A1', 1, 1);
    studyLesson('A1', 1, 2)->archive();
    studyLesson('A1', 2, 1)->unit->archive();
    studyLesson('A2', 1, 1)->unit->level->archive();

    $levels = lessonsIndexProps($user)['levels'];

    expect(array_column($levels, 'key'))->toBe(['a1'])
        ->and(array_column($levels[0]['units'], 'key'))->toBe(['a1.u01'])
        ->and(array_column($levels[0]['units'][0]['lessons'], 'key'))->toBe(['a1.u01.l01']);
});

test('levels without lessons are listed after them as coming soon', function () {
    Level::factory()->code(CefrLevel::B1)->create();
    Level::factory()->code(CefrLevel::A2)->create();
    studyLesson('A1');

    $props = lessonsIndexProps(User::factory()->create());

    expect(array_column($props['levels'], 'code'))->toBe(['A1'])
        ->and(array_column($props['comingSoon'], 'code'))->toBe(['A2', 'B1'])
        ->and($props['comingSoon'][0])->toHaveKeys(['key', 'code', 'title'])
        ->and($props['comingSoon'][0])->not->toHaveKey('units');
});

test('a course with no lessons has no continue unit', function () {
    $props = lessonsIndexProps(User::factory()->create());

    expect($props['levels'])->toBe([])
        ->and($props['continueUnit'])->toBeNull();
});

test('the index shares its translations', function () {
    $props = lessonsIndexProps(User::factory()->create());

    expect($props['translations']['lessons']['head'])->toBe(__('lessons.head'))
        ->and($props['translations']['nav']['lessons'])->toBe('Lessons');
});

test('the index runs a fixed number of queries', function () {
    $user = User::factory()->create();
    seedA1Course();
    $this->actingAs($user)->get(route('lessons.index'))->assertOk();

    DB::enableQueryLog();
    $this->get(route('lessons.index'))->assertOk();
    $small = count(DB::getQueryLog());

    seedA1Course();
    foreach (range(1, 4) as $unit) {
        studyLesson('A2', $unit, 1);
    }
    DB::flushQueryLog();
    $this->get(route('lessons.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBe($small);
});

/*
 * Spec lesson-study, "Lessons index": a locked level is still listed, with
 * its units and lesson titles, and marked locked; the page shows them
 * without links.
 */

test('a locked level is listed with locked true and an unlocked one with false', function () {
    Level::factory()->code(CefrLevel::A1)->create();
    $user = User::factory()->create();
    studyLesson('A1');
    studyLesson('A2');

    $levels = lessonsIndexProps($user)['levels'];

    expect(array_column($levels, 'locked', 'code'))->toBe(['A1' => false, 'A2' => true])
        ->and($levels[1]['units'][0]['lessons'][0]['key'])->toBe('a2.u01.l01');
});

test('a manual unlock opens the level in the index', function () {
    Level::factory()->code(CefrLevel::A1)->create();
    $user = User::factory()->create();
    studyLesson('A1');
    unlockLevel($user, studyLesson('A2')->unit->level);

    expect(array_column(lessonsIndexProps($user)['levels'], 'locked', 'code'))->toBe(['A1' => false, 'A2' => false]);
});

test('coming-soon levels are never marked locked', function () {
    Level::factory()->code(CefrLevel::A1)->create();
    $user = User::factory()->create();
    studyLesson('A1');
    Level::factory()->code(CefrLevel::A2)->create();

    expect(lessonsIndexProps($user)['comingSoon'][0])->not->toHaveKey('locked');
});
