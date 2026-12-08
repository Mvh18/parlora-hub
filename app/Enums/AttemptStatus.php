<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Where an exercise attempt stands.
 *
 * Auto-graded types are `graded` as soon as they are stored. Writing and
 * speaking start as `awaiting_self_assessment` and become `self_assessed` once
 * the learner has scored themselves against the rubric: the only transition an
 * attempt ever makes.
 */
enum AttemptStatus: string
{
    use HasValues;

    case Graded = 'graded';
    case AwaitingSelfAssessment = 'awaiting_self_assessment';
    case SelfAssessed = 'self_assessed';
}
