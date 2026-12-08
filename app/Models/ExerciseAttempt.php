<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Database\Factories\ExerciseAttemptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One answer a learner submitted to one exercise. Every submission is a new
 * row, so the history survives: the "current" result is the latest attempt,
 * `ORDER BY created_at DESC, id DESC`.
 *
 * Rows are never updated, except the single `awaiting_self_assessment` to
 * `self_assessed` transition. The model has no mass-assignable attributes:
 * the score, status and owner are written by the grading code, never copied
 * from a request.
 *
 * @property int $id
 * @property int $user_id
 * @property int $exercise_id
 * @property AttemptStatus $status
 * @property array<string, mixed> $answer The validated answer, shaped by the exercise type.
 * @property int|null $score 0-100, null until a self-assessment is done.
 * @property bool|null $is_correct True only for a fully right auto-graded answer; null when self-assessed.
 * @property array<string, mixed>|null $feedback
 * @property string|null $audio_path Path on the private `learner-audio` disk.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Exercise $exercise
 */
class ExerciseAttempt extends Model
{
    /** @use HasFactory<ExerciseAttemptFactory> */
    use HasFactory;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'answer' => 'array',
            'score' => 'integer',
            'is_correct' => 'boolean',
            'feedback' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
