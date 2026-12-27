<?php

use App\Access\LevelAccess;
use App\Enums\LessonStatus;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\AudioFiles;

/*
 * Spec level-access, "Learners study only unlocked levels": every study route
 * answers 403 for content of a locked level, after route binding (404 stays
 * 404) and before validation, and writes nothing. A1 is the learner's
 * `initial` level; A2 stays locked unless a test unlocks it.
 */

beforeEach(function () {
    Storage::fake('content-audio');
    Storage::fake('learner-audio');
    RateLimiter::clear('exercise-attempts');

    studyLesson('A1');
    $this->lesson = studyLesson('A2');
    $this->learner = User::factory()->create();

    Storage::disk('content-audio')->put('a2/u01/dictation.mp3', str_repeat('a', 100));
    $this->writing = Exercise::factory()->for($this->lesson)->writing()->create(['key' => 'a2.u01.l01.w01']);
    $this->dictation = Exercise::factory()->for($this->lesson)->dictation()
        ->create(['key' => 'a2.u01.l01.d01', 'audio_path' => 'a2/u01/dictation.mp3']);
});

/**
 * Each protected route, called the way the app calls it.
 *
 * @return array<string, Closure(object, User): TestResponse>
 */
function studyRoutes(): array
{
    return [
        'lesson page' => fn (object $test, User $user) => $test->actingAs($user)->get(route('lessons.show', 'a2.u01.l01')),
        'complete' => fn (object $test, User $user) => $test->actingAs($user)->post(route('lessons.complete', 'a2.u01.l01')),
        'uncomplete' => fn (object $test, User $user) => $test->actingAs($user)->delete(route('lessons.uncomplete', 'a2.u01.l01')),
        'practice page' => fn (object $test, User $user) => $test->actingAs($user)->get(route('lessons.practice', 'a2.u01.l01')),
        'grading' => fn (object $test, User $user) => $test->actingAs($user)
            ->postJson(route('exercises.attempts.store', 'a2.u01.l01.w01'), ['text' => 'Hi Anna, I had a great weekend.']),
        'dictation audio' => fn (object $test, User $user) => $test->actingAs($user)->get(route('exercises.audio', 'a2.u01.l01.d01')),
    ];
}

test('a locked level is 403 on every study route', function (string $route) {
    studyRoutes()[$route]($this, $this->learner)->assertForbidden();
})->with(array_keys(studyRoutes()));

test('an unlocked level is open on every study route', function (string $route) {
    unlockLevel($this->learner, $this->lesson->unit->level);

    $status = studyRoutes()[$route]($this, $this->learner)->getStatusCode();

    expect($status)->toBeLessThan(400);
})->with(array_keys(studyRoutes()));

test('admins are learners too and get 403 without an unlock', function (string $route) {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'two_factor_confirmed_at' => now()])->save();

    studyRoutes()[$route]($this, $admin)->assertForbidden();
})->with(array_keys(studyRoutes()));

test('a locked lesson page records no visit', function () {
    $this->actingAs($this->learner)->get(route('lessons.show', 'a2.u01.l01'))->assertForbidden();

    expect(LessonProgress::query()->count())->toBe(0);
});

test('a locked lesson cannot be completed or taken back', function () {
    LessonProgress::factory()->for($this->learner)->for($this->lesson)->completed()->create();
    $other = studyLesson('A2', 1, 2);

    $this->actingAs($this->learner)->delete(route('lessons.uncomplete', $this->lesson->key))->assertForbidden();
    $this->actingAs($this->learner)->post(route('lessons.complete', $other->key))->assertForbidden();

    expect(LessonProgress::query()->sole()->status)->toBe(LessonStatus::Completed)
        ->and(LessonProgress::query()->where('lesson_id', $other->id)->exists())->toBeFalse();
});

test('a locked speaking upload stores no attempt and no recording', function () {
    Exercise::factory()->for($this->lesson)->speaking()->create(['key' => 'a2.u01.l01.s01']);

    $this->actingAs($this->learner)
        ->post(route('exercises.attempts.store', 'a2.u01.l01.s01'), ['audio' => AudioFiles::upload('webm', 'answer.webm')], ['Accept' => 'application/json'])
        ->assertForbidden();

    expect(ExerciseAttempt::query()->count())->toBe(0)
        ->and(Storage::disk('learner-audio')->allFiles())->toBe([]);
});

test('authorization comes before validation', function () {
    $this->actingAs($this->learner)
        ->postJson(route('exercises.attempts.store', 'a2.u01.l01.w01'), [])
        ->assertForbidden();

    Exercise::factory()->for($this->lesson)->speaking()->create(['key' => 'a2.u01.l01.s01']);

    $this->actingAs($this->learner)
        ->postJson(route('exercises.attempts.store', 'a2.u01.l01.s01'), [])
        ->assertForbidden();
});

test('archived content of a locked level is 404, not 403', function () {
    $archived = studyLesson('A2', 1, 2);
    $archived->archive();
    Exercise::factory()->for($this->lesson)->writing()->create(['key' => 'a2.u01.l01.w02'])->archive();

    $this->actingAs($this->learner)->get(route('lessons.show', $archived->key))->assertNotFound();
    $this->actingAs($this->learner)->post(route('lessons.complete', $archived->key))->assertNotFound();
    $this->actingAs($this->learner)->get(route('lessons.practice', $archived->key))->assertNotFound();
    $this->actingAs($this->learner)->postJson(route('exercises.attempts.store', 'a2.u01.l01.w02'), [])->assertNotFound();
});

test('a revoked level stops serving a pending self-assessment', function () {
    $access = app(LevelAccess::class);
    $level = $this->lesson->unit->level;
    unlockLevel($this->learner, $level);

    $attempt = ExerciseAttempt::factory()->for($this->learner)->for($this->writing)->awaitingSelfAssessment()->create();
    $url = route('exercise-attempts.self-assessment.show', $attempt->id);

    $this->actingAs($this->learner)->getJson($url)->assertOk();

    $access->revokeManual($this->learner, $level);

    $response = $this->actingAs($this->learner)->getJson($url)->assertForbidden();

    expect($response->json())->toHaveKey('message')
        ->not->toHaveKey('rubric')
        ->not->toHaveKey('model_answer');
});

test('content of the unlocked first level stays open', function () {
    $this->actingAs($this->learner)->get(route('lessons.show', 'a1.u01.l01'))->assertOk();
    $this->actingAs($this->learner)->get(route('lessons.practice', 'a1.u01.l01'))->assertOk();
});
