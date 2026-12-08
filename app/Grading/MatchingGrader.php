<?php

namespace App\Grading;

use App\Data\Exercises\MatchingAnswer;
use App\Data\Exercises\MatchingContent;
use App\Data\Exercises\MatchingSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * One item per solution pair. A left item that is missing, or paired with the
 * wrong right item (a distractor included), is wrong.
 */
final class MatchingGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof MatchingContent
            || ! $solution instanceof MatchingSolution
            || ! $answer instanceof MatchingAnswer) {
            throw new InvalidArgumentException('Expected matching payloads.');
        }

        $chosen = [];

        foreach ($answer->pairs as [$left, $right]) {
            $chosen[$left] ??= $right;
        }

        $items = [];
        $right = 0;

        foreach ($solution->pairs as [$left, $partner]) {
            $isRight = ($chosen[$left] ?? null) === $partner;

            $items[] = ['id' => $left, 'correct' => $isRight, 'expected' => $partner];
            $right += $isRight ? 1 : 0;
        }

        return GradeResult::graded(Score::share($right, count($items)), $items, ['pairs' => $solution->pairs]);
    }
}
