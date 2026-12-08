<?php

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use App\Enums\ExerciseType;
use App\Grading\GradeResult;
use App\Grading\TransformationGrader;
use Tests\Support\ExerciseGenerators;

/** @param  list<string>  $accepted */
function gradeRewrite(array $accepted, string $text): GradeResult
{
    $content = ['sentence' => 'I started learning English three years ago.', 'keyword' => 'FOR', 'max_words' => 8];

    return (new TransformationGrader)->grade(
        ...ExerciseGenerators::typed(ExerciseType::Transformation, $content, ['accepted' => $accepted], ['text' => $text]),
    );
}

test('an accepted rewrite scores 100', function () {
    $result = gradeRewrite(['I have been learning English for three years.'], 'I have been learning English for three years.');

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
});

test('any accepted variant is right', function (string $typed) {
    expect(gradeRewrite(
        ['I have been learning English for three years.', 'I have learnt English for three years.'],
        $typed,
    )->score)->toBe(100);
})->with([
    'the first' => ['I have been learning English for three years.'],
    'the second' => ['I have learnt English for three years.'],
]);

test('case, spacing and trailing punctuation do not matter', function (string $typed) {
    expect(gradeRewrite(['I have been learning English for three years.'], $typed)->score)->toBe(100);
})->with([
    'lowercase and no full stop' => ['i have been learning english for three years'],
    'extra spaces' => ['  I have  been learning English   for three years.  '],
    'exclamation' => ['I have been learning English for three years!'],
]);

test('contractions match their expansion on either side', function (string $accepted, string $typed) {
    expect(gradeRewrite([$accepted], $typed)->score)->toBe(100);
})->with([
    'accepted contracted' => ["I haven't studied French for three years.", 'I have not studied French for three years.'],
    'typed contracted' => ['I have not studied French for three years.', "I haven't studied French for three years."],
    'typographic apostrophe' => ["I haven't studied French for three years.", 'I haven’t studied French for three years.'],
]);

test('it is all or nothing: almost right is 0', function (string $typed) {
    $result = gradeRewrite(['I have been learning English for three years.'], $typed);

    expect($result->score)->toBe(0)->and($result->isCorrect)->toBeFalse();
})->with([
    'a missing word' => ['I have been learning English for years.'],
    'a spelling mistake' => ['I have been learning Englsh for three years.'],
    'another sentence' => ['I started learning English three years ago.'],
]);

test('the breakdown holds one item and the first accepted rewrite', function () {
    $result = gradeRewrite(['First answer.', 'Second answer.'], 'Nope.');

    expect($result->items)->toBe([['id' => 'text', 'correct' => false, 'expected' => null]])
        ->and($result->expected)->toBe(['text' => 'First answer.']);
});

test('it refuses a payload that is not a transformation one', function () {
    expect(fn () => (new TransformationGrader)->grade(
        new DictationContent,
        new DictationSolution('Hello.'),
        new DictationAnswer('Hello.'),
    ))->toThrow(InvalidArgumentException::class);
});
