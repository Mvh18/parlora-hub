<?php

use App\Enums\ExerciseType;
use App\Models\Exercise;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\SolutionLeaks;

/*
 * The expectation itself: it must catch a leak and stay quiet on clean data,
 * or every "no solution" test built on it proves nothing.
 */

test('it passes on data that carries only the learner view', function () {
    $exercise = Exercise::factory()->fillGap()->create(['explanation' => 'Third person takes an s.']);

    expect(['key' => $exercise->key, 'content' => $exercise->content->toArray()])->toRevealNoSolutionOf($exercise)
        ->and(json_encode(['text' => 'nothing to see']))->toRevealNoSolutionOf($exercise);
});

test('it catches a leaked accepted answer in an array', function () {
    $exercise = Exercise::factory()->fillGap()->create();

    expect(fn () => expect(['hint' => 'goes'])->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class, 'goes');
});

test('it catches a leaked solution key', function () {
    $exercise = Exercise::factory()->multipleChoice()->create();

    expect(fn () => expect(['solution' => ['correct' => ['b']]])->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class, 'solution');
});

test('it catches the explanation in every locale', function () {
    $exercise = Exercise::factory()->multipleChoice()->create();
    $exercise->setTranslation('explanation', 'en', 'Because the subject is singular.');
    $exercise->setTranslation('explanation', 'es', 'Porque el sujeto es singular.');
    $exercise->save();

    expect(fn () => expect('<p>Porque el sujeto es singular.</p>')->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class, 'explanation (es)')
        ->and(fn () => expect(['text' => 'Because the subject is singular.'])->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class, 'explanation (en)');
});

test('it reads a JSON response and an Inertia page', function () {
    $exercise = Exercise::factory()->transformation()->create();

    $this->get('/up')->assertOk();
    expect($this->get('/up'))->toRevealNoSolutionOf($exercise);

    $leaky = '<div id="app" data-page="'.e(json_encode([
        'props' => ['exercise' => ['accepted' => ['I have been learning English for three years.']]],
    ])).'"></div>';

    expect(fn () => expect($leaky)->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class, 'I have been learning English for three years.');
});

test('it finds a secret however JSON escaped it', function () {
    $exercise = Exercise::factory()->transformation()->create();
    $escaped = json_encode(['x' => 'I have been learning English for three years.']);

    expect(fn () => expect($escaped)->toRevealNoSolutionOf($exercise))
        ->toThrow(AssertionFailedError::class);
});

test('what the learner can already read in the content is not a secret', function (ExerciseType $type) {
    $exercise = Exercise::factory()->ofType($type)->create();
    $view = ['content' => $exercise->content->toArray()];

    expect($view)->toRevealNoSolutionOf($exercise);
})->with(ExerciseType::cases());

test('secretsOf ignores solution strings that the content already shows', function () {
    expect(SolutionLeaks::secretsOf(['a' => 'visible text', 'b' => 'hidden answer', 'c' => 'ab'], ['t' => 'visible text']))
        ->toBe(['hidden answer']);
});
