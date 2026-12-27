<?php

use App\Enums\AttemptStatus;
use App\Enums\CefrLevel;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;

/*
 * POST /exercises/{key}/attempts: grading happens here and only here.
 */

// A1 exists before any learner registers, so every learner gets it as their
// `initial` level (spec level-access).
beforeEach(fn () => Level::factory()->code(CefrLevel::A1)->create());

/** A multiple-choice exercise (`b` is right) in the default lesson. */
function gradableExercise(array $attributes = []): Exercise
{
    return Exercise::factory()->for(studyLesson())->multipleChoice()->create([
        'key' => 'a1.u01.l01.e01',
        'explanation' => ['en' => 'The subject "she" takes "is".', 'es' => 'El sujeto "she" lleva "is".'],
        ...$attributes,
    ]);
}

test('it grades the answer, stores the attempt and returns the result', function () {
    $user = User::factory()->create();
    $exercise = gradableExercise();

    $this->actingAs($user)
        ->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])
        ->assertCreated()
        ->assertJson([
            'attempt' => ['status' => 'graded', 'score' => 100, 'is_correct' => true],
            'explanation' => 'The subject "she" takes "is".',
        ])
        ->assertJsonStructure(['attempt' => ['id'], 'items', 'expected']);

    $attempt = ExerciseAttempt::query()->sole();
    expect($attempt->user_id)->toBe($user->id)
        ->and($attempt->exercise_id)->toBe($exercise->id)
        ->and($attempt->status)->toBe(AttemptStatus::Graded)
        ->and($attempt->answer)->toBe(['selected' => ['b']]);
});

test('a wrong answer is stored too and reveals the expected one', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', gradableExercise()->key), ['selected' => ['a']])
        ->assertCreated()
        ->assertJson(['attempt' => ['score' => 0, 'is_correct' => false]]);

    expect(ExerciseAttempt::query()->count())->toBe(1);
});

test('answering twice keeps both attempts', function () {
    $user = User::factory()->create();
    $exercise = gradableExercise();

    $this->actingAs($user)->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['a']])->assertCreated();
    $this->actingAs($user)->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])->assertCreated();

    expect(ExerciseAttempt::query()->count())->toBe(2);
});

test('the explanation follows the theory locale and falls back to English', function () {
    $exercise = gradableExercise();
    $spanish = User::factory()->create(['theory_locale' => 'es']);

    $this->actingAs($spanish)
        ->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])
        ->assertJsonPath('explanation', 'El sujeto "she" lleva "is".');

    $english = Exercise::factory()->for($exercise->lesson)->multipleChoice()->create([
        'explanation' => ['en' => 'Only English here.'],
    ]);

    $this->actingAs($spanish)
        ->postJson(route('exercises.attempts.store', $english->key), ['selected' => ['b']])
        ->assertJsonPath('explanation', 'Only English here.');
});

test('an exercise without explanation answers null', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', gradableExercise(['explanation' => null])->key), ['selected' => ['b']])
        ->assertCreated()
        ->assertJsonPath('explanation', null);
});

test('guests are refused', function () {
    $exercise = gradableExercise();

    $this->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])->assertUnauthorized();

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('unverified learners are refused', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->postJson(route('exercises.attempts.store', gradableExercise()->key), ['selected' => ['b']])
        ->assertForbidden();
});

test('unknown, archived and out-of-course exercises are 404', function () {
    $user = User::factory()->create();
    $archived = gradableExercise(['key' => 'a1.u01.l01.e02']);
    $archived->archive();

    $archivedLesson = Exercise::factory()->for(studyLesson('A1', 1, 2))->create(['key' => 'a1.u01.l02.e01']);
    $archivedLesson->lesson->archive();

    $archivedUnit = Exercise::factory()->for(studyLesson('A1', 2, 1))->create(['key' => 'a1.u02.l01.e01']);
    $archivedUnit->lesson->unit->archive();

    $archivedLevel = Exercise::factory()->for(studyLesson('A2', 1, 1))->create(['key' => 'a2.u01.l01.e01']);
    $archivedLevel->lesson->unit->level->archive();

    foreach (['a1.u09.l09.e09', $archived->key, $archivedLesson->key, $archivedUnit->key, $archivedLevel->key] as $key) {
        $this->actingAs($user)->postJson(route('exercises.attempts.store', $key), ['selected' => ['b']])->assertNotFound();
    }

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('a malformed answer is 422 naming the field and stores nothing', function () {
    $user = User::factory()->create();
    $exercise = gradableExercise();

    $this->actingAs($user)
        ->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['zzz']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('selected.0');

    $this->actingAs($user)
        ->postJson(route('exercises.attempts.store', $exercise->key), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('selected');

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('a dictation without audio is 422 and stores nothing', function () {
    $exercise = Exercise::factory()->for(studyLesson())->dictation()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', $exercise->key), ['text' => 'The weather is lovely today.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('exercise');

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('a dictation with audio is graded', function () {
    $exercise = Exercise::factory()->for(studyLesson())->dictation()->withAudio()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', $exercise->key), ['text' => 'the weather is lovely today'])
        ->assertCreated()
        ->assertJsonPath('attempt.score', 100);
});

test('a speaking answer needs the recording and is 422 without it', function () {
    $exercise = Exercise::factory()->for(studyLesson())->speaking()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', $exercise->key), ['audio_path' => '1/01ARZ3NDEKTSV4RRFFQ69G5FAV.webm'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('the learner cannot choose the score, the owner or the status', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $exercise = gradableExercise();

    $this->actingAs($user)->postJson(route('exercises.attempts.store', $exercise->key), [
        'selected' => ['a'],
        'score' => 100,
        'is_correct' => true,
        'user_id' => $other->id,
        'status' => 'self_assessed',
    ])->assertCreated()->assertJsonPath('attempt.score', 0);

    $attempt = ExerciseAttempt::query()->sole();
    expect($attempt->user_id)->toBe($user->id)
        ->and($attempt->status)->toBe(AttemptStatus::Graded)
        ->and($attempt->answer)->toBe(['selected' => ['a']]);
});

test('the response reveals only the exercise just answered', function () {
    $answered = gradableExercise();
    $other = Exercise::factory()->for($answered->lesson)->fillGap()->create([
        'explanation' => 'This explanation belongs to another exercise.',
    ]);

    $response = $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', $answered->key), ['selected' => ['b']])
        ->assertCreated();

    expect($response)->toRevealNoSolutionOf($other);
});

test('every auto-graded type answers with items and the expected answer', function () {
    $user = User::factory()->create();
    $cases = [
        ['fill_gap', ['answers' => ['g1' => 'goes', 'g2' => 'gets']]],
        ['reorder', ['order' => ['t1', 't2', 't3']]],
        ['matching', ['pairs' => [['l1', 'r1'], ['l2', 'r2']]]],
        ['transformation', ['text' => 'I have been learning English for three years.']],
    ];

    foreach ($cases as [$type, $answer]) {
        $exercise = Exercise::factory()->for(studyLesson())->ofType(ExerciseType::from($type))->create();

        $this->actingAs($user)
            ->postJson(route('exercises.attempts.store', $exercise->key), $answer)
            ->assertCreated()
            ->assertJsonPath('attempt.score', 100)
            ->assertJsonStructure(['items', 'expected']);
    }
});

test('answering does not touch the lesson progress', function () {
    $user = User::factory()->create();
    $exercise = gradableExercise();

    $this->actingAs($user)->postJson(route('exercises.attempts.store', $exercise->key), ['selected' => ['b']])->assertCreated();

    expect(LessonProgress::query()->count())->toBe(0);
});
