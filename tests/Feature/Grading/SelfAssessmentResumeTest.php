<?php

use App\Enums\AttemptStatus;
use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/*
 * A learner who left a writing or speaking attempt before scoring it gets
 * the rubric step back: the same payload step one returned, for their own
 * pending attempt only.
 */

function pendingWriting(User $user, array $exercise = []): ExerciseAttempt
{
    return ExerciseAttempt::factory()
        ->for($user)
        ->for(Exercise::factory()->for(studyLesson())->writing()->create($exercise))
        ->awaitingSelfAssessment()
        ->create(['feedback' => ['word_count' => 30, 'within_word_limits' => false]]);
}

function resumeUrl(ExerciseAttempt|int $attempt): string
{
    return route('exercise-attempts.self-assessment.show', $attempt instanceof ExerciseAttempt ? $attempt->id : $attempt);
}

beforeEach(function () {
    RateLimiter::clear('exercise-attempts');

    // A1 exists before any learner registers, so every learner gets it as
    // their `initial` level (spec level-access).
    Level::factory()->code(CefrLevel::A1)->create();
});

test('the owner gets the rubric, the model answer and the word-count feedback back', function () {
    $user = User::factory()->create();
    $attempt = pendingWriting($user);

    $this->actingAs($user)
        ->getJson(resumeUrl($attempt))
        ->assertOk()
        ->assertExactJson([
            'attempt' => ['id' => $attempt->id, 'status' => 'awaiting_self_assessment', 'score' => null, 'is_correct' => null],
            'rubric' => array_map(fn ($criterion) => $criterion->toArray(), $attempt->exercise->content->rubric),
            'model_answer' => 'Hi Anna, I had a great weekend...',
            'feedback' => ['word_count' => 30, 'within_word_limits' => false],
            'explanation' => null,
        ])
        ->assertJsonPath('rubric.0.key', 'task');
});

test('it matches what step one returned', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for(studyLesson())->writing()->create();

    $stepOne = $this->actingAs($user)
        ->postJson(route('exercises.attempts.store', $exercise->key), ['text' => 'Hi Anna, I had a great weekend.'])
        ->assertCreated()
        ->json();

    $this->actingAs($user)
        ->getJson(resumeUrl($stepOne['attempt']['id']))
        ->assertOk()
        ->assertExactJson($stepOne);
});

test('the explanation follows the theory locale and falls back to English', function () {
    $spanish = User::factory()->create(['theory_locale' => 'es']);
    $translated = pendingWriting($spanish, ['explanation' => ['en' => 'Use the past.', 'es' => 'Usa el pasado.']]);
    $englishOnly = pendingWriting($spanish, ['explanation' => ['en' => 'Only English here.']]);

    $this->actingAs($spanish)->getJson(resumeUrl($translated))->assertJsonPath('explanation', 'Usa el pasado.');
    $this->actingAs($spanish)->getJson(resumeUrl($englishOnly))->assertJsonPath('explanation', 'Only English here.');
});

test('a speaking attempt without a model answer answers null', function () {
    $user = User::factory()->create();
    $attempt = ExerciseAttempt::factory()
        ->for($user)
        ->for(Exercise::factory()->for(studyLesson())->speaking()->create())
        ->awaitingSelfAssessment()
        ->create();

    $this->actingAs($user)
        ->getJson(resumeUrl($attempt))
        ->assertOk()
        ->assertJsonPath('model_answer', null)
        ->assertJsonCount(2, 'rubric');
});

test("another learner's attempt is 404", function () {
    $attempt = pendingWriting(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->getJson(resumeUrl($attempt))
        ->assertNotFound()
        ->assertJsonMissingPath('rubric');
});

test('an unknown attempt is 404', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(resumeUrl(999999))
        ->assertNotFound();
});

test('a self-assessed attempt is 409 and unchanged', function () {
    $user = User::factory()->create();
    $attempt = ExerciseAttempt::factory()
        ->for($user)
        ->for(Exercise::factory()->for(studyLesson())->writing()->create())
        ->selfAssessed()
        ->create();

    $this->actingAs($user)
        ->getJson(resumeUrl($attempt))
        ->assertStatus(409)
        ->assertJsonMissingPath('rubric');

    $fresh = $attempt->fresh();
    expect($fresh->status)->toBe(AttemptStatus::SelfAssessed)
        ->and($fresh->score)->toBe(80);
});

test('an auto-graded attempt is 409', function () {
    $user = User::factory()->create();
    $attempt = ExerciseAttempt::factory()->for($user)->for(Exercise::factory()->for(studyLesson()))->create();

    $this->actingAs($user)
        ->getJson(resumeUrl($attempt))
        ->assertStatus(409)
        ->assertJsonMissingPath('expected');
});

test('reading leaves the pending attempt as it was', function () {
    $user = User::factory()->create();
    $attempt = pendingWriting($user);
    $before = $attempt->fresh()->getAttributes();

    $this->actingAs($user)->getJson(resumeUrl($attempt))->assertOk();
    $this->actingAs($user)->getJson(resumeUrl($attempt))->assertOk();

    expect($attempt->fresh()->getAttributes())->toBe($before);
});

test('it shares the exercise-attempts rate limit', function () {
    config(['hub.exercise_attempts_per_minute' => 2]);
    $user = User::factory()->create();
    $attempt = pendingWriting($user);

    $this->actingAs($user)->getJson(resumeUrl($attempt))->assertOk();
    $this->actingAs($user)->getJson(resumeUrl($attempt))->assertOk();
    $this->actingAs($user)->getJson(resumeUrl($attempt))
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});

test('a non-numeric id is 404', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/exercise-attempts/abc/self-assessment')
        ->assertNotFound();
});

test('guests are refused', function () {
    $attempt = pendingWriting(User::factory()->create());

    $this->getJson(resumeUrl($attempt))->assertUnauthorized();
    $this->get(resumeUrl($attempt))->assertRedirect(route('login'));
});
