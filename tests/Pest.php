<?php

use App\Access\LevelAccess;
use App\Data\Exercises\ExercisePayloads;
use App\Enums\CefrLevel;
use App\Enums\ExerciseType;
use App\Enums\UnlockSource;
use App\Exceptions\InvalidExercisePayload;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SolutionLeaks;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Payload tests need the container for validation messages and config, not the database.
pest()->extend(TestCase::class)
    ->in('Unit/Exercises', 'Unit/Content', 'Unit/Grading');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/**
 * The "no solution before answering" contract: the value (a response, an
 * array or a string) carries no `solution` key, no explanation and no solution
 * secret of the given exercises. Use it on every page that lists exercises.
 */
expect()->extend('toRevealNoSolutionOf', function (Exercise ...$exercises) {
    $leaks = SolutionLeaks::leaksIn($this->value, ...$exercises);

    expect($leaks)->toBe([], 'The value reveals a solution: '.implode('; ', $leaks));

    return $this;
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Finds or creates the lesson `a1.u03.l02` (level, unit and lesson), so a test
 * can describe a course in one line per lesson.
 */
function studyLesson(string $level = 'A1', int $unit = 1, int $position = 1): Lesson
{
    $code = CefrLevel::from($level);
    $levelRow = Level::query()->where('key', strtolower($level))->first()
        ?? Level::factory()->code($code)->create();

    $unitKey = sprintf('%s.u%02d', strtolower($level), $unit);
    $unitRow = Unit::query()->where('key', $unitKey)->first()
        ?? Unit::factory()->for($levelRow)->create(['key' => $unitKey, 'position' => $unit]);

    $lessonKey = sprintf('%s.l%02d', $unitKey, $position);

    return Lesson::query()->where('key', $lessonKey)->first()
        ?? Lesson::factory()->for($unitRow)->create(['key' => $lessonKey, 'position' => $position]);
}

/**
 * Unlocks a level for a learner the way the application does, for tests whose
 * learner was created before the level existed (and so got no `initial` row).
 */
function unlockLevel(User $user, Level $level, UnlockSource $source = UnlockSource::Manual): void
{
    app(LevelAccess::class)->grant($user, $level, $source);
}

/**
 * The error paths an exercise payload produces, or [] when it is valid.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>  $solution
 * @return list<string>
 */
function payloadErrors(ExerciseType $type, array $content, array $solution): array
{
    try {
        ExercisePayloads::validate($type, $content, $solution);
    } catch (InvalidExercisePayload $exception) {
        return array_keys($exception->errors());
    }

    return [];
}
