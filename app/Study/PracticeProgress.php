<?php

namespace App\Study;

use App\Enums\AttemptStatus;
use App\Enums\ExerciseType;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Practice figures from the learner's attempts.
 *
 * Accuracy comes from the latest attempt at each exercise.
 * Only active content counts (active exercise, lesson, unit and level) and
 * only exercises that grade automatically: writing and speaking are scored by
 * the learner, and a dictation without an audio file cannot be attempted.
 * Phase 4 reads the level figure for its 80 % rule; lesson completion is not
 * touched.
 *
 * The practice screens also read how many exercises of each lesson are
 * answered (PracticeCount) and the last result of each exercise
 * (LastResult), which never carries an answer.
 */
final class PracticeProgress
{
    public function __construct(private readonly User $user) {}

    /** The accuracy of one level, in a single query. */
    public function levelAccuracy(Level $level): Accuracy
    {
        $row = $this->base()
            ->where('levels.id', $level->id)
            ->selectRaw('count(exercises.id) as total')
            ->selectRaw('count(latest.exercise_id) as answered')
            ->selectRaw('count(latest.exercise_id) filter (where latest.is_correct) as correct')
            ->first();

        return $this->accuracyOf($row);
    }

    /**
     * The accuracy of every active lesson, keyed by lesson id, in a single
     * query. A lesson with nothing to grade is present with a null percentage.
     *
     * @return array<int, Accuracy>
     */
    public function lessonAccuracies(): array
    {
        return $this->base()
            ->select('lessons.id as lesson_id')
            ->selectRaw('count(exercises.id) as total')
            ->selectRaw('count(latest.exercise_id) as answered')
            ->selectRaw('count(latest.exercise_id) filter (where latest.is_correct) as correct')
            ->groupBy('lessons.id')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->lesson_id => $this->accuracyOf($row)])
            ->all();
    }

    /**
     * Answered over total exercises of every active lesson, keyed by lesson
     * id, in a single query. Every exercise type counts, except dictations
     * without audio; writing and speaking count as answered once scored.
     *
     * @return array<int, PracticeCount>
     */
    public function lessonProgress(): array
    {
        $answered = DB::table('exercise_attempts')
            ->select('exercise_id')
            ->distinct()
            ->where('user_id', $this->user->id)
            ->whereIn('status', [AttemptStatus::Graded->value, AttemptStatus::SelfAssessed->value]);

        return $this->activeLessons()
            ->leftJoin('exercises', function (JoinClause $join): void {
                $join->on('exercises.lesson_id', '=', 'lessons.id')
                    ->whereNull('exercises.archived_at')
                    ->where(fn (JoinClause $audio) => $this->withAudio($audio));
            })
            ->leftJoinSub($answered, 'answered', 'answered.exercise_id', '=', 'exercises.id')
            ->select('lessons.id as lesson_id')
            ->selectRaw('count(exercises.id) as total')
            ->selectRaw('count(answered.exercise_id) as answered')
            ->groupBy('lessons.id')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->lesson_id => new PracticeCount((int) $row->answered, (int) $row->total),
            ])
            ->all();
    }

    /**
     * The latest attempt at each active exercise of the lesson, keyed by
     * exercise key, in a single query. Unanswered exercises are absent.
     *
     * @return array<string, LastResult>
     */
    public function lastResults(Lesson $lesson): array
    {
        return DB::table('exercise_attempts')
            ->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->selectRaw('distinct on (exercise_attempts.exercise_id) exercises.key, exercise_attempts.id, exercise_attempts.status, exercise_attempts.score, exercise_attempts.is_correct')
            ->where('exercise_attempts.user_id', $this->user->id)
            ->where('exercises.lesson_id', $lesson->id)
            ->whereNull('exercises.archived_at')
            ->orderBy('exercise_attempts.exercise_id')
            ->orderByDesc('exercise_attempts.created_at')
            ->orderByDesc('exercise_attempts.id')
            ->get()
            ->mapWithKeys(function (object $row): array {
                $status = AttemptStatus::from($row->status);

                return [(string) $row->key => new LastResult(
                    $status,
                    $row->score === null ? null : (int) $row->score,
                    $row->is_correct === null ? null : (bool) $row->is_correct,
                    $status === AttemptStatus::AwaitingSelfAssessment ? (int) $row->id : null,
                )];
            })
            ->all();
    }

    /**
     * Active lessons of active units of active levels, left-joined to their
     * gradable exercises and to the learner's latest attempt at each.
     */
    private function base(): Builder
    {
        return $this->activeLessons()
            ->leftJoin('exercises', function (JoinClause $join): void {
                $join->on('exercises.lesson_id', '=', 'lessons.id')
                    ->whereNull('exercises.archived_at')
                    ->whereIn('exercises.type', $this->gradableTypes())
                    ->where(fn (JoinClause $audio) => $this->withAudio($audio));
            })
            ->leftJoinSub($this->latestAttempts(), 'latest', 'latest.exercise_id', '=', 'exercises.id');
    }

    /** Active lessons of active units of active levels. */
    private function activeLessons(): Builder
    {
        return DB::table('lessons')
            ->join('units', 'units.id', '=', 'lessons.unit_id')
            ->join('levels', 'levels.id', '=', 'units.level_id')
            ->whereNull('lessons.archived_at')
            ->whereNull('units.archived_at')
            ->whereNull('levels.archived_at');
    }

    /** A dictation can only be attempted once its audio file is set. */
    private function withAudio(JoinClause $join): JoinClause
    {
        return $join->where('exercises.type', '!=', ExerciseType::Dictation->value)
            ->orWhereNotNull('exercises.audio_path');
    }

    /** One row per exercise the learner has attempted: its latest attempt. */
    private function latestAttempts(): Builder
    {
        return DB::table('exercise_attempts')
            ->selectRaw('distinct on (exercise_id) exercise_id, is_correct')
            ->where('user_id', $this->user->id)
            ->orderBy('exercise_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /** @return list<string> */
    private function gradableTypes(): array
    {
        return array_values(collect(ExerciseType::cases())
            ->reject(fn (ExerciseType $type): bool => in_array($type, [ExerciseType::Writing, ExerciseType::Speaking], true))
            ->map(fn (ExerciseType $type): string => $type->value)
            ->all());
    }

    private function accuracyOf(?object $row): Accuracy
    {
        return new Accuracy(
            (int) ($row->answered ?? 0),
            (int) ($row->correct ?? 0),
            (int) ($row->total ?? 0),
        );
    }
}
