<?php

namespace App\Data\Exercises;

use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

/**
 * A learner's answer whose validity depends on the exercise it answers
 * (known option, gap, token and item ids; permutations; pairings), beyond what
 * the answer's own rules can express.
 */
interface FitsContent
{
    /**
     * @throws ValidationException naming every field that does not fit, as the answer sent it (`selected.0`, `order`, `answers.g2`)
     */
    public function assertFits(Data $content): void;
}
