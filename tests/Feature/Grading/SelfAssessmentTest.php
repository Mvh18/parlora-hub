<?php

use App\Enums\AttemptStatus;
use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Level;
use App\Models\User;

/*
 * Writing is scored by the learner in two steps: answer, then points per
 * criterion once the rubric and the model answer are on screen.
 */

// A1 exists before any learner registers, so every learner gets it as their
// `initial` level (spec level-access).
beforeEach(fn () => Level::factory()->code(CefrLevel::A1)->create());

function writingExercise(): Exercise
{
    return Exercise::factory()->for(studyLesson())->writing()->create(['key' => 'a1.u01.l01.w01']);
}

function wordsOf(int $count): string
{
    return implode(' ', array_fill(0, $count, 'word'));
}

describe('step one: the answer', function () {
    test('it stores the text without a score and reveals the rubric and the model answer', function () {
        $user = User::factory()->create();
        $exercise = writingExercise();

        $this->actingAs($user)
            ->postJson(route('exercises.attempts.store', $exercise->key), ['text' => wordsOf(80)])
            ->assertCreated()
            ->assertJson([
                'attempt' => ['status' => 'awaiting_self_assessment', 'score' => null, 'is_correct' => null],
                'model_answer' => 'Hi Anna, I had a great weekend...',
            ])
            ->assertJsonCount(2, 'rubric')
            ->assertJsonPath('rubric.0.key', 'task')
            ->assertJsonMissingPath('items');

        $attempt = ExerciseAttempt::query()->sole();
        expect($attempt->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
            ->and($attempt->score)->toBeNull()
            ->and($attempt->answer)->toBe(['text' => wordsOf(80)]);
    });

    test('the word count is recorded, inside or outside the limits, and never refuses', function (int $words, bool $inside) {
        $this->actingAs(User::factory()->create())
            ->postJson(route('exercises.attempts.store', writingExercise()->key), ['text' => wordsOf($words)])
            ->assertCreated()
            ->assertJsonPath('feedback.word_count', $words)
            ->assertJsonPath('feedback.within_word_limits', $inside);

        expect(ExerciseAttempt::query()->sole()->feedback)->toBe(['word_count' => $words, 'within_word_limits' => $inside]);
    })->with([
        'too short' => [10, false],
        'at the minimum' => [60, true],
        'at the maximum' => [120, true],
        'too long' => [121, false],
    ]);

    test('an empty text is 422', function () {
        $this->actingAs(User::factory()->create())
            ->postJson(route('exercises.attempts.store', writingExercise()->key), ['text' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('text');

        expect(ExerciseAttempt::query()->count())->toBe(0);
    });
});

describe('step two: the points', function () {
    function awaitingAttempt(User $user): ExerciseAttempt
    {
        return ExerciseAttempt::factory()->for($user)->for(writingExercise())->awaitingSelfAssessment()->create([
            'feedback' => ['word_count' => 80, 'within_word_limits' => true],
        ]);
    }

    test('the score is floor(100 x points / total) and the points are kept', function (array $criteria, int $score) {
        $user = User::factory()->create();
        $attempt = awaitingAttempt($user);

        $this->actingAs($user)
            ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), ['criteria' => $criteria])
            ->assertOk()
            ->assertJson(['attempt' => ['status' => 'self_assessed', 'score' => $score, 'is_correct' => null], 'criteria' => $criteria]);

        $fresh = $attempt->fresh();
        expect($fresh->status)->toBe(AttemptStatus::SelfAssessed)
            ->and($fresh->score)->toBe($score)
            ->and($fresh->is_correct)->toBeNull()
            ->and($fresh->feedback)->toEqual(['word_count' => 80, 'within_word_limits' => true, 'criteria' => $criteria]);
    })->with([
        'full marks' => [['task' => 5, 'grammar' => 5], 100],
        'nothing' => [['task' => 0, 'grammar' => 0], 0],
        'rounds down' => [['task' => 5, 'grammar' => 2], 70],
        'floors' => [['task' => 1, 'grammar' => 1], 20],
    ]);

    test('missing, unknown or out-of-range points are 422 and leave the attempt open', function (array $body) {
        $user = User::factory()->create();
        $attempt = awaitingAttempt($user);

        $this->actingAs($user)
            ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), $body)
            ->assertUnprocessable();

        expect($attempt->fresh()->status)->toBe(AttemptStatus::AwaitingSelfAssessment);
    })->with([
        'no criteria' => [[]],
        'a key missing' => [['criteria' => ['task' => 5]]],
        'an unknown key' => [['criteria' => ['task' => 5, 'grammar' => 5, 'spelling' => 1]]],
        'over max_points' => [['criteria' => ['task' => 6, 'grammar' => 5]]],
        'negative' => [['criteria' => ['task' => -1, 'grammar' => 5]]],
        'not a number' => [['criteria' => ['task' => 'lots', 'grammar' => 5]]],
        'a fraction' => [['criteria' => ['task' => 2.5, 'grammar' => 5]]],
    ]);

    test("another learner's attempt is 404 and stays untouched", function () {
        $owner = User::factory()->create();
        $attempt = awaitingAttempt($owner);

        $this->actingAs(User::factory()->create())
            ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), ['criteria' => ['task' => 5, 'grammar' => 5]])
            ->assertNotFound();

        expect($attempt->fresh()->status)->toBe(AttemptStatus::AwaitingSelfAssessment);
    });

    test('an unknown attempt is 404', function () {
        $this->actingAs(User::factory()->create())
            ->postJson(route('exercise-attempts.self-assessment.store', 999999), ['criteria' => ['task' => 5, 'grammar' => 5]])
            ->assertNotFound();
    });

    test('an attempt already assessed is 409 and keeps its score', function () {
        $user = User::factory()->create();
        $attempt = awaitingAttempt($user);
        $url = route('exercise-attempts.self-assessment.store', $attempt->id);

        $this->actingAs($user)->postJson($url, ['criteria' => ['task' => 1, 'grammar' => 1]])->assertOk();
        $this->actingAs($user)->postJson($url, ['criteria' => ['task' => 5, 'grammar' => 5]])->assertStatus(409);

        expect($attempt->fresh()->score)->toBe(20);
    });

    test('an auto-graded attempt cannot be self-assessed', function () {
        $user = User::factory()->create();
        $attempt = ExerciseAttempt::factory()->for($user)->create();

        $this->actingAs($user)
            ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), ['criteria' => ['task' => 5]])
            ->assertStatus(409);
    });

    test('guests are refused', function () {
        $attempt = awaitingAttempt(User::factory()->create());

        $this->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), ['criteria' => ['task' => 5, 'grammar' => 5]])
            ->assertUnauthorized();
    });

    test('the learner cannot change the status or the score directly', function () {
        $user = User::factory()->create();
        $attempt = awaitingAttempt($user);

        $this->actingAs($user)
            ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), [
                'criteria' => ['task' => 0, 'grammar' => 0],
                'score' => 100,
                'is_correct' => true,
            ])->assertOk()->assertJsonPath('attempt.score', 0);

        expect($attempt->fresh()->is_correct)->toBeNull();
    });
});
