<?php

use App\Enums\CefrLevel;
use App\Enums\LessonStatus;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use App\Study\StudyProgress;

/*
 * POST/DELETE /lessons/{key}/complete: the learner decides when a lesson is
 * done, and can take it back.
 */

// A1 exists before any learner registers, so every learner gets it as their
// `initial` level (spec level-access).
beforeEach(fn () => Level::factory()->code(CefrLevel::A1)->create());

test('guests are redirected to the login page', function () {
    $lesson = studyLesson();

    $this->post(route('lessons.complete', $lesson->key))->assertRedirect(route('login'));
    $this->delete(route('lessons.uncomplete', $lesson->key))->assertRedirect(route('login'));
});

test('a learner completes a lesson and is sent back', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();

    $this->actingAs($user)
        ->from(route('lessons.show', $lesson->key))
        ->post(route('lessons.complete', $lesson->key))
        ->assertRedirect(route('lessons.show', $lesson->key));

    $row = LessonProgress::query()->where('user_id', $user->id)->sole();
    expect($row->status)->toBe(LessonStatus::Completed)
        ->and($row->completed_at)->not->toBeNull();
});

test('completing twice is idempotent', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();

    $this->actingAs($user)->post(route('lessons.complete', $lesson->key));
    $first = LessonProgress::query()->sole()->completed_at;
    $this->travel(5)->minutes();
    $this->actingAs($user)->post(route('lessons.complete', $lesson->key))->assertRedirect();

    expect(LessonProgress::query()->count())->toBe(1)
        ->and(LessonProgress::query()->sole()->completed_at?->equalTo($first))->toBeTrue();
});

test('undo puts the lesson back in progress and is idempotent', function () {
    $user = User::factory()->create();
    $lesson = studyLesson();
    (new StudyProgress($user))->complete($lesson);

    $this->actingAs($user)->delete(route('lessons.uncomplete', $lesson->key))->assertRedirect();
    $this->actingAs($user)->delete(route('lessons.uncomplete', $lesson->key))->assertRedirect();

    $row = LessonProgress::query()->sole();
    expect($row->status)->toBe(LessonStatus::InProgress)
        ->and($row->completed_at)->toBeNull();
});

test('other learners are untouched', function () {
    $lesson = studyLesson();
    $other = User::factory()->create();
    (new StudyProgress($other))->complete($lesson);

    $this->actingAs(User::factory()->create())->post(route('lessons.complete', $lesson->key));
    $this->actingAs(User::factory()->create())->delete(route('lessons.uncomplete', $lesson->key));

    $row = LessonProgress::query()->where('user_id', $other->id)->sole();
    expect($row->status)->toBe(LessonStatus::Completed);
});

test('an archived lesson cannot be completed or undone', function () {
    $lesson = studyLesson();
    $lesson->archive();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('lessons.complete', $lesson->key))->assertNotFound();
    $this->actingAs($user)->delete(route('lessons.uncomplete', $lesson->key))->assertNotFound();
    expect(LessonProgress::query()->count())->toBe(0);
});
