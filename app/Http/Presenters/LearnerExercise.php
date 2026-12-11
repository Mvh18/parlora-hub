<?php

namespace App\Http\Presenters;

use App\Models\Exercise;

/**
 * The only shape an unanswered exercise may take in a response.
 *
 * It is an explicit list: no `solution`, no `explanation` and no passage
 * transcript, so a page that lists exercises cannot hand over the answer by
 * serialising a model. `tests/Support/SolutionLeaks.php` checks it.
 */
final class LearnerExercise
{
    /**
     * @return array{key: string, type: string, skill: string, prompt: string, content: array<string, mixed>, passage: string|null, has_audio: bool, position: int}
     */
    public static function of(Exercise $exercise): array
    {
        return [
            'key' => $exercise->key,
            'type' => $exercise->type->value,
            'skill' => $exercise->skill->value,
            'prompt' => $exercise->prompt,
            'content' => $exercise->content->toArray(),
            'passage' => $exercise->passage?->key,
            'has_audio' => $exercise->audio_path !== null,
            'position' => $exercise->position,
        ];
    }
}
