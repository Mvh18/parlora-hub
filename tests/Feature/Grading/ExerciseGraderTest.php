<?php

use App\Data\Exercises\FillGapAnswer;
use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Grading\ExerciseGrader;
use App\Models\ExamQuestion;
use App\Models\Exercise;
use Illuminate\Validation\ValidationException;
use Tests\Support\ExerciseGenerators;

/** The right answer to the sample exercise of each type. */
function sampleAnswer(ExerciseType $type): array
{
    return match ($type) {
        ExerciseType::MultipleChoice => ['selected' => ['b']],
        ExerciseType::FillGap => ['answers' => ['g1' => 'goes', 'g2' => 'comes']],
        ExerciseType::Reorder => ['order' => ['t1', 't2', 't3']],
        ExerciseType::Matching => ['pairs' => [['l1', 'r1'], ['l2', 'r2']]],
        ExerciseType::Transformation => ['text' => 'I have been learning English for three years.'],
        ExerciseType::Dictation => ['text' => 'The weather is lovely today.'],
        ExerciseType::Writing => ['text' => 'Hi Anna, I had a great weekend.'],
        ExerciseType::Speaking => ['audio_path' => '7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm'],
    };
}

describe('answerFrom()', function () {
    test('builds the typed answer of the type', function () {
        $exercise = Exercise::factory()->fillGap()->create();

        $answer = (new ExerciseGrader)->answerFrom($exercise->type, ['answers' => ['g1' => 'goes', 'g2' => 'gets']], $exercise->content);

        expect($answer)->toBeInstanceOf(FillGapAnswer::class)
            ->and($answer->answers)->toBe(['g1' => 'goes', 'g2' => 'gets']);
    });

    test('rejects a malformed answer, naming the field', function () {
        $exercise = Exercise::factory()->multipleChoice()->create();

        try {
            (new ExerciseGrader)->answerFrom($exercise->type, ['selected' => 'b'], $exercise->content);
            $this->fail('A malformed answer was accepted.');
        } catch (ValidationException $exception) {
            expect(array_keys($exception->errors()))->toContain('selected');
        }
    });

    test('rejects an answer that does not fit the content, naming the field', function () {
        $exercise = Exercise::factory()->multipleChoice()->create();

        try {
            (new ExerciseGrader)->answerFrom($exercise->type, ['selected' => ['z']], $exercise->content);
            $this->fail('An unknown option was accepted.');
        } catch (ValidationException $exception) {
            expect(array_keys($exception->errors()))->toBe(['selected.0']);
        }
    });

    test('knows every type', function (ExerciseType $type) {
        $exercise = Exercise::factory()->ofType($type)->create();

        $answer = (new ExerciseGrader)->answerFrom($type, sampleAnswer($type), $exercise->content);

        expect($answer)->toBeInstanceOf($type->answerClass());
    })->with(ExerciseType::cases());
});

describe('grade()', function () {
    test('marks every automatic type with its own grader', function (ExerciseType $type) {
        $exercise = Exercise::factory()->ofType($type)->create();
        $answer = (new ExerciseGrader)->answerFrom($type, sampleAnswer($type), $exercise->content);

        $result = (new ExerciseGrader)->grade($type, $exercise->content, $exercise->solution, $answer);

        expect($result->score)->toBe(100)
            ->and($result->isCorrect)->toBeTrue()
            ->and($result->status)->toBe(AttemptStatus::Graded);
    })->with(array_map(fn (ExerciseType $type) => $type, ExerciseGenerators::GRADED));

    test('sends writing and speaking to self-assessment', function (ExerciseType $type) {
        $exercise = Exercise::factory()->ofType($type)->create();
        $answer = (new ExerciseGrader)->answerFrom($type, sampleAnswer($type), $exercise->content);

        $result = (new ExerciseGrader)->grade($type, $exercise->content, $exercise->solution, $answer);

        expect($result->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
            ->and($result->score)->toBeNull()
            ->and($result->isCorrect)->toBeNull();
    })->with([ExerciseType::Writing, ExerciseType::Speaking]);

    test('marks a wrong answer', function () {
        $exercise = Exercise::factory()->multipleChoice()->create();
        $answer = (new ExerciseGrader)->answerFrom($exercise->type, ['selected' => ['a']], $exercise->content);

        $result = (new ExerciseGrader)->grade($exercise->type, $exercise->content, $exercise->solution, $answer);

        expect($result->score)->toBe(0)->and($result->isCorrect)->toBeFalse();
    });

    test('grades the payloads of an exam question with the same rules', function (ExerciseType $type) {
        $question = ExamQuestion::factory()->ofType($type)->create();
        $answer = (new ExerciseGrader)->answerFrom($question->type, sampleAnswer($type), $question->content);

        $result = (new ExerciseGrader)->grade($question->type, $question->content, $question->solution, $answer);

        expect($result->score)->toBe(100)->and($result->isCorrect)->toBeTrue();
    })->with(ExerciseGenerators::GRADED);

    test('an exam question and an exercise with the same payloads get the same result', function () {
        $exercise = Exercise::factory()->fillGap()->create();
        $question = ExamQuestion::factory()->fillGap()->create();
        $input = ['answers' => ['g1' => 'goes', 'g2' => 'x']];
        $grader = new ExerciseGrader;

        $fromExercise = $grader->grade($exercise->type, $exercise->content, $exercise->solution, $grader->answerFrom($exercise->type, $input, $exercise->content));
        $fromQuestion = $grader->grade($question->type, $question->content, $question->solution, $grader->answerFrom($question->type, $input, $question->content));

        expect($fromQuestion)->toEqual($fromExercise)->and($fromExercise->score)->toBe(50);
    });

    test('refuses an answer of another type', function () {
        $exercise = Exercise::factory()->multipleChoice()->create();

        expect(fn () => (new ExerciseGrader)->grade($exercise->type, $exercise->content, $exercise->solution, new FillGapAnswer(['g1' => 'x'])))
            ->toThrow(InvalidArgumentException::class);
    });
});
