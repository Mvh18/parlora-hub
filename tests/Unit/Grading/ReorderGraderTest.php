<?php

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use App\Enums\ExerciseType;
use App\Grading\GradeResult;
use App\Grading\ReorderGrader;
use Tests\Support\ExerciseGenerators;

/**
 * @param  list<list<string>>  $orders  accepted orders of the tokens t1..t4
 * @param  list<string>  $order
 */
function gradeOrder(array $orders, array $order): GradeResult
{
    $content = ['tokens' => [
        ['id' => 't4', 'text' => 'tea'], ['id' => 't2', 'text' => 'likes'], ['id' => 't1', 'text' => 'She'], ['id' => 't3', 'text' => 'green'],
    ]];

    return (new ReorderGrader)->grade(
        ...ExerciseGenerators::typed(ExerciseType::Reorder, $content, ['orders' => $orders], ['order' => $order]),
    );
}

test('the accepted order scores 100', function () {
    $result = gradeOrder([['t1', 't2', 't3', 't4']], ['t1', 't2', 't3', 't4']);

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
});

test('any accepted order is right', function (array $order) {
    $result = gradeOrder([['t1', 't2', 't3', 't4'], ['t1', 't2', 't4', 't3']], $order);

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
})->with([
    'the first' => [['t1', 't2', 't3', 't4']],
    'the second' => [['t1', 't2', 't4', 't3']],
]);

test('it is all or nothing: almost right is 0', function (array $order) {
    $result = gradeOrder([['t1', 't2', 't3', 't4']], $order);

    expect($result->score)->toBe(0)->and($result->isCorrect)->toBeFalse();
})->with([
    'two swapped' => [['t1', 't2', 't4', 't3']],
    'first and last swapped' => [['t4', 't2', 't3', 't1']],
    'reversed' => [['t4', 't3', 't2', 't1']],
]);

test('the expected answer is the first accepted order', function () {
    $result = gradeOrder([['t1', 't2', 't3', 't4'], ['t1', 't2', 't4', 't3']], ['t4', 't3', 't2', 't1']);

    expect($result->expected)->toBe(['order' => ['t1', 't2', 't3', 't4']])
        ->and($result->items)->toBe([['id' => 'order', 'correct' => false, 'expected' => null]]);
});

test('a right order has a right breakdown', function () {
    expect(gradeOrder([['t1', 't2', 't3', 't4']], ['t1', 't2', 't3', 't4'])->items)
        ->toBe([['id' => 'order', 'correct' => true, 'expected' => null]]);
});

test('it refuses a payload that is not a reorder one', function () {
    expect(fn () => (new ReorderGrader)->grade(
        new DictationContent,
        new DictationSolution('Hello.'),
        new DictationAnswer('Hello.'),
    ))->toThrow(InvalidArgumentException::class);
});
