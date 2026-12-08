<?php

use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Grading\ExerciseGrader;
use App\Grading\GradeResult;
use Faker\Generator;
use Tests\Support\ExerciseGenerators;
use Tests\Support\Property;

/**
 * Grade a raw answer to a raw exercise through the dispatcher.
 *
 * @param  array{content: array<string, mixed>, solution: array<string, mixed>}  $exercise
 * @param  array<string, mixed>  $answer
 */
function gradeRaw(ExerciseType $type, array $exercise, array $answer): GradeResult
{
    [$content, $solution, $typed] = ExerciseGenerators::typed($type, $exercise['content'], $exercise['solution'], $answer);

    return (new ExerciseGrader)->grade($type, $content, $solution, $typed);
}

/** A generator of raw valid exercises, the case printed when a property fails. */
function exercisesOf(ExerciseType $type): Closure
{
    return fn (Generator $faker): array => ExerciseGenerators::exercise($faker, $type)['raw'];
}

test('the canonical answer of every generated exercise scores 100', function (ExerciseType $type) {
    Property::forAll(exercisesOf($type), function (array $exercise) use ($type) {
        $answer = ExerciseGenerators::canonicalAnswer($type, $exercise['content'], $exercise['solution']);
        $result = gradeRaw($type, $exercise, $answer);

        expect($result->score)->toBe(100)
            ->and($result->isCorrect)->toBeTrue()
            ->and($result->status)->toBe(AttemptStatus::Graded);
    });
})->with(ExerciseGenerators::GRADED);

test('the score stays between 0 and 100 and is_correct holds exactly when it is 100', function (ExerciseType $type) {
    Property::forAll(
        function (Generator $faker) use ($type): array {
            $exercise = ExerciseGenerators::exercise($faker, $type)['raw'];

            return [...$exercise, 'answer' => ExerciseGenerators::randomAnswer($faker, $type, $exercise['content'], $exercise['solution'])];
        },
        function (array $case) use ($type) {
            $result = gradeRaw($type, $case, $case['answer']);

            expect($result->score)->toBeGreaterThanOrEqual(0)
                ->toBeLessThanOrEqual(100)
                ->and($result->isCorrect)->toBe($result->score === 100);
        },
    );
})->with(ExerciseGenerators::GRADED);

test('shuffling the selected options does not change the score', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::MultipleChoice)['raw'];
            $exercise['content']['multiple'] = true;
            $ids = array_column($exercise['content']['options'], 'id');
            $exercise['answer'] = ['selected' => $faker->randomElements($ids, $faker->numberBetween(1, count($ids)))];

            return $exercise;
        },
        function (array $case) {
            $shuffled = $case['answer']['selected'];
            shuffle($shuffled);

            expect(gradeRaw(ExerciseType::MultipleChoice, $case, ['selected' => $shuffled])->score)
                ->toBe(gradeRaw(ExerciseType::MultipleChoice, $case, $case['answer'])->score);
        },
    );
});

test('shuffling the submitted pairs does not change the score', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::Matching)['raw'];
            $exercise['answer'] = ExerciseGenerators::randomAnswer($faker, ExerciseType::Matching, $exercise['content'], $exercise['solution']);

            return $exercise;
        },
        function (array $case) {
            $shuffled = $case['answer']['pairs'];
            shuffle($shuffled);

            expect(gradeRaw(ExerciseType::Matching, $case, ['pairs' => $shuffled])->score)
                ->toBe(gradeRaw(ExerciseType::Matching, $case, $case['answer'])->score);
        },
    );
});

test('fixing a wrong gap never lowers the score', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::FillGap)['raw'];
            $exercise['answer'] = ExerciseGenerators::randomAnswer($faker, ExerciseType::FillGap, $exercise['content'], $exercise['solution']);

            return $exercise;
        },
        function (array $case) {
            $before = gradeRaw(ExerciseType::FillGap, $case, $case['answer']);
            $wrong = array_values(array_filter($before->items, fn (array $item): bool => ! $item['correct']));

            foreach ($wrong as $item) {
                $fixed = $case['answer'];
                $fixed['answers'][$item['id']] = $case['solution']['answers'][$item['id']][0];

                $after = gradeRaw(ExerciseType::FillGap, $case, $fixed);

                expect($after->score)->toBeGreaterThan($before->score);
            }
        },
    );
});

test('breaking a right gap never raises the score', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::FillGap)['raw'];
            $exercise['answer'] = ExerciseGenerators::randomAnswer($faker, ExerciseType::FillGap, $exercise['content'], $exercise['solution']);
            $exercise['broken'] = ExerciseGenerators::wrongWord($faker);

            return $exercise;
        },
        function (array $case) {
            $before = gradeRaw(ExerciseType::FillGap, $case, $case['answer']);

            foreach ($before->items as $item) {
                $broken = $case['answer'];
                $broken['answers'][$item['id']] = $case['broken'];

                expect(gradeRaw(ExerciseType::FillGap, $case, $broken)->score)->toBeLessThanOrEqual($before->score);
            }
        },
    );
});

test('a reorder that is not an accepted order scores 0, and an accepted one 100', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::Reorder)['raw'];
            $ids = array_column($exercise['content']['tokens'], 'id');

            do {
                $candidate = $ids;
                shuffle($candidate);
            } while (in_array($candidate, $exercise['solution']['orders'], true));

            return [...$exercise, 'candidate' => $candidate];
        },
        function (array $case) {
            $wrong = gradeRaw(ExerciseType::Reorder, $case, ['order' => $case['candidate']]);

            expect($wrong->score)->toBe(0)->and($wrong->isCorrect)->toBeFalse();

            foreach ($case['solution']['orders'] as $order) {
                expect(gradeRaw(ExerciseType::Reorder, $case, ['order' => $order])->score)->toBe(100);
            }
        },
    );
});

test('a dictation missing a word, or with an extra one, is never 100', function () {
    Property::forAll(
        function (Generator $faker): array {
            $exercise = ExerciseGenerators::exercise($faker, ExerciseType::Dictation)['raw'];
            $exercise['solution']['accepted'] = [];
            $exercise['extra'] = ExerciseGenerators::wrongWord($faker);
            $exercise['dropped'] = $faker->numberBetween(0, 100);

            return $exercise;
        },
        function (array $case) {
            $words = explode(' ', rtrim($case['solution']['transcript'], '.'));
            $without = $words;
            array_splice($without, $case['dropped'] % count($words), 1);

            $missing = gradeRaw(ExerciseType::Dictation, $case, ['text' => implode(' ', $without) ?: '...']);
            $extra = gradeRaw(ExerciseType::Dictation, $case, ['text' => implode(' ', [...$words, $case['extra']])]);

            expect($missing->score)->toBeLessThan(100)->and($missing->isCorrect)->toBeFalse()
                ->and($extra->score)->toBeLessThan(100)->and($extra->isCorrect)->toBeFalse();
        },
    );
});

test('grading is deterministic', function (ExerciseType $type) {
    Property::forAll(
        function (Generator $faker) use ($type): array {
            $exercise = ExerciseGenerators::exercise($faker, $type)['raw'];

            return [...$exercise, 'answer' => ExerciseGenerators::randomAnswer($faker, $type, $exercise['content'], $exercise['solution'])];
        },
        fn (array $case) => expect(gradeRaw($type, $case, $case['answer']))->toEqual(gradeRaw($type, $case, $case['answer'])),
        runs: 30,
    );
})->with(ExerciseGenerators::GRADED);
