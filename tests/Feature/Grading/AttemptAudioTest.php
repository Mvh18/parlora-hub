<?php

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AudioFiles;

/*
 * Recordings are private: only the owner plays them back, and they are
 * deleted with the account.
 */

beforeEach(function () {
    Storage::fake('learner-audio');
});

function recordedAttempt(User $user, string $container = 'webm'): ExerciseAttempt
{
    $exercise = Exercise::query()->where('key', 'a1.u01.l01.s01')->first()
        ?? Exercise::factory()->for(studyLesson())->speaking()->create(['key' => 'a1.u01.l01.s01']);
    $path = "{$user->id}/01arz3ndektsv4rrffq69g5fav.{$container}";
    Storage::disk('learner-audio')->put($path, AudioFiles::bytes($container));

    return ExerciseAttempt::factory()->for($user)->for($exercise)->awaitingSelfAssessment()->create([
        'answer' => ['audio_path' => $path],
        'audio_path' => $path,
    ]);
}

test('the owner plays the recording back with its audio type', function (string $container, string $type) {
    $user = User::factory()->create();
    $attempt = recordedAttempt($user, $container);

    $this->actingAs($user)
        ->get(route('exercise-attempts.audio', $attempt->id))
        ->assertOk()
        ->assertHeader('Content-Type', $type)
        ->assertHeader('Accept-Ranges', 'bytes');
})->with([
    'webm' => ['webm', 'audio/webm'],
    'ogg' => ['ogg', 'audio/ogg'],
    'mp4' => ['mp4', 'audio/mp4'],
    'wav' => ['wav', 'audio/wav'],
]);

test('another learner gets 404', function () {
    $attempt = recordedAttempt(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('exercise-attempts.audio', $attempt->id))
        ->assertNotFound();
});

test('an attempt without a recording is 404', function () {
    $user = User::factory()->create();
    $attempt = ExerciseAttempt::factory()->for($user)->create();

    $this->actingAs($user)->get(route('exercise-attempts.audio', $attempt->id))->assertNotFound();
});

test('a missing file is 404', function () {
    $user = User::factory()->create();
    $attempt = recordedAttempt($user);
    Storage::disk('learner-audio')->delete($attempt->audio_path);

    $this->actingAs($user)->get(route('exercise-attempts.audio', $attempt->id))->assertNotFound();
});

test('an unknown attempt is 404', function () {
    $this->actingAs(User::factory()->create())->get(route('exercise-attempts.audio', 999999))->assertNotFound();
});

test('guests are redirected to the login page', function () {
    $attempt = recordedAttempt(User::factory()->create());

    $this->get(route('exercise-attempts.audio', $attempt->id))->assertRedirect(route('login'));
});

test('deleting an account removes its recordings and rows, and only its own', function () {
    $leaving = User::factory()->create();
    $staying = User::factory()->create();
    $gone = recordedAttempt($leaving);
    $kept = recordedAttempt($staying);

    $leaving->delete();

    Storage::disk('learner-audio')->assertMissing($gone->audio_path);
    Storage::disk('learner-audio')->assertExists($kept->audio_path);
    expect(Storage::disk('learner-audio')->directories())->toBe([(string) $staying->id])
        ->and(ExerciseAttempt::query()->pluck('id')->all())->toBe([$kept->id]);
});

test('a failed account deletion keeps the recordings', function () {
    $user = User::factory()->create();
    $attempt = recordedAttempt($user);
    // Registered after the model's own listeners, so it runs last and stops
    // the delete just before the query.
    User::deleting(fn () => throw new RuntimeException('delete failed'));

    expect(fn () => $user->delete())->toThrow(RuntimeException::class, 'delete failed');

    Storage::disk('learner-audio')->assertExists($attempt->audio_path);
    expect(User::query()->whereKey($user->id)->exists())->toBeTrue();
});

test('recordings stay until the transaction that deletes the account commits', function () {
    $user = User::factory()->create();
    $attempt = recordedAttempt($user);

    try {
        DB::transaction(function () use ($user) {
            $user->delete();

            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    Storage::disk('learner-audio')->assertExists($attempt->audio_path);
    expect(User::query()->whereKey($user->id)->exists())->toBeTrue();
});
