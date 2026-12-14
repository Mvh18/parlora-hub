<?php

use App\Access\LevelAccess;
use App\Enums\CefrLevel;
use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/*
 * Spec level-access, "Level unlocks are the single source of access".
 * Users are created before any level, so they start with no unlocks.
 */

beforeEach(function () {
    $this->learner = User::factory()->create();
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->a2 = Level::factory()->code(CefrLevel::A2)->create();
    $this->access = app(LevelAccess::class);
});

test('a row grants access', function () {
    $this->access->grant($this->learner, $this->a2, UnlockSource::Exam);

    expect($this->access->isUnlocked($this->learner, $this->a2))->toBeTrue();
});

test('no row, no access, whatever the progress elsewhere', function () {
    $this->access->grant($this->learner, $this->a1, UnlockSource::Initial);

    expect($this->access->isUnlocked($this->learner, $this->a2))->toBeFalse()
        ->and($this->access->isUnlocked(User::factory()->create(), $this->a1))->toBeTrue('the first level of a new account')
        ->and($this->access->isUnlocked($this->learner, $this->a1))->toBeTrue();
});

test('the first source wins and the pair stays unique', function () {
    $this->access->grant($this->learner, $this->a2, UnlockSource::Placement);
    $this->access->grant($this->learner, $this->a2, UnlockSource::Exam);

    $rows = LevelUnlock::query()->whereBelongsTo($this->learner)->whereBelongsTo($this->a2)->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->sole()->source)->toBe(UnlockSource::Placement);
});

test('the database refuses a second row for the same learner and level', function () {
    LevelUnlock::factory()->for($this->learner)->for($this->a2)->create();

    LevelUnlock::factory()->for($this->learner)->for($this->a2)->exam()->create();
})->throws(UniqueConstraintViolationException::class);

test('an archived level is not studyable even with a row', function () {
    $this->access->grant($this->learner, $this->a2, UnlockSource::Manual);
    $this->a2->archive();

    expect($this->access->isUnlocked($this->learner, $this->a2))->toBeFalse();
});

test('deleting the account deletes its unlocks', function () {
    $this->access->grant($this->learner, $this->a2, UnlockSource::Manual);

    $this->learner->delete();

    expect(LevelUnlock::query()->count())->toBe(0);
});

test('a level with unlocks cannot be deleted', function () {
    $this->access->grant($this->learner, $this->a2, UnlockSource::Manual);

    DB::table('levels')->where('id', $this->a2->id)->delete();
})->throws(QueryException::class);

test('only manual unlocks can be revoked', function () {
    $this->access->grant($this->learner, $this->a1, UnlockSource::Initial);
    $this->access->grant($this->learner, $this->a2, UnlockSource::Manual);

    expect($this->access->revokeManual($this->learner, $this->a1))->toBeFalse()
        ->and($this->access->revokeManual($this->learner, $this->a2))->toBeTrue()
        ->and($this->access->isUnlocked($this->learner, $this->a1))->toBeTrue()
        ->and($this->access->isUnlocked($this->learner, $this->a2))->toBeFalse();
});

test('unlocked level ids are read once per learner until a write', function () {
    $this->access->grant($this->learner, $this->a1, UnlockSource::Initial);

    DB::enableQueryLog();
    $this->access->unlockedLevelIds($this->learner);
    $this->access->isUnlocked($this->learner, $this->a1);
    $this->access->isUnlocked($this->learner, $this->a2);
    expect(DB::getQueryLog())->toHaveCount(1);

    $this->access->grant($this->learner, $this->a2, UnlockSource::Manual);

    expect($this->access->unlockedLevelIds($this->learner))->toBe([$this->a1->id, $this->a2->id]);
});

test('the access service is scoped to one request', function () {
    expect(app(LevelAccess::class))->toBe(app(LevelAccess::class));

    app()->forgetScopedInstances();

    expect(app(LevelAccess::class))->not->toBe($this->access);
});
