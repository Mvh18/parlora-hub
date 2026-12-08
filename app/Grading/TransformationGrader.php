<?php

namespace App\Grading;

use App\Data\Exercises\TransformationAnswer;
use App\Data\Exercises\TransformationContent;
use App\Data\Exercises\TransformationSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * All or nothing, against any accepted rewrite, after normalisation. A
 * missing word or a spelling mistake makes the sentence wrong.
 */
final class TransformationGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof TransformationContent
            || ! $solution instanceof TransformationSolution
            || ! $answer instanceof TransformationAnswer) {
            throw new InvalidArgumentException('Expected transformation payloads.');
        }

        $typed = AnswerNormaliser::text($answer->text);
        $right = $typed !== '' && in_array($typed, array_map(AnswerNormaliser::text(...), $solution->accepted), true);

        return GradeResult::graded(
            $right ? 100 : 0,
            [['id' => 'text', 'correct' => $right, 'expected' => null]],
            ['text' => $solution->accepted[0]],
        );
    }
}
