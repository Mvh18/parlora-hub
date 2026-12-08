<?php

namespace App\Grading;

use App\Data\Exercises\RubricCriterion;
use App\Data\Exercises\SpeakingAnswer;
use App\Data\Exercises\SpeakingContent;
use App\Data\Exercises\SpeakingSolution;
use App\Data\Exercises\WritingAnswer;
use App\Data\Exercises\WritingContent;
use App\Data\Exercises\WritingSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * Writing and speaking are not marked by the server: the learner sees the
 * rubric and the model answer, then scores themselves. This grader only says
 * so: no score, no verdict, and the rubric and model answer to show.
 */
final class SelfAssessedGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if ($content instanceof WritingContent && $solution instanceof WritingSolution && $answer instanceof WritingAnswer) {
            return $this->awaiting($content->rubric, $solution->model_answer);
        }

        if ($content instanceof SpeakingContent && $solution instanceof SpeakingSolution && $answer instanceof SpeakingAnswer) {
            return $this->awaiting($content->rubric, $solution->model_answer);
        }

        throw new InvalidArgumentException('Expected writing or speaking payloads.');
    }

    /** @param  list<RubricCriterion>  $rubric */
    private function awaiting(array $rubric, ?string $modelAnswer): GradeResult
    {
        return GradeResult::awaitingSelfAssessment([
            'rubric' => array_map(fn (RubricCriterion $criterion): array => $criterion->toArray(), $rubric),
            'model_answer' => $modelAnswer,
        ]);
    }
}
