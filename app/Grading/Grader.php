<?php

namespace App\Grading;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * Marks one answer to one exercise type.
 *
 * Graders are pure: they take typed payloads, never models, and touch neither
 * the database nor the clock. That is what lets the same rules grade a lesson
 * exercise today and an exam question in Phase 4.
 */
interface Grader
{
    /**
     * @throws InvalidArgumentException when a payload is not the one of this grader's type
     */
    public function grade(Data $content, Data $solution, Data $answer): GradeResult;
}
