<?php

use App\Enums\AttemptStatus;
use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\AudioFiles;

/*
 * Speaking is answered with a recording in the same multipart request as the
 * attempt, validated by the type the server detects, and scored by the learner.
 */

beforeEach(function () {
    Storage::fake('learner-audio');

    // A1 exists before any learner registers, so every learner gets it as
    // their `initial` level (spec level-access).
    Level::factory()->code(CefrLevel::A1)->create();
});

function speakingExercise(): Exercise
{
    return Exercise::factory()->for(studyLesson())->speaking()->create(['key' => 'a1.u01.l01.s01']);
}

/** Multipart POST of a speaking answer. */
function postRecording(object $test, User $user, Exercise $exercise, mixed $audio): TestResponse
{
    return $test->actingAs($user)->post(
        route('exercises.attempts.store', $exercise->key),
        $audio === null ? [] : ['audio' => $audio],
        ['Accept' => 'application/json'],
    );
}

test('each container is accepted and stored under the detected extension', function (string $container) {
    $user = User::factory()->create();

    postRecording($this, $user, speakingExercise(), AudioFiles::upload($container, 'whatever.bin'))
        ->assertCreated()
        ->assertJson(['attempt' => ['status' => 'awaiting_self_assessment', 'score' => null, 'is_correct' => null]])
        ->assertJsonCount(2, 'rubric');

    $attempt = ExerciseAttempt::query()->sole();
    expect($attempt->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
        ->and($attempt->audio_path)->toMatch("#^{$user->id}/[0-9a-z]{26}\\.{$container}\$#")
        ->and($attempt->answer)->toBe(['audio_path' => $attempt->audio_path]);

    Storage::disk('learner-audio')->assertExists($attempt->audio_path);
})->with(array_keys(AudioFiles::CONTAINERS));

test('the stored path is generated and ignores the client file name', function () {
    $user = User::factory()->create();

    postRecording($this, $user, speakingExercise(), AudioFiles::upload('webm', '../../etc/passwd.mp4'))->assertCreated();

    $path = ExerciseAttempt::query()->sole()->audio_path;
    expect($path)->not->toContain('passwd')
        ->and($path)->toEndWith('.webm');
    expect(Storage::disk('learner-audio')->allFiles())->toBe([$path]);
});

test('two recordings never share a path', function () {
    $user = User::factory()->create();
    $exercise = speakingExercise();

    postRecording($this, $user, $exercise, AudioFiles::upload('webm'))->assertCreated();
    postRecording($this, $user, $exercise, AudioFiles::upload('webm'))->assertCreated();

    expect(ExerciseAttempt::query()->pluck('audio_path')->unique())->toHaveCount(2)
        ->and(Storage::disk('learner-audio')->allFiles())->toHaveCount(2);
});

test('a text file renamed to .webm is 422 and nothing is written', function () {
    postRecording($this, User::factory()->create(), speakingExercise(), AudioFiles::disguised())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect(ExerciseAttempt::query()->count())->toBe(0)
        ->and(Storage::disk('learner-audio')->allFiles())->toBe([]);
});

test('a recording over the configured size is 422 and nothing is written', function () {
    config(['hub.learner_audio_max_kb' => 1]);

    postRecording($this, User::factory()->create(), speakingExercise(), AudioFiles::upload('webm', padding: 2048))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect(ExerciseAttempt::query()->count())->toBe(0)
        ->and(Storage::disk('learner-audio')->allFiles())->toBe([]);
});

test('a missing recording is 422 and nothing is written', function () {
    postRecording($this, User::factory()->create(), speakingExercise(), null)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('an audio field that is not a file is 422', function () {
    $this->actingAs(User::factory()->create())
        ->postJson(route('exercises.attempts.store', speakingExercise()->key), ['audio' => 'a/b.webm', 'audio_path' => '1/01ARZ3NDEKTSV4RRFFQ69G5FAV.webm'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect(ExerciseAttempt::query()->count())->toBe(0);
});

test('the recording is removed when the attempt cannot be stored', function () {
    ExerciseAttempt::creating(fn () => throw new RuntimeException('database down'));

    $this->withoutExceptionHandling();

    expect(fn () => postRecording($this, User::factory()->create(), speakingExercise(), AudioFiles::upload('webm')))
        ->toThrow(RuntimeException::class, 'database down');

    expect(Storage::disk('learner-audio')->allFiles())->toBe([]);
});

test('step two reuses the self-assessment of writing', function () {
    $user = User::factory()->create();

    $exercise = speakingExercise();

    postRecording($this, $user, $exercise, AudioFiles::upload('mp4'))->assertCreated();
    $attempt = ExerciseAttempt::query()->sole();
    $criteria = collect($exercise->content->rubric)->mapWithKeys(fn ($criterion) => [$criterion->key => $criterion->max_points])->all();

    $this->actingAs($user)
        ->postJson(route('exercise-attempts.self-assessment.store', $attempt->id), ['criteria' => $criteria])
        ->assertOk()
        ->assertJson(['attempt' => ['status' => 'self_assessed', 'score' => 100]]);

    expect($attempt->fresh()->audio_path)->toBe($attempt->audio_path);
});

test('guests are redirected to the login page', function () {
    $this->post(route('exercises.attempts.store', speakingExercise()->key), ['audio' => AudioFiles::upload('webm')])
        ->assertRedirect(route('login'));
});
