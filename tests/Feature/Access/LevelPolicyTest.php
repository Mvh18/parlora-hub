<?php

use App\Enums\CefrLevel;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
 * Spec level-access, "Learners study only unlocked levels": `study` follows
 * level_unlocks, admins get no bypass, and the panel abilities are unchanged.
 */

beforeEach(function () {
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->a2 = Level::factory()->code(CefrLevel::A2)->create();
    $this->learner = User::factory()->create();
});

test('study is allowed for an unlocked level and denied for a locked one', function () {
    expect(Gate::forUser($this->learner)->allows('study', $this->a1))->toBeTrue()
        ->and(Gate::forUser($this->learner)->allows('study', $this->a2))->toBeFalse();

    unlockLevel($this->learner, $this->a2, UnlockSource::Exam);

    expect(Gate::forUser($this->learner)->allows('study', $this->a2))->toBeTrue();
});

test('an archived level cannot be studied even when unlocked', function () {
    unlockLevel($this->learner, $this->a2);
    $this->a2->archive();

    expect(Gate::forUser($this->learner)->allows('study', $this->a2))->toBeFalse();
});

test('admins get no bypass for study', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'two_factor_confirmed_at' => now()])->save();

    expect(Gate::forUser($admin)->allows('study', $this->a2))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $this->a2))->toBeTrue('the panel ability is unchanged');
});

test('the panel abilities still follow accessContentPanel', function () {
    expect(Gate::forUser($this->learner)->allows('view', $this->a1))->toBeFalse()
        ->and(Gate::forUser($this->learner)->allows('update', $this->a1))->toBeFalse();
});
