<?php

namespace App\Http\Controllers;

use App\Data\Exercises\WritingAnswer;
use App\Data\Exercises\WritingContent;
use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Grading\ExerciseGrader;
use App\Grading\GradeResult;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Grades one answer on the server, stores the attempt and returns the result.
 *
 * The response is the only place a solution leaves the server: the expected
 * answer and the explanation of the exercise the learner has just answered,
 * and nothing else. The endpoint is an answer oracle by nature; the
 * `exercise-attempts` limiter bounds it, and exam questions must not use it.
 */
class ExerciseAttemptController extends Controller
{
    public function store(Request $request, #[CurrentUser] User $user, Exercise $exercise, ExerciseGrader $grader): JsonResponse
    {
        // Phase 4: $this->authorize('view', $exercise->lesson->unit->level);

        $this->assertAnswerable($exercise);

        $answer = $grader->answerFrom($exercise->type, $request->all(), $exercise->content);
        $result = $grader->grade($exercise->type, $exercise->content, $exercise->solution, $answer);

        $attempt = new ExerciseAttempt;
        $attempt->forceFill([
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
            'status' => $result->status,
            'answer' => $answer->toArray(),
            'score' => $result->score,
            'is_correct' => $result->isCorrect,
            'feedback' => $this->feedback($exercise, $answer),
        ])->save();

        return response()->json($this->payload($attempt, $result, $exercise, $user), 201);
    }

    /**
     * What cannot be answered yet: a dictation without its audio file, and
     * speaking, which needs the recording upload.
     *
     * @throws ValidationException
     */
    private function assertAnswerable(Exercise $exercise): void
    {
        if ($exercise->type === ExerciseType::Dictation && $exercise->audio_path === null) {
            throw ValidationException::withMessages(['exercise' => [trans('validation.exercise.no_audio')]]);
        }

        if ($exercise->type === ExerciseType::Speaking) {
            throw ValidationException::withMessages(['audio' => [trans('validation.exercise.recording_required')]]);
        }
    }

    /**
     * Informative figures stored with the attempt: for writing, the word
     * count and whether it is inside the limits. Never a reason to refuse.
     *
     * @return array<string, mixed>|null
     */
    private function feedback(Exercise $exercise, mixed $answer): ?array
    {
        if (! $answer instanceof WritingAnswer || ! $exercise->content instanceof WritingContent) {
            return null;
        }

        $words = count(preg_split('/\s+/u', trim($answer->text), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return [
            'word_count' => $words,
            'within_word_limits' => $words >= $exercise->content->min_words && $words <= $exercise->content->max_words,
        ];
    }

    /** @return array<string, mixed> */
    private function payload(ExerciseAttempt $attempt, GradeResult $result, Exercise $exercise, User $user): array
    {
        $payload = [
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status->value,
                'score' => $attempt->score,
                'is_correct' => $attempt->is_correct,
            ],
        ];

        if ($attempt->status === AttemptStatus::AwaitingSelfAssessment) {
            $payload += [
                'rubric' => $result->expected['rubric'],
                'model_answer' => $result->expected['model_answer'],
                'feedback' => $attempt->feedback,
            ];
        } else {
            $payload += ['items' => $result->items, 'expected' => $result->expected];
        }

        $payload['explanation'] = self::explanation($exercise, $user);

        return $payload;
    }

    /** The explanation in the learner's theory locale, with English as fallback. */
    private static function explanation(Exercise $exercise, User $user): ?string
    {
        $translations = $exercise->getTranslations('explanation');
        $text = $translations[$user->theory_locale] ?? $translations['en'] ?? null;

        return is_string($text) && $text !== '' ? $text : null;
    }
}
