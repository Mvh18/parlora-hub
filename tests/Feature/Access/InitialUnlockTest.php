<?php

use App\Access\LevelAccess;
use App\Enums\CefrLevel;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;
use Laravel\Fortify\Features;
use Tests\Support\Content\FixtureTree;

/*
 * Spec level-access, "The first level is unlocked with source initial".
 */

afterEach(fn () => FixtureTree::cleanUp());

/** @return array<string, string> level code → source, for one account */
function unlocksOf(User $user): array
{
    return LevelUnlock::query()
        ->whereBelongsTo($user)
        ->with('level')
        ->get()
        ->mapWithKeys(fn (LevelUnlock $unlock): array => [$unlock->level->code->value => $unlock->source->value])
        ->all();
}

test('registration unlocks the first level', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    Level::factory()->code(CefrLevel::A1)->create();
    Level::factory()->code(CefrLevel::A2)->create();

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(unlocksOf(User::query()->where('email', 'test@example.com')->sole()))->toBe(['A1' => 'initial']);
});

test('the first level is the first active one by position', function () {
    Level::factory()->code(CefrLevel::A1)->create()->archive();
    Level::factory()->code(CefrLevel::A2)->create();

    expect(unlocksOf(User::factory()->create()))->toBe(['A2' => 'initial']);
});

test('an account created with no levels gets nothing', function () {
    expect(unlocksOf(User::factory()->create()))->toBe([]);
});

test('an account created before the content gets the first level on import', function () {
    $user = User::factory()->create();

    $this->artisan('content:import', ['--path' => FixtureTree::copy()])->assertExitCode(0);

    expect(unlocksOf($user))->toBe(['A1' => 'initial']);
});

test('a dry run grants nothing', function () {
    $user = User::factory()->create();

    $this->artisan('content:import', ['--path' => FixtureTree::copy(), '--dry-run' => true])->assertExitCode(0);

    expect(unlocksOf($user))->toBe([]);
});

test('an import keeps existing unlocks and adds the missing first level to everyone', function () {
    $a1 = Level::factory()->code(CefrLevel::A1)->create(['key' => 'a1']);
    $a2 = Level::factory()->code(CefrLevel::A2)->create();
    $learner = User::factory()->create();
    unlockLevel($learner, $a2, UnlockSource::Exam);
    $learner->levelUnlocks()->whereBelongsTo($a1)->delete();

    app(LevelAccess::class)->grantInitialToAll();

    expect(unlocksOf($learner))->toEqualCanonicalizing(['A1' => 'initial', 'A2' => 'exam']);
});

test('granting the first level to everyone with no levels does nothing', function () {
    User::factory()->count(2)->create();

    app(LevelAccess::class)->grantInitialToAll();

    expect(LevelUnlock::query()->count())->toBe(0);
});
