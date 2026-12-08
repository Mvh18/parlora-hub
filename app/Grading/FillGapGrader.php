<?php

namespace App\Grading;

use App\Data\Exercises\FillGapAnswer;
use App\Data\Exercises\FillGapContent;
use App\Data\Exercises\FillGapSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * One item per gap. A gap is right when what the learner typed, normalised,
 * equals any accepted answer, normalised. An empty gap is always wrong.
 */
final class FillGapGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof FillGapContent
            || ! $solution instanceof FillGapSolution
            || ! $answer instanceof FillGapAnswer) {
            throw new InvalidArgumentException('Expected fill-gap payloads.');
        }

        $items = [];
        $expected = [];
        $right = 0;

        foreach ($content->gapIds() as $gap) {
            $accepted = $solution->answers[$gap] ?? [];
            $typed = AnswerNormaliser::text($answer->valueOf($gap));
            $isRight = $typed !== '' && in_array($typed, array_map(AnswerNormaliser::text(...), $accepted), true);

            $items[] = ['id' => $gap, 'correct' => $isRight, 'expected' => $accepted[0] ?? null];
            $expected[$gap] = $accepted[0] ?? '';
            $right += $isRight ? 1 : 0;
        }

        return GradeResult::graded(Score::share($right, count($items)), $items, ['answers' => $expected]);
    }
}
