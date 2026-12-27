<?php

use App\Enums\CefrLevel;
use App\Enums\LessonStatus;
use App\Enums\VocabularyKind;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use App\Models\VocabularyItem;
use App\Study\StudyProgress;
use Inertia\Testing\AssertableInertia;

/*
 * /lessons/{key}: the lesson page, its progress side effect and the
 * previous/next links.
 */

// A1 exists before any learner registers, so every learner gets it as their
// `initial` level (spec level-access).
beforeEach(fn () => Level::factory()->code(CefrLevel::A1)->create());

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
                ->where('vocabulary', [])
                ->where('passages', [])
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

test('the shipped a1.u01.l02 lesson carries its 17 vocabulary items in order', function () {
    $this->artisan('content:import', ['--path' => base_path('content')])->assertExitCode(0);

    $keys = array_map(fn (int $n) => sprintf('a1.u01.l02.v%02d', $n), range(1, 17));

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l02'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lesson.vocabulary', 17)
            ->where('lesson.vocabulary', fn ($items) => collect($items)->pluck('key')->all() === $keys)
            ->has('lesson.vocabulary.0', fn (AssertableInertia $item) => $item
                ->where('key', 'a1.u01.l02.v01')
                ->where('term', 'hello')
                ->where('kind', 'word')
                ->where('meaning', ['en' => 'a word you say when you meet someone', 'es' => 'hola'])
                ->where('example', "Hello, I'm Anna.")));
});

test('vocabulary skips archived items, follows position order and keeps only filled meanings', function () {
    $lesson = studyLesson();
    VocabularyItem::factory()->for($lesson)->create([
        'key' => 'a1.u01.l01.v02', 'term' => 'second', 'position' => 2,
        'meaning' => ['en' => 'the second one'], 'example' => null,
        'kind' => VocabularyKind::PhrasalVerb,
    ]);
    VocabularyItem::factory()->for($lesson)->create(['key' => 'a1.u01.l01.v01', 'term' => 'first', 'position' => 1]);
    VocabularyItem::factory()->for($lesson)->create(['key' => 'a1.u01.l01.v03', 'position' => 3])->archive();
    VocabularyItem::factory()->for(studyLesson('A1', 1, 2))->create(['key' => 'a1.u01.l02.v01']);

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', $lesson->key))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lesson.vocabulary', 2)
            ->where('lesson.vocabulary.0.term', 'first')
            ->has('lesson.vocabulary.1', fn (AssertableInertia $item) => $item
                ->where('key', 'a1.u01.l01.v02')
                ->where('term', 'second')
                ->where('kind', 'phrasal_verb')
                ->where('meaning', ['en' => 'the second one'])
                ->where('example', null)));
});

test('a lesson without vocabulary sends an empty list', function () {
    studyLesson();

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.vocabulary', []));
});

test('the page counts the lesson exercises answered and carries no exercise', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    $answered = Exercise::factory()->for($lesson)->multipleChoice()->create(['position' => 1]);
    Exercise::factory()->for($lesson)->fillGap()->create(['position' => 2]);
    ExerciseAttempt::factory()->for($user)->for($answered)->create();

    $this->actingAs($user)
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('practice', ['answered' => 1, 'total' => 2])
            ->missing('exercises')
            ->missing('lesson.exercises'));
});

test('a lesson without exercises counts none', function () {
    studyLesson();

    $this->actingAs(User::factory()->create())
        ->get(route('lessons.show', 'a1.u01.l01'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('practice', ['answered' => 0, 'total' => 0]));
});
