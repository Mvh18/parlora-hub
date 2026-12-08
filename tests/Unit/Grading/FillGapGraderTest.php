<?php

use App\Data\Exercises\MultipleChoiceAnswer;
use App\Data\Exercises\MultipleChoiceContent;
use App\Data\Exercises\MultipleChoiceSolution;
use App\Enums\ExerciseType;
use App\Grading\FillGapGrader;
use App\Grading\GradeResult;
use Tests\Support\ExerciseGenerators;

/**
 * @param  array<string, list<string>>  $accepted  accepted answers by gap id
 * @param  array<string, string|null>  $answers
 */
function gradeGaps(array $accepted, array $answers): GradeResult
{
    $text = implode(' and ', array_map(fn (string $id): string => "word {{{$id}}}", array_keys($accepted))).'.';

    return (new FillGapGrader)->grade(
        ...ExerciseGenerators::typed(ExerciseType::FillGap, ['text' => $text], ['answers' => $accepted], ['answers' => $answers]),
    );
}

test('every gap right scores 100', function () {
    $result = gradeGaps(['g1' => ['goes'], 'g2' => ['gets']], ['g1' => 'goes', 'g2' => 'gets']);

    expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
});

test('the score is the share of right gaps, rounded down', function (array $answers, int $score) {
    $result = gradeGaps(['g1' => ['a'], 'g2' => ['b'], 'g3' => ['c']], $answers);

    expect($result->score)->toBe($score)->and($result->isCorrect)->toBe($score === 100);
})->with([
    'none' => [['g1' => 'x', 'g2' => 'x', 'g3' => 'x'], 0],
    'one of three' => [['g1' => 'a', 'g2' => 'x', 'g3' => 'x'], 33],
    'two of three' => [['g1' => 'a', 'g2' => 'b', 'g3' => 'x'], 66],
    'three of three' => [['g1' => 'a', 'g2' => 'b', 'g3' => 'c'], 100],
]);

test('any accepted answer is right for its gap', function (string $typed) {
    expect(gradeGaps(['g1' => ['gets', 'comes', 'arrives']], ['g1' => $typed])->score)->toBe(100);
})->with(['gets', 'comes', 'arrives']);

test('an answer is not accepted in another gap', function () {
    expect(gradeGaps(['g1' => ['a'], 'g2' => ['b']], ['g1' => 'b', 'g2' => 'a'])->score)->toBe(0);
});

test('case, spacing and trailing punctuation do not matter', function (string $typed) {
    expect(gradeGaps(['g1' => ['goes']], ['g1' => $typed])->score)->toBe(100);
})->with(['GOES', '  goes ', 'goes.', 'Goes!']);

test('contractions match their expansion on either side', function (string $accepted, string $typed) {
    expect(gradeGaps(['g1' => [$accepted]], ['g1' => $typed])->score)->toBe(100);
})->with([
    'accepted contracted' => ["isn't", 'is not'],
    'typed contracted' => ['is not', "isn't"],
    'typographic apostrophe' => ["don't", 'don’t'],
]);

test('a spelling mistake is wrong', function () {
    expect(gradeGaps(['g1' => ['receive']], ['g1' => 'recieve'])->score)->toBe(0);
});

test('an empty gap is wrong, whether it is "" or null', function (?string $empty) {
    $result = gradeGaps(['g1' => ['goes'], 'g2' => ['gets']], ['g1' => $empty, 'g2' => 'gets']);

    expect($result->score)->toBe(50)->and($result->isCorrect)->toBeFalse();
})->with(['empty string' => [''], 'null' => [null]]);

test('an empty answer never matches an accepted answer that normalises to nothing', function () {
    expect(gradeGaps(['g1' => ['.']], ['g1' => ''])->score)->toBe(0);
});

test('the breakdown names each gap with its first accepted answer', function () {
    $result = gradeGaps(['g1' => ['goes'], 'g2' => ['gets', 'comes']], ['g1' => 'goes', 'g2' => 'x']);

    expect($result->items)->toBe([
        ['id' => 'g1', 'correct' => true, 'expected' => 'goes'],
        ['id' => 'g2', 'correct' => false, 'expected' => 'gets'],
    ])->and($result->expected)->toBe(['answers' => ['g1' => 'goes', 'g2' => 'gets']]);
});

test('it refuses a payload that is not a fill-gap one', function () {
    $content = new MultipleChoiceContent([['id' => 'a', 'text' => 'x'], ['id' => 'b', 'text' => 'y']]);

    expect(fn () => (new FillGapGrader)->grade($content, new MultipleChoiceSolution(['a']), new MultipleChoiceAnswer(['a'])))
        ->toThrow(InvalidArgumentException::class);
});
