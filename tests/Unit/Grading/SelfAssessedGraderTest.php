<?php

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Grading\GradeResult;
use App\Grading\SelfAssessedGrader;
use Database\Factories\Support\ExerciseSamples;
use Tests\Support\ExerciseGenerators;

function gradeSelfAssessed(ExerciseType $type, array $answer, array $solution = []): GradeResult
{
    return (new SelfAssessedGrader)->grade(
        ...ExerciseGenerators::typed($type, ExerciseSamples::content($type), [...ExerciseSamples::solution($type), ...$solution], $answer),
    );
}

test('a writing answer waits for the learner to score it', function () {
    $result = gradeSelfAssessed(ExerciseType::Writing, ['text' => 'Hi Anna, I had a nice weekend.']);

    expect($result->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
        ->and($result->score)->toBeNull()
        ->and($result->isCorrect)->toBeNull()
        ->and($result->items)->toBe([]);
});

test('a speaking answer waits too', function () {
    $result = gradeSelfAssessed(ExerciseType::Speaking, ['audio_path' => '7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm']);

    expect($result->status)->toBe(AttemptStatus::AwaitingSelfAssessment)
        ->and($result->score)->toBeNull()
        ->and($result->isCorrect)->toBeNull();
});

test('the expected side is the rubric and the model answer', function () {
    $result = gradeSelfAssessed(ExerciseType::Writing, ['text' => 'Hi.']);

    expect($result->expected['model_answer'])->toBe('Hi Anna, I had a great weekend...')
        ->and($result->expected['rubric'])->toHaveCount(2)
        ->and($result->expected['rubric'][0])->toMatchArray(['key' => 'task', 'max_points' => 5])
        ->and($result->expected['rubric'][0]['description'])->toBe(['en' => 'Answers the task', 'es' => 'Responde a la tarea']);
});

test('a speaking exercise may have no model answer', function () {
    $result = gradeSelfAssessed(ExerciseType::Speaking, ['audio_path' => '7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm'], ['model_answer' => null]);

    expect($result->expected['model_answer'])->toBeNull();
});

test('it refuses a payload that is not a writing or speaking one', function () {
    expect(fn () => (new SelfAssessedGrader)->grade(
        new DictationContent,
        new DictationSolution('Hello.'),
        new DictationAnswer('Hello.'),
    ))->toThrow(InvalidArgumentException::class);
});
