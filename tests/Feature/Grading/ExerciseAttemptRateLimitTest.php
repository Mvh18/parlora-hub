<?php

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

/*
 * The grading endpoint is an answer oracle: the limiter bounds how fast it
 * can be probed, per learner.
 */

beforeEach(function () {
    RateLimiter::clear('exercise-attempts');
    $this->exercise = Exercise::factory()->for(studyLesson())->multipleChoice()->create();
});

function answerOnce(User $user, Exercise $exercise): TestResponse
{
    return test()->actingAs($user)->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']]);
}

test('the 31st request in a minute is 429 with Retry-After and is not stored', function () {
    $user = User::factory()->create();

    foreach (range(1, 30) as $ignored) {
        answerOnce($user, $this->exercise)->assertCreated();
    }

    answerOnce($user, $this->exercise)
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    expect(ExerciseAttempt::query()->count())->toBe(30);
});

test('another learner is not affected', function () {
    $busy = User::factory()->create();
    $calm = User::factory()->create();

    foreach (range(1, 31) as $ignored) {
        answerOnce($busy, $this->exercise);
    }

    answerOnce($busy, $this->exercise)->assertTooManyRequests();
    answerOnce($calm, $this->exercise)->assertCreated();
});

test('the limit follows HUB_EXERCISE_ATTEMPTS_PER_MINUTE', function () {
    config()->set('hub.exercise_attempts_per_minute', 2);
    $user = User::factory()->create();

    answerOnce($user, $this->exercise)->assertCreated();
    answerOnce($user, $this->exercise)->assertCreated();
    answerOnce($user, $this->exercise)->assertTooManyRequests();
});

test('the limit is documented and read only in config', function () {
    expect(config('hub.exercise_attempts_per_minute'))->toBe(30)
        ->and((string) file_get_contents(base_path('.env.example')))->toContain('HUB_EXERCISE_ATTEMPTS_PER_MINUTE=30');
});

test('the self-assessment endpoint shares the limiter', function () {
    config()->set('hub.exercise_attempts_per_minute', 1);
    $user = User::factory()->create();
    $attempt = ExerciseAttempt::factory()->for($user)->for(Exercise::factory()->for(studyLesson())->writing())->awaitingSelfAssessment()->create();

    $url = route('exercise-attempts.self-assessment.store', $attempt->id);
    $this->actingAs($user)->postJson($url, ['criteria' => ['task' => 5, 'grammar' => 5]])->assertOk();
    $this->actingAs($user)->postJson($url, ['criteria' => ['task' => 5, 'grammar' => 5]])->assertTooManyRequests();
});
