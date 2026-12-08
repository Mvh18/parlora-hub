<?php

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use App\Enums\ExerciseType;
use App\Grading\GradeResult;
use App\Grading\MatchingGrader;
use Tests\Support\ExerciseGenerators;

/**
 * Four left items l1..l4 and five right items: r1..r4 are their partners, r5 is a distractor.
 *
 * @param  list<array{0: string, 1: string}>  $pairs
 */
function gradePairs(array $pairs): GradeResult
{
    $content = [
        'left' => array_map(fn (int $n): array => ['id' => "l{$n}", 'text' => "left {$n}"], range(1, 4)),
        'right' => array_map(fn (int $n): array => ['id' => "r{$n}", 'text' => "right {$n}"], [3, 1, 5, 2, 4]),
    ];
    $solution = ['pairs' => [['l1', 'r1'], ['l2', 'r2'], ['l3', 'r3'], ['l4', 'r4']]];

    return (new MatchingGrader)->grade(...ExerciseGenerators::typed(ExerciseType::Matching, $content, $solution, ['pairs' => $pairs]));
}

test('every pair right scores 100, in any order', function (array $pairs) {
    $result = gradePairs($pairs);

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
})->with([
    'in order' => [[['l1', 'r1'], ['l2', 'r2'], ['l3', 'r3'], ['l4', 'r4']]],
    'shuffled' => [[['l3', 'r3'], ['l1', 'r1'], ['l4', 'r4'], ['l2', 'r2']]],
]);

test('a left item paired with a distractor costs one pair', function () {
    $result = gradePairs([['l1', 'r1'], ['l2', 'r2'], ['l3', 'r3'], ['l4', 'r5']]);

    expect($result->score)->toBe(75)->and($result->isCorrect)->toBeFalse();
});

test('a left item left out costs one pair', function () {
    expect(gradePairs([['l1', 'r1'], ['l2', 'r2'], ['l3', 'r3']])->score)->toBe(75);
});

test('swapping two partners costs two pairs', function () {
    expect(gradePairs([['l1', 'r2'], ['l2', 'r1'], ['l3', 'r3'], ['l4', 'r4']])->score)->toBe(50);
});

test('the score is the share of right pairs, rounded down', function (array $pairs, int $score) {
    expect(gradePairs($pairs)->score)->toBe($score);
})->with([
    'none right' => [[['l1', 'r2'], ['l2', 'r3']], 0],
    'a single pair of four' => [[['l1', 'r1']], 25],
    'two of four' => [[['l1', 'r1'], ['l2', 'r2'], ['l3', 'r5']], 50],
]);

test('the same right item can be used twice but only earns the pair it belongs to', function () {
    expect(gradePairs([['l1', 'r1'], ['l2', 'r1'], ['l3', 'r3'], ['l4', 'r4']])->score)->toBe(75);
});

test('the breakdown names each left item with its partner', function () {
    $result = gradePairs([['l1', 'r1'], ['l2', 'r4'], ['l3', 'r3']]);

    expect($result->items)->toBe([
        ['id' => 'l1', 'correct' => true, 'expected' => 'r1'],
        ['id' => 'l2', 'correct' => false, 'expected' => 'r2'],
        ['id' => 'l3', 'correct' => true, 'expected' => 'r3'],
        ['id' => 'l4', 'correct' => false, 'expected' => 'r4'],
    ])->and($result->expected)->toBe(['pairs' => [['l1', 'r1'], ['l2', 'r2'], ['l3', 'r3'], ['l4', 'r4']]]);
});

test('it refuses a payload that is not a matching one', function () {
    expect(fn () => (new MatchingGrader)->grade(
        new DictationContent,
        new DictationSolution('Hello.'),
        new DictationAnswer('Hello.'),
    ))->toThrow(InvalidArgumentException::class);
});
