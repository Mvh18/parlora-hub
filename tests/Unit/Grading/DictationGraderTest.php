<?php

use App\Data\Exercises\ReorderAnswer;
use App\Data\Exercises\ReorderContent;
use App\Data\Exercises\ReorderSolution;
use App\Enums\ExerciseType;
use App\Grading\DictationGrader;
use App\Grading\GradeResult;
use Tests\Support\ExerciseGenerators;

/** @param  list<string>  $accepted  extra accepted spellings */
function gradeDictation(string $transcript, string $text, array $accepted = []): GradeResult
{
    return (new DictationGrader)->grade(
        ...ExerciseGenerators::typed(ExerciseType::Dictation, ['max_plays' => null], ['transcript' => $transcript, 'accepted' => $accepted], ['text' => $text]),
    );
}

test('case and punctuation are ignored', function () {
    $result = gradeDictation('Hello, my name is Anna.', 'hello my name is anna');

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
});

test('contractions match their expansion', function (string $transcript, string $typed) {
    expect(gradeDictation($transcript, $typed)->score)->toBe(100);
})->with([
    'transcript contracted' => ["I don't know.", 'I do not know'],
    'typed contracted' => ['I do not know.', "I don't know"],
]);

test('a missing word costs its share of the transcript', function () {
    $result = gradeDictation('Hello, my name is Anna.', 'hello my name anna');

    expect($result->score)->toBe(80)->and($result->isCorrect)->toBeFalse();
});

test('a wrong word costs its share too', function () {
    expect(gradeDictation('Hello, my name is Anna.', 'hello my name is Anne')->score)->toBe(80);
});

test('an extra word is not right: only an identical text scores 100', function () {
    $result = gradeDictation('Hello, my name is Anna.', 'hello my name is anna smith');

    expect($result->score)->toBe(83)->and($result->isCorrect)->toBeFalse();
});

test('the words must come in order', function () {
    // Only one word of the five can stay in place.
    expect(gradeDictation('Hello, my name is Anna.', 'anna is name my hello')->score)->toBe(20);
});

test('nothing in common scores 0', function () {
    expect(gradeDictation('Hello, my name is Anna.', 'completely different words')->score)->toBe(0);
});

test('text with no words scores 0', function () {
    expect(gradeDictation('Hello, my name is Anna.', '...')->score)->toBe(0);
});

test('a spelling mistake is a wrong word', function () {
    expect(gradeDictation('I will receive it.', 'I will recieve it')->score)->toBe(75);
});

test('an accepted spelling is as good as the transcript', function () {
    $result = gradeDictation('Hello, my name is Anna.', 'hello my name is ana', accepted: ['Hello, my name is Ana.']);

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
});

test('the best reference decides the score', function () {
    // All 5 words of the accepted spelling are there, but only 4 of the transcript's.
    $result = gradeDictation('Hello, my name is Anna.', 'hello my name is ana smith', accepted: ['Hello, my name is Ana.']);

    expect($result->score)->toBe(83);
});

test('the breakdown marks each word of the reference that was heard', function () {
    $result = gradeDictation('Hello, my name is Anna.', 'hello name is anna');

    expect($result->items)->toBe([
        ['id' => 'w1', 'correct' => true, 'expected' => 'hello'],
        ['id' => 'w2', 'correct' => false, 'expected' => 'my'],
        ['id' => 'w3', 'correct' => true, 'expected' => 'name'],
        ['id' => 'w4', 'correct' => true, 'expected' => 'is'],
        ['id' => 'w5', 'correct' => true, 'expected' => 'anna'],
    ])->and($result->expected)->toBe(['text' => 'Hello, my name is Anna.']);
});

test('it refuses a payload that is not a dictation one', function () {
    expect(fn () => (new DictationGrader)->grade(
        new ReorderContent([['id' => 'a', 'text' => 'x'], ['id' => 'b', 'text' => 'y']]),
        new ReorderSolution([['a', 'b']]),
        new ReorderAnswer(['a', 'b']),
    ))->toThrow(InvalidArgumentException::class);
});
