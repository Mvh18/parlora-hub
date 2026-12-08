<?php

namespace App\Grading;

use App\Data\Exercises\FitsContent;
use App\Enums\ExerciseType;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * The entry point for marking: builds a checked answer from what a learner
 * sent, and sends it to the grader of its type.
 *
 * It works on typed payloads, so a lesson exercise and an exam question, which
 * share the same catalogue, are graded by exactly the same rules.
 */
final class ExerciseGrader
{
    /**
     * Read what a learner sent into the answer class of the type, and check
     * that it fits the exercise.
     *
     * @param  array<string, mixed>  $input
     * @return Data&FitsContent
     *
     * @throws ValidationException naming the failing field
     */
    public function answerFrom(ExerciseType $type, array $input, Data $content): Data
    {
        $class = $type->answerClass();

        $class::validate($input);

        $answer = $class::from($input);
        $answer->assertFits($content);

        return $answer;
    }

    /**
     * @throws InvalidArgumentException when a payload is not the one of the type
     */
    public function grade(ExerciseType $type, Data $content, Data $solution, Data $answer): GradeResult
    {
        return $this->graderFor($type)->grade($content, $solution, $answer);
    }

    /** An exhaustive `match`: a new exercise type fails static analysis until it has a grader. */
    private function graderFor(ExerciseType $type): Grader
    {
        return match ($type) {
            ExerciseType::MultipleChoice => new MultipleChoiceGrader,
            ExerciseType::FillGap => new FillGapGrader,
            ExerciseType::Reorder => new ReorderGrader,
            ExerciseType::Matching => new MatchingGrader,
            ExerciseType::Transformation => new TransformationGrader,
            ExerciseType::Dictation => new DictationGrader,
            ExerciseType::Writing, ExerciseType::Speaking => new SelfAssessedGrader,
        };
    }
}
