<?php

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LessonProgress;
use App\Models\User;
use App\Study\StudyProgress;

/*
 * Spec practice-index, "Locked levels on the practice index": a level the
 * learner may not study is one row without lessons. A1 is the learner's
 * `initial` level; A2 stays locked unless a test unlocks it. The 403 of the
 * practice routes themselves is covered in Access/StudyRoutesAccessTest.
 */

beforeEach(function () {
    $this->a1 = studyLesson('A1');
    $this->a2 = studyLesson('A2');
    $this->exercise = Exercise::factory()->for($this->a2)->create();
    $this->learner = User::factory()->create();
});

/** @return array<string, mixed> */
function practiceAccessProps(User $user): array
{
    $page = test()->actingAs($user)->get(route('practice.index'))->assertOk()->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('a locked level is one row without lessons or figures', function () {
    ExerciseAttempt::factory()->for($this->learner)->for($this->exercise)->create();

    $props = practiceAccessProps($this->learner);

    expect(array_column($props['levels'], 'locked', 'code'))->toBe(['A1' => false, 'A2' => true])
        ->and($props['levels'][1])->toBe([
            'key' => 'a2',
            'code' => 'A2',
            'title' => $this->a2->unit->level->title,
            'locked' => true,
            'accuracy' => null,
            'units' => [],
        ])
        ->and(json_encode($props['levels']))->not->toContain($this->a2->key);
});

test('unlocking the level lists its lessons', function () {
    unlockLevel($this->learner, $this->a2->unit->level);

    $level = practiceAccessProps($this->learner)['levels'][1];

    expect($level['locked'])->toBeFalse()
        ->and($level['units'][0]['lessons'][0]['key'])->toBe($this->a2->key);
});

test('a lesson of a locked level is never what to continue', function () {
    (new StudyProgress($this->learner))->complete($this->a1);

    expect(practiceAccessProps($this->learner)['continueLesson'])->toBeNull();

    unlockLevel($this->learner, $this->a2->unit->level);

    expect(practiceAccessProps($this->learner)['continueLesson']['key'])->toBe($this->a2->key);
});

test('a lesson opened before the level was locked is not offered either', function () {
    LessonProgress::factory()->for($this->learner)->for($this->a2)->create();

    expect(practiceAccessProps($this->learner)['continueLesson'])->toBeNull();
});

test('admins see locked levels like any learner', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'two_factor_confirmed_at' => now()])->save();

    expect(practiceAccessProps($admin)['levels'][1]['locked'])->toBeTrue();
});
