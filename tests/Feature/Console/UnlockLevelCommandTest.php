<?php

use App\Enums\CefrLevel;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;

/*
 * `hub:unlock-level` is the only way to open a level by hand (spec
 * level-access, "Manual unlock command"). It never removes an earned or
 * initial unlock.
 */

beforeEach(function () {
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->a2 = Level::factory()->code(CefrLevel::A2)->create(['key' => 'elementary']);
    // Registered after A1 exists, so the account holds A1 as `initial`.
    $this->learner = User::factory()->create(['email' => 'learner@example.com']);
});

function unlockSourceOf(User $user, Level $level): ?UnlockSource
{
    return LevelUnlock::query()->whereBelongsTo($user)->whereBelongsTo($level)->first()?->source;
}

test('it grants a level by CEFR code, case-insensitive', function (string $level) {
    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => $level])
        ->expectsOutputToContain('A2 is now unlocked for learner@example.com.')
        ->assertExitCode(0);

    expect(unlockSourceOf($this->learner, $this->a2))->toBe(UnlockSource::Manual);
})->with(['A2', 'a2']);

test('it grants a level by key, case-insensitive', function (string $level) {
    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => $level])
        ->assertExitCode(0);

    expect(unlockSourceOf($this->learner, $this->a2))->toBe(UnlockSource::Manual);
})->with(['elementary', 'ELEMENTARY']);

test('an unlocked level is reported with its source and left alone', function (UnlockSource $source) {
    LevelUnlock::query()->whereBelongsTo($this->learner)->delete();
    unlockLevel($this->learner, $this->a2, $source);

    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'A2'])
        ->expectsOutputToContain("A2 is already unlocked for learner@example.com ({$source->value}).")
        ->assertExitCode(0);

    expect(unlockSourceOf($this->learner, $this->a2))->toBe($source)
        ->and(LevelUnlock::query()->whereBelongsTo($this->learner)->count())->toBe(1);
})->with(UnlockSource::cases());

test('--revoke deletes a manual unlock', function () {
    unlockLevel($this->learner, $this->a2, UnlockSource::Manual);

    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'A2', '--revoke' => true])
        ->expectsOutputToContain('A2 is no longer unlocked for learner@example.com.')
        ->assertExitCode(0);

    expect(unlockSourceOf($this->learner, $this->a2))->toBeNull()
        ->and(unlockSourceOf($this->learner, $this->a1))->toBe(UnlockSource::Initial);
});

test('--revoke refuses an earned or initial unlock', function (UnlockSource $source) {
    unlockLevel($this->learner, $this->a2, $source);

    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'A2', '--revoke' => true])
        ->expectsOutputToContain('only manual unlocks can be revoked')
        ->assertExitCode(1);

    expect(unlockSourceOf($this->learner, $this->a2))->toBe($source);
})->with([UnlockSource::Initial, UnlockSource::Exam, UnlockSource::Placement]);

test('--revoke refuses the initial A1 unlock', function () {
    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'a1', '--revoke' => true])
        ->assertExitCode(1);

    expect(unlockSourceOf($this->learner, $this->a1))->toBe(UnlockSource::Initial);
});

test('--revoke on a level that is not unlocked changes nothing', function () {
    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'A2', '--revoke' => true])
        ->expectsOutputToContain('A2 is not unlocked for learner@example.com.')
        ->assertExitCode(0);

    expect(LevelUnlock::query()->count())->toBe(1);
});

test('an unknown email fails and writes nothing', function () {
    $this->artisan('hub:unlock-level', ['email' => 'nobody@example.com', 'level' => 'A2'])
        ->expectsOutputToContain('No account uses the email nobody@example.com.')
        ->assertExitCode(1);

    expect(LevelUnlock::query()->count())->toBe(1);
});

test('an unknown level fails and writes nothing', function (array $options) {
    $this->artisan('hub:unlock-level', ['email' => 'learner@example.com', 'level' => 'Z9', ...$options])
        ->expectsOutputToContain('No level has the code or key Z9.')
        ->assertExitCode(1);

    expect(LevelUnlock::query()->count())->toBe(1);
})->with([
    'grant' => [[]],
    'revoke' => [['--revoke' => true]],
]);
