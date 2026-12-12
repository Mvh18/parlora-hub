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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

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
    /**
     * Server-detected MIME type to the extension stored. Chrome and Firefox
     * record WebM/Opus, Safari MP4/AAC; WebM audio is often detected as
     * `video/webm`, hence the video containers.
     */
    private const AUDIO_EXTENSIONS = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
        'audio/mp4' => 'mp4',
        'video/mp4' => 'mp4',
        'audio/x-m4a' => 'mp4',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/vnd.wave' => 'wav',
    ];

    public function store(Request $request, #[CurrentUser] User $user, Exercise $exercise, ExerciseGrader $grader): JsonResponse
    {
        // Phase 4: $this->authorize('view', $exercise->lesson->unit->level);

        $this->assertAnswerable($exercise);

        // A speaking answer is a recording: validate it first, store it under
        // a generated name and answer with the path the server wrote.
        $audioPath = $exercise->type === ExerciseType::Speaking ? $this->storeRecording($request, $user) : null;

        try {
            $input = $audioPath === null ? $request->all() : ['audio_path' => $audioPath];
            $answer = $grader->answerFrom($exercise->type, $input, $exercise->content);
            $result = $grader->grade($exercise->type, $exercise->content, $exercise->solution, $answer);

            $attempt = new ExerciseAttempt;
            $attempt->forceFill([
                'user_id' => $user->id,
                'exercise_id' => $exercise->id,
                'status' => $result->status,
                'answer' => $answer->toArray(),
                'score' => $result->score,
                'is_correct' => $result->isCorrect,
                'audio_path' => $audioPath,
                'feedback' => $this->feedback($exercise, $answer),
            ])->save();
        } catch (Throwable $exception) {
            // No attempt, no recording.
            if ($audioPath !== null) {
                Storage::disk('learner-audio')->delete($audioPath);
            }

            throw $exception;
        }

        return response()->json($this->payload($attempt, $result, $exercise, $user), 201);
    }

    /**
     * What cannot be answered yet: a dictation without its audio file.
     *
     * @throws ValidationException
     */
    private function assertAnswerable(Exercise $exercise): void
    {
        if ($exercise->type === ExerciseType::Dictation && $exercise->audio_path === null) {
            throw ValidationException::withMessages(['exercise' => [trans('validation.exercise.no_audio')]]);
        }
    }

    /**
     * Validate the `audio` upload by the type the server detects (never the
     * client's MIME type or file name) and its size, then store it as
     * `{user_id}/{ulid}.{ext}` on the private `learner-audio` disk.
     *
     * @return string the path relative to the disk
     *
     * @throws ValidationException
     */
    private function storeRecording(Request $request, User $user): string
    {
        $request->validate([
            'audio' => [
                'bail',
                'required',
                'file',
                'mimetypes:'.implode(',', array_keys(self::AUDIO_EXTENSIONS)),
                'max:'.config('hub.learner_audio_max_kb'),
            ],
        ], ['audio.required' => trans('validation.exercise.recording_required')]);

        $file = $request->file('audio');
        // The `mimetypes` rule above guarantees the detected type is a key.
        $extension = (string) Arr::get(self::AUDIO_EXTENSIONS, $file->getMimeType());
        $name = strtolower((string) Str::ulid()).'.'.$extension;

        // SpeakingAnswer::PATH_PATTERN accepts exactly this shape.
        $path = Storage::disk('learner-audio')->putFileAs((string) $user->id, $file, $name);

        if ($path === false) {
            throw new RuntimeException('The recording could not be stored.');
        }

        return $path;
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
