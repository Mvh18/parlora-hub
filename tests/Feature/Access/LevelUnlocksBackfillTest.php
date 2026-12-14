<?php

use App\Enums\CefrLevel;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;

/*
 * Spec level-access, "Existing accounts keep what they studied". The accounts
 * are created before the levels, as they were before level unlocks existed,
 * so they start without rows.
 */

function runUnlocksBackfill(): void
{
    (require database_path('migrations/2026_12_14_100001_backfill_level_unlocks.php'))->up();
}

/** @return array<string, string> level code → source */
function backfilledUnlocksOf(User $user): array
{
    return LevelUnlock::query()
        ->whereBelongsTo($user)
        ->with('level')
        ->get()
        ->mapWithKeys(fn (LevelUnlock $unlock): array => [$unlock->level->code->value => $unlock->source->value])
        ->all();
}

beforeEach(function () {
    $this->learner = User::factory()->create();
    $this->other = User::factory()->create();
});

test('an account with A1 progress gets one initial row', function () {
    LessonProgress::factory()->for($this->learner)->completed()->create(['lesson_id' => studyLesson('A1')->id]);
    studyLesson('A2');

    runUnlocksBackfill();

    expect(backfilledUnlocksOf($this->learner))->toBe(['A1' => 'initial'])
        ->and(backfilledUnlocksOf($this->other))->toBe(['A1' => 'initial']);
});

test('progress in a later level is kept as manual', function () {
    studyLesson('A1');
    LessonProgress::factory()->for($this->learner)->completed()->create(['lesson_id' => studyLesson('A2')->id]);

    runUnlocksBackfill();

    expect(backfilledUnlocksOf($this->learner))->toEqualCanonicalizing(['A1' => 'initial', 'A2' => 'manual'])
        ->and(backfilledUnlocksOf($this->other))->toBe(['A1' => 'initial']);
});

test('exercise attempts in a later level are kept as manual', function () {
    studyLesson('A1');
    $exercise = Exercise::factory()->create(['lesson_id' => studyLesson('B1')->id]);
    ExerciseAttempt::factory()->for($this->learner)->for($exercise)->create();

    runUnlocksBackfill();

    expect(backfilledUnlocksOf($this->learner))->toEqualCanonicalizing(['A1' => 'initial', 'B1' => 'manual']);
});

test('archived content still counts', function () {
    studyLesson('A1');
    $lesson = studyLesson('A2');
    LessonProgress::factory()->for($this->learner)->create(['lesson_id' => $lesson->id]);
    $lesson->archive();
    Level::query()->where('code', CefrLevel::A2)->sole()->archive();

    runUnlocksBackfill();

    expect(backfilledUnlocksOf($this->learner))->toEqualCanonicalizing(['A1' => 'initial', 'A2' => 'manual']);
});

test('running it twice adds nothing', function () {
    studyLesson('A1');
    LessonProgress::factory()->for($this->learner)->create(['lesson_id' => studyLesson('A2')->id]);

    runUnlocksBackfill();
    $count = LevelUnlock::query()->count();
    runUnlocksBackfill();

    expect(LevelUnlock::query()->count())->toBe($count)->toBe(3);
});

test('with no levels it writes nothing', function () {
    runUnlocksBackfill();

    expect(LevelUnlock::query()->count())->toBe(0);
});
