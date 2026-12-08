<?php

use App\Data\Exercises\FillGapAnswer;
use App\Data\Exercises\FillGapContent;
use App\Data\Exercises\FillGapSolution;
use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Grading\GradeResult;
use App\Grading\MultipleChoiceGrader;
use Tests\Support\ExerciseGenerators;

/**
 * @param  list<string>  $selected
 * @param  list<string>  $correct
 */
function gradeChoice(array $selected, array $correct, bool $multiple = false, int $options = 4): GradeResult
{
    $content = [
        'options' => array_map(fn (int $n): array => ['id' => "o{$n}", 'text' => "Option {$n}"], range(1, $options)),
        'multiple' => $multiple,
    ];

    return (new MultipleChoiceGrader)->grade(
        ...ExerciseGenerators::typed(ExerciseType::MultipleChoice, $content, ['correct' => $correct], ['selected' => $selected]),
    );
}

describe('a single-answer question', function () {
    test('the right option scores 100', function () {
        $result = gradeChoice(['o2'], ['o2']);

        expect($result->score)->toBe(100)
            ->and($result->isCorrect)->toBeTrue()
            ->and($result->status)->toBe(AttemptStatus::Graded);
    });

    test('a wrong option scores 0', function () {
        $result = gradeChoice(['o1'], ['o2']);

        expect($result->score)->toBe(0)
            ->and($result->isCorrect)->toBeFalse()
            ->and($result->status)->toBe(AttemptStatus::Graded);
    });
});

describe('a multiple-answer question', function () {
    test('every correct option and nothing else scores 100, in any order', function (array $selected) {
        expect(gradeChoice($selected, ['o1', 'o3'], multiple: true)->score)->toBe(100);
    })->with([
        'in order' => [['o1', 'o3']],
        'reversed' => [['o3', 'o1']],
    ]);

    test('a hit is credit and a wrong pick subtracts', function (array $selected, int $score) {
        expect(gradeChoice($selected, ['o1', 'o3'], multiple: true)->score)->toBe($score);
    })->with([
        'one of two' => [['o1'], 50],
        'one hit, one wrong pick' => [['o1', 'o2'], 0],
        'both hits, one wrong pick' => [['o1', 'o3', 'o2'], 50],
        'both hits, two wrong picks' => [['o1', 'o3', 'o2', 'o4'], 0],
        'nothing right' => [['o2'], 0],
    ]);

    test('the score never goes below 0', function () {
        expect(gradeChoice(['o2', 'o3', 'o4'], ['o1'], multiple: true)->score)->toBe(0);
    });

    test('the score is rounded down, so 100 means everything is right', function () {
        expect(gradeChoice(['o1'], ['o1', 'o2', 'o3'], multiple: true, options: 5)->score)->toBe(33)
            ->and(gradeChoice(['o1', 'o2'], ['o1', 'o2', 'o3'], multiple: true, options: 5)->score)->toBe(66)
            ->and(gradeChoice(['o1', 'o2'], ['o1', 'o2', 'o3'], multiple: true, options: 5)->isCorrect)->toBeFalse();
    });

    test('one hit and one miss with a wrong pick scores 0 and is not correct', function () {
        $result = gradeChoice(['o1', 'o2'], ['o1', 'o3'], multiple: true);

        expect($result->score)->toBe(0)->and($result->isCorrect)->toBeFalse();
    });
});

describe('the breakdown', function () {
    test('the expected answer is the correct options', function () {
        expect(gradeChoice(['o1'], ['o2', 'o3'], multiple: true)->expected)->toBe(['selected' => ['o2', 'o3']]);
    });

    test('each correct option says whether it was picked and each wrong pick is listed', function () {
        $items = gradeChoice(['o1', 'o2'], ['o2', 'o3'], multiple: true)->items;

        expect($items)->toBe([
            ['id' => 'o2', 'correct' => true, 'expected' => 'o2'],
            ['id' => 'o3', 'correct' => false, 'expected' => 'o3'],
            ['id' => 'o1', 'correct' => false, 'expected' => null],
        ]);
    });
});

test('it refuses a payload that is not a multiple-choice one', function () {
    $content = new FillGapContent('A {{g1}}.');
    $solution = new FillGapSolution(['g1' => ['x']]);

    expect(fn () => (new MultipleChoiceGrader)->grade($content, $solution, new FillGapAnswer(['g1' => 'x'])))
        ->toThrow(InvalidArgumentException::class);
});
