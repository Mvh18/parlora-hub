<?php

use App\Enums\LessonStatus;
use App\Models\LessonProgress;
use App\Models\User;
use App\Study\StudyProgress;
use Inertia\Testing\AssertableInertia;

/*
 * /lessons/{key}: the lesson page, its progress side effect and the
 * previous/next links.
 */

test('guests are redirected to the login page', function () {
    studyLesson();

    $this->get(route('lessons.show', 'a1.u01.l01'))->assertRedirect(route('login'));
});

test('it renders the lesson page with its level, unit, type and title', function () {
    $lesson = studyLesson();
    $lesson->update(['title' => 'To be']);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('lessons/show')
            ->has('lesson', fn (AssertableInertia $props) => $props
                ->where('key', 'a1.u01.l01')
                ->where('type', 'grammar')
                ->where('title', 'To be')
                ->has('theory.en')
                ->where('status', 'in_progress')
                ->where('unit.position', 1)
                ->has('unit.title')
                ->where('level.code', 'A1')
                ->has('level.title'))
            ->where('theoryLocale', 'en'));
});

test('unknown and archived keys return 404', function () {
    $user = User::factory()->create();
    studyLesson('A1', 1, 2)->archive();

    $this->actingAs($user)->get(route('lessons.show', 'a1.u09.l09'))->assertNotFound();
    $this->actingAs($user)->get(route('lessons.show', 'a1.u01.l02'))->assertNotFound();
});

test('a lesson of an archived unit or level returns 404', function () {
    $user = User::factory()->create();
    studyLesson('A1', 2, 1)->unit->archive();
    studyLesson('A2', 1, 1)->unit->level->archive();

    $this->actingAs($user)->get(route('lessons.show', 'a1.u02.l01'))->assertNotFound();
    $this->actingAs($user)->get(route('lessons.show', 'a2.u01.l01'))->assertNotFound();
});

test('the first visit records the lesson as in progress', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();

    $this->actingAs($user)->get(route('lessons.show', $lesson->key))->assertOk();

    $row = LessonProgress::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)->sole();
    expect($row->status)->toBe(LessonStatus::InProgress)
        ->and($row->last_viewed_at)->not->toBeNull();
});

test('reopening a completed lesson keeps it completed', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    (new StudyProgress($user))->complete($lesson);

    $this->actingAs($user)
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.status', 'completed'));

    expect(LessonProgress::query()->sole()->status)->toBe(LessonStatus::Completed);
});

test('the theory comes in every available locale', function () {
    $lesson = studyLesson();
    $lesson->update(['theory' => ['en' => '# English', 'es' => '# Español']]);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lesson.theory', ['en' => '# English', 'es' => '# Español'])
            ->where('theoryLocale', 'en'));
});

test('a lesson with only English theory carries only English', function () {
    $lesson = studyLesson();
    $lesson->update(['theory' => ['en' => '# English']]);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.theory', ['en' => '# English']));
});

test('the page carries the learner theory locale', function () {
    $user = User::factory()->create();
    $user->forceFill(['theory_locale' => 'es'])->save();
    studyLesson();

    $this->actingAs($user)
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('theoryLocale', 'es'));
});

test('previous and next cross unit boundaries', function () {
    foreach ([1, 2] as $unit) {
        foreach ([1, 2, 3, 4] as $position) {
            studyLesson('A1', $unit, $position);
        }
    }

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l04'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous.key', 'a1.u01.l03')
            ->where('next.key', 'a1.u02.l01')
            ->has('next.title'));
});

test('the edges of a level have no previous or next link', function () {
    foreach ([1, 2] as $unit) {
        studyLesson('A1', $unit, 1);
    }
    studyLesson('A2', 1, 1);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('previous', null)->where('next.key', 'a1.u02.l01'));

    $this->actingAs($user)
        ->get(route('lessons.show', 'a1.u02.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('previous.key', 'a1.u01.l01')->where('next', null));
});

test('archived lessons are skipped by previous and next', function () {
    studyLesson('A1', 1, 1);
    studyLesson('A1', 1, 2)->archive();
    studyLesson('A1', 1, 3);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('next.key', 'a1.u01.l03'));
});
