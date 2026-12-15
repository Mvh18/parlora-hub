<?php

use App\Enums\CefrLevel;
use App\Models\Exam;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
 * Spec exam-eligibility, "Exam policy": `take` follows the verdict and the
 * content panel abilities are unchanged.
 */

beforeEach(function () {
    $this->a1 = Level::factory()->code(CefrLevel::A1)->create();
    $this->exam = Exam::factory()->forLevel($this->a1)->create();
    $this->lesson = studyLesson('A1');
    $this->learner = User::factory()->create();
});

test('take is allowed when the verdict is ready', function () {
    LessonProgress::factory()->for($this->learner)->for($this->lesson)->completed()->create();

    expect(Gate::forUser($this->learner)->allows('take', $this->exam))->toBeTrue();
});

test('take is denied while lessons are pending', function () {
    expect(Gate::forUser($this->learner)->allows('take', $this->exam))->toBeFalse();
});

test('admins get no bypass for take', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'two_factor_confirmed_at' => now()])->save();

    expect(Gate::forUser($admin)->allows('take', $this->exam))->toBeFalse();
});

test('the panel abilities still follow accessContentPanel', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true, 'two_factor_confirmed_at' => now()])->save();
    LessonProgress::factory()->for($this->learner)->for($this->lesson)->completed()->create();

    expect(Gate::forUser($admin)->allows('view', $this->exam))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $this->exam))->toBeTrue()
        ->and(Gate::forUser($this->learner)->allows('view', $this->exam))->toBeFalse()
        ->and(Gate::forUser($this->learner)->allows('update', $this->exam))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $this->exam))->toBeFalse();
});
