<?php

namespace App\Grading;

use App\Data\Exercises\ReorderAnswer;
use App\Data\Exercises\ReorderContent;
use App\Data\Exercises\ReorderSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * All or nothing, against any accepted order. Credit for tokens in the right
 * place would reward a sentence that is still wrong.
 */
final class ReorderGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof ReorderContent
            || ! $solution instanceof ReorderSolution
            || ! $answer instanceof ReorderAnswer) {
            throw new InvalidArgumentException('Expected reorder payloads.');
        }

        $right = in_array($answer->ids(), $solution->orders, true);

        return GradeResult::graded(
            $right ? 100 : 0,
            [['id' => 'order', 'correct' => $right, 'expected' => null]],
            ['order' => $solution->orders[0]],
        );
    }
}
