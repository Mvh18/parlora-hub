<?php

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Lesson;
use App\Models\User;
use App\Study\Accuracy;
use App\Study\PracticeProgress;
use Illuminate\Support\Facades\DB;

/*
 * Practice accuracy: correct latest attempts over the active, auto-graded
 * exercises of a level or lesson.
 */

function practice(User $user): PracticeProgress
{
    return new PracticeProgress($user);
}

/** A multiple-choice exercise in the lesson (the default type). */
function practiceExercise(Lesson $lesson, ?callable $state = null): Exercise
{
    $factory = Exercise::factory()->for($lesson);

    return ($state ? $state($factory) : $factory)->create();
}

/** Records an attempt, `$minutesAgo` minutes in the past so the order is explicit. */
function practiceAttempt(User $user, Exercise $exercise, bool $correct, int $minutesAgo = 0): ExerciseAttempt
{
    $factory = ExerciseAttempt::factory()->for($user)->for($exercise);

    return ($correct ? $factory : $factory->wrong())->create([
        'created_at' => now()->subMinutes($minutesAgo),
    ]);
}

describe('levelAccuracy', function () {
    test('the last attempt wins', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $exercise = practiceExercise($lesson);

        practiceAttempt($user, $exercise, correct: true, minutesAgo: 10);
        practiceAttempt($user, $exercise, correct: false, minutesAgo: 5);

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->correct)->toBe(0)
            ->and($accuracy->answered)->toBe(1)
            ->and($accuracy->total)->toBe(1)
            ->and($accuracy->percentage)->toBe(0);
    });

    test('a later correct attempt replaces an earlier wrong one', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $exercise = practiceExercise($lesson);

        practiceAttempt($user, $exercise, correct: false, minutesAgo: 10);
        practiceAttempt($user, $exercise, correct: true, minutesAgo: 5);

        expect(practice($user)->levelAccuracy($lesson->unit->level)->percentage)->toBe(100);
    });

    test('unanswered counts as wrong', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $exercises = collect(range(1, 10))->map(fn () => practiceExercise($lesson));

        $exercises->take(8)->each(fn (Exercise $exercise) => practiceAttempt($user, $exercise, correct: true));
        practiceAttempt($user, $exercises[8], correct: false);

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy)->toBeInstanceOf(Accuracy::class)
            ->and($accuracy->correct)->toBe(8)
            ->and($accuracy->answered)->toBe(9)
            ->and($accuracy->total)->toBe(10)
            ->and($accuracy->percentage)->toBe(80);
    });

    test('the percentage is floored', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $exercises = collect(range(1, 3))->map(fn () => practiceExercise($lesson));

        practiceAttempt($user, $exercises[0], correct: true);
        practiceAttempt($user, $exercises[1], correct: true);

        expect(practice($user)->levelAccuracy($lesson->unit->level)->percentage)->toBe(66);
    });

    test('exercises of every lesson of the level are counted', function () {
        $user = User::factory()->create();
        $first = studyLesson('A1', 1, 1);
        $second = studyLesson('A1', 2, 1);

        practiceAttempt($user, practiceExercise($first), correct: true);
        practiceExercise($second);

        $accuracy = practice($user)->levelAccuracy($first->unit->level);

        expect($accuracy->correct)->toBe(1)
            ->and($accuracy->total)->toBe(2)
            ->and($accuracy->percentage)->toBe(50);
    });

    test('other levels are not mixed in', function () {
        $user = User::factory()->create();
        $a1 = studyLesson('A1');
        $a2 = studyLesson('A2');

        practiceAttempt($user, practiceExercise($a1), correct: true);
        practiceExercise($a2);

        expect(practice($user)->levelAccuracy($a1->unit->level)->percentage)->toBe(100)
            ->and(practice($user)->levelAccuracy($a2->unit->level)->percentage)->toBe(0);
    });

    test('writing, speaking and dictations without audio are excluded even with attempts', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        practiceAttempt($user, practiceExercise($lesson), correct: true);

        foreach (['writing', 'speaking', 'dictation'] as $type) {
            $excluded = practiceExercise($lesson, fn ($factory) => $factory->{$type}());
            practiceAttempt($user, $excluded, correct: false);
        }

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->total)->toBe(1)
            ->and($accuracy->answered)->toBe(1)
            ->and($accuracy->percentage)->toBe(100);
    });

    test('a dictation with audio is counted', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $dictation = practiceExercise($lesson, fn ($factory) => $factory->dictation()->withAudio());

        practiceAttempt($user, $dictation, correct: true);

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->total)->toBe(1)
            ->and($accuracy->correct)->toBe(1);
    });

    test('every other auto-graded type is counted', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        foreach (['multipleChoice', 'fillGap', 'reorder', 'matching', 'transformation'] as $type) {
            practiceExercise($lesson, fn ($factory) => $factory->{$type}());
        }

        expect(practice($user)->levelAccuracy($lesson->unit->level)->total)->toBe(5);
    });

    test('an archived exercise leaves total and correct', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $kept = practiceExercise($lesson);
        $archived = practiceExercise($lesson);

        practiceAttempt($user, $kept, correct: true);
        practiceAttempt($user, $archived, correct: true);
        $archived->archive();

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->total)->toBe(1)
            ->and($accuracy->correct)->toBe(1);
    });

    test('an archived lesson leaves total and correct', function () {
        $user = User::factory()->create();
        $kept = studyLesson('A1', 1, 1);
        $archived = studyLesson('A1', 1, 2);

        practiceAttempt($user, practiceExercise($kept), correct: false);
        practiceAttempt($user, practiceExercise($archived), correct: true);
        $archived->archive();

        $accuracy = practice($user)->levelAccuracy($kept->unit->level);

        expect($accuracy->total)->toBe(1)
            ->and($accuracy->correct)->toBe(0);
    });

    test('an archived unit leaves total and correct', function () {
        $user = User::factory()->create();
        $kept = studyLesson('A1', 1, 1);
        $archived = studyLesson('A1', 2, 1);

        practiceAttempt($user, practiceExercise($kept), correct: false);
        practiceAttempt($user, practiceExercise($archived), correct: true);
        $archived->unit->archive();

        $accuracy = practice($user)->levelAccuracy($kept->unit->level);

        expect($accuracy->total)->toBe(1)
            ->and($accuracy->correct)->toBe(0);
    });

    test('an archived level has nothing to grade', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        practiceAttempt($user, practiceExercise($lesson), correct: true);
        $level = $lesson->unit->level;
        $level->archive();

        $accuracy = practice($user)->levelAccuracy($level);

        expect($accuracy->total)->toBe(0)
            ->and($accuracy->percentage)->toBeNull();
    });

    test('other learners are ignored', function () {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $lesson = studyLesson();
        $exercise = practiceExercise($lesson);

        practiceAttempt($other, $exercise, correct: true);

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->correct)->toBe(0)
            ->and($accuracy->answered)->toBe(0)
            ->and($accuracy->total)->toBe(1);
    });

    test('the percentage is null when the level has no gradable exercises', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        practiceExercise($lesson, fn ($factory) => $factory->writing());

        $accuracy = practice($user)->levelAccuracy($lesson->unit->level);

        expect($accuracy->total)->toBe(0)
            ->and($accuracy->percentage)->toBeNull();
    });

    test('runs a single query', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        practiceAttempt($user, practiceExercise($lesson), correct: true);
        $level = $lesson->unit->level;

        DB::enableQueryLog();
        practice($user)->levelAccuracy($level);

        expect(DB::getQueryLog())->toHaveCount(1);
    });
});

