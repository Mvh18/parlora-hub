<?php

namespace App\Grading;

use App\Data\Exercises\RubricCriterion;
use App\Data\Exercises\SpeakingContent;
use App\Data\Exercises\SpeakingSolution;
use App\Data\Exercises\WritingContent;
use App\Data\Exercises\WritingSolution;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use InvalidArgumentException;

/**
 * The JSON a learner receives about their own attempt. It is the only place
 * a solution leaves the server, and only for the exercise just answered (or,
 * for a pending self-assessment, answered earlier by the same learner).
 */
final class AttemptPayload
{
    /** @return array{id: int, status: string, score: int|null, is_correct: bool|null} */
    public static function attempt(ExerciseAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'status' => $attempt->status->value,
            'score' => $attempt->score,
            'is_correct' => $attempt->is_correct,
        ];
    }

    /**
     * What the learner needs to score a writing or speaking attempt: the
     * exercise's current rubric, its model answer, the stored feedback and
     * the explanation.
     *
     * @return array{attempt: array<string, mixed>, rubric: list<array<string, mixed>>, model_answer: string|null, feedback: array<string, mixed>|null, explanation: string|null}
     */
    public static function selfAssessment(ExerciseAttempt $attempt, Exercise $exercise, User $user): array
    {
        $content = $exercise->content;
        $solution = $exercise->solution;

        if (! ($content instanceof WritingContent && $solution instanceof WritingSolution)
            && ! ($content instanceof SpeakingContent && $solution instanceof SpeakingSolution)) {
            throw new InvalidArgumentException('Only writing and speaking are self-assessed.');
        }

        return [
            'attempt' => self::attempt($attempt),
            'rubric' => array_map(fn (RubricCriterion $criterion): array => $criterion->toArray(), $content->rubric),
            'model_answer' => $solution->model_answer,
            'feedback' => $attempt->feedback,
            'explanation' => self::explanation($exercise, $user),
        ];
    }

    /** The explanation in the learner's theory locale, with English as fallback. */
    public static function explanation(Exercise $exercise, User $user): ?string
    {
        $translations = $exercise->getTranslations('explanation');
        $text = $translations[$user->theory_locale] ?? $translations['en'] ?? null;

        return is_string($text) && $text !== '' ? $text : null;
    }
}
