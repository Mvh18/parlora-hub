<?php

use App\Enums\CefrLevel;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Str;

/*
 * The seeder creates its user through the same model events as registration:
 * they set learner_ref and unlock the first level.
 */

test('the seeded user gets a learner_ref', function () {
    $this->seed();

    $user = User::query()->where('email', 'test@example.com')->sole();

    expect(Str::isUuid($user->learner_ref, 4))->toBeTrue();
});

test('the seeded user starts with the first level unlocked', function () {
    $first = Level::factory()->code(CefrLevel::A1)->create();
    Level::factory()->code(CefrLevel::A2)->create();

    $this->seed();

    $unlock = User::query()->where('email', 'test@example.com')->sole()->levelUnlocks()->sole();

    expect($unlock->level_id)->toBe($first->id)
        ->and($unlock->source)->toBe(UnlockSource::Initial);
});