describe('lessonAccuracies', function () {
    test('reports each active lesson keyed by id', function () {
        $user = User::factory()->create();
        $first = studyLesson('A1', 1, 1);
        $second = studyLesson('A1', 1, 2);
        $empty = studyLesson('A1', 1, 3);

        $exercise = practiceExercise($first);
        practiceAttempt($user, $exercise, correct: false, minutesAgo: 5);
        practiceAttempt($user, $exercise, correct: true);
        practiceExercise($second);
        practiceExercise($second);

        $accuracies = practice($user)->lessonAccuracies();

        expect($accuracies)->toHaveCount(3)
            ->and($accuracies[$first->id]->percentage)->toBe(100)
            ->and($accuracies[$second->id]->total)->toBe(2)
            ->and($accuracies[$second->id]->percentage)->toBe(0)
            ->and($accuracies[$empty->id]->total)->toBe(0)
            ->and($accuracies[$empty->id]->percentage)->toBeNull();
    });

    test('applies the same exclusions as the level figure', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        $archivedLesson = studyLesson('A1', 1, 2);

        practiceAttempt($user, practiceExercise($lesson), correct: true);
        practiceAttempt($user, practiceExercise($lesson, fn ($factory) => $factory->writing()), correct: true);
        practiceExercise($lesson, fn ($factory) => $factory->dictation());
        practiceExercise($archivedLesson);
        $archivedLesson->archive();

        $accuracies = practice($user)->lessonAccuracies();

        expect($accuracies)->toHaveCount(1)
            ->and($accuracies[$lesson->id]->total)->toBe(1)
            ->and($accuracies[$lesson->id]->correct)->toBe(1);
    });

    test('ignores other learners', function () {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $lesson = studyLesson();

        practiceAttempt($other, practiceExercise($lesson), correct: true);

        expect(practice($user)->lessonAccuracies()[$lesson->id]->correct)->toBe(0);
    });

    test('runs a single query for a course of 32 lessons', function () {
        $user = User::factory()->create();

        foreach (range(1, 8) as $unit) {
            foreach (range(1, 4) as $position) {
                $exercise = practiceExercise(studyLesson('A1', $unit, $position));
                practiceAttempt($user, $exercise, correct: true);
            }
        }

        DB::enableQueryLog();
        $accuracies = practice($user)->lessonAccuracies();

        expect($accuracies)->toHaveCount(32)
            ->and(DB::getQueryLog())->toHaveCount(1);
    });
});
