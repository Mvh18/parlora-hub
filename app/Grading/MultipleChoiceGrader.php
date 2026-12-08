<?php

namespace App\Grading;

use App\Data\Exercises\MultipleChoiceAnswer;
use App\Data\Exercises\MultipleChoiceContent;
use App\Data\Exercises\MultipleChoiceSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * Credit for each correct option picked; each wrong pick takes one back, down
 * to 0. For a single-answer question that is simply 100 or 0.
 */
final class MultipleChoiceGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof MultipleChoiceContent
            || ! $solution instanceof MultipleChoiceSolution
            || ! $answer instanceof MultipleChoiceAnswer) {
            throw new InvalidArgumentException('Expected multiple-choice payloads.');
        }

        $correct = $solution->correct;
        $selected = array_values(array_unique($answer->selected));
        $wrongPicks = array_values(array_diff($selected, $correct));
        $hits = count($correct) - count(array_diff($correct, $selected));

        $items = [];

        foreach ($correct as $id) {
            $items[] = ['id' => $id, 'correct' => in_array($id, $selected, true), 'expected' => $id];
        }

        foreach ($wrongPicks as $id) {
            $items[] = ['id' => $id, 'correct' => false, 'expected' => null];
        }

        return GradeResult::graded(
            Score::share($hits - count($wrongPicks), count($correct)),
            $items,
            ['selected' => $correct],
        );
    }
}
