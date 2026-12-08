<?php

use App\Enums\AttemptStatus;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('the attempt statuses are graded, awaiting_self_assessment and self_assessed', function () {
    expect(AttemptStatus::values())->toBe(['graded', 'awaiting_self_assessment', 'self_assessed']);
});

describe('history', function () {
    test('two attempts at the same exercise keep two rows', function () {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->create();

        $wrong = ExerciseAttempt::factory()->for($user)->for($exercise)->wrong()->create();
        $right = ExerciseAttempt::factory()->for($user)->for($exercise)->create();

        expect(ExerciseAttempt::query()->whereBelongsTo($user)->whereBelongsTo($exercise)->count())->toBe(2)
            ->and($wrong->fresh()->is_correct)->toBeFalse()
            ->and($right->fresh()->is_correct)->toBeTrue();
    });

    test('the latest attempt is found by created_at then id, so a tie in the same second is settled', function () {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->create();
        $moment = now()->startOfSecond();

        ExerciseAttempt::factory()->for($user)->for($exercise)->wrong()->create(['created_at' => $moment]);
        $last = ExerciseAttempt::factory()->for($user)->for($exercise)->create(['created_at' => $moment]);

        $latest = $user->exerciseAttempts()->whereBelongsTo($exercise)->latest('created_at')->latest('id')->first();

        expect($latest->is($last))->toBeTrue();
    });

    test('another learner does not share the history', function () {
        $exercise = Exercise::factory()->create();
        $first = ExerciseAttempt::factory()->for($exercise)->create();
        ExerciseAttempt::factory()->for($exercise)->create();

        expect($first->user->exerciseAttempts)->toHaveCount(1);
    });
});

describe('what an attempt stores', function () {
    test('the answer and the feedback come back as arrays and the status as an enum', function () {
        $attempt = ExerciseAttempt::factory()->create([
            'answer' => ['selected' => ['b']],
            'feedback' => ['items' => [['id' => 'b', 'correct' => true]]],
            'status' => AttemptStatus::Graded,
        ])->fresh();

        expect($attempt->answer)->toBe(['selected' => ['b']])
            ->and($attempt->feedback)->toBe(['items' => [['id' => 'b', 'correct' => true]]])
            ->and($attempt->status)->toBe(AttemptStatus::Graded)
            ->and($attempt->score)->toBe(100)
            ->and($attempt->is_correct)->toBeTrue();
    });

    test('a self-assessed attempt waits with no score and no verdict', function () {
        $attempt = ExerciseAttempt::factory()->awaitingSelfAssessment()->create()->fresh();

        expect($attempt->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
            ->and($attempt->score)->toBeNull()
            ->and($attempt->is_correct)->toBeNull()
            ->and($attempt->feedback)->toBeNull()
            ->and($attempt->audio_path)->toBeNull();
    });

    test('a recording path is stored relative to the learner-audio disk', function () {
        $attempt = ExerciseAttempt::factory()->create(['audio_path' => '7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm']);

        expect($attempt->fresh()->audio_path)->toBe('7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm');
    });

    test('nothing sent by a request can set the score, status or owner by mass assignment', function (string $column, mixed $value) {
        expect(fn () => (new ExerciseAttempt)->fill([$column => $value]))->toThrow(MassAssignmentException::class)
            ->and(fn () => ExerciseAttempt::query()->create([$column => $value]))->toThrow(MassAssignmentException::class);
    })->with([
        'user' => ['user_id', 1],
        'exercise' => ['exercise_id', 1],
        'status' => ['status', 'graded'],
        'score' => ['score', 100],
        'verdict' => ['is_correct', true],
        'answer' => ['answer', ['selected' => ['b']]],
        'feedback' => ['feedback', []],
        'recording' => ['audio_path', 'x.webm'],
    ]);

    test('it belongs to its learner and its exercise, which list their attempts', function () {
        $attempt = ExerciseAttempt::factory()->create();

        expect($attempt->user->is(User::query()->find($attempt->user_id)))->toBeTrue()
            ->and($attempt->exercise->is(Exercise::query()->find($attempt->exercise_id)))->toBeTrue()
            ->and($attempt->user->exerciseAttempts->modelKeys())->toBe([$attempt->id])
            ->and($attempt->exercise->attempts->modelKeys())->toBe([$attempt->id]);
    });
});

describe('cascades', function () {
    test('deleting a learner deletes their attempts and nobody else’s', function () {
        $exercise = Exercise::factory()->create();
        $leaving = ExerciseAttempt::factory()->for($exercise)->create();
        ExerciseAttempt::factory()->for($leaving->user)->for($exercise)->wrong()->create();
        $staying = ExerciseAttempt::factory()->for($exercise)->create();

        $leaving->user->delete();

        expect(ExerciseAttempt::query()->pluck('id')->all())->toBe([$staying->id]);
    });

    test('deleting an exercise deletes its attempts', function () {
        $exercise = Exercise::factory()->create();
        ExerciseAttempt::factory()->count(2)->for($exercise)->create();
        $other = ExerciseAttempt::factory()->create();

        $exercise->delete();

        expect(ExerciseAttempt::query()->pluck('id')->all())->toBe([$other->id]);
    });
});

describe('the database', function () {
    test('rejects a score above 100', function () {
        expect(fn () => ExerciseAttempt::factory()->create(['score' => 101]))->toThrow(QueryException::class);
    });

    test('rejects a negative score', function () {
        expect(fn () => ExerciseAttempt::factory()->create(['score' => -1]))->toThrow(QueryException::class);
    });

    test('accepts the bounds and no score at all', function (?int $score) {
        $attempt = ExerciseAttempt::factory()->create(['score' => $score]);

        expect($attempt->fresh()->score)->toBe($score);
    })->with([0, 1, 99, 100, null]);

    test('rejects a status outside the enum, even when the model is bypassed', function () {
        $attempt = ExerciseAttempt::factory()->make();

        expect(fn () => DB::table('exercise_attempts')->insert([
            'user_id' => User::factory()->create()->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'status' => 'finished',
            'answer' => json_encode($attempt->answer),
        ]))->toThrow(QueryException::class);
    });

    test('indexes the history lookup by learner, exercise and time', function () {
        expect(Schema::hasIndex('exercise_attempts', ['user_id', 'exercise_id', 'created_at']))->toBeTrue();
    });
});
