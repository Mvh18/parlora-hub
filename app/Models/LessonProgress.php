<?php

namespace App\Models;

use App\Enums\LessonStatus;
use Database\Factories\LessonProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What one learner has done with one lesson: opened it, or completed it.
 *
 * Rows of archived lessons are kept, so restoring a lesson brings its
 * progress back; every query that counts progress joins active lessons.
 *
 * @property int $id
 * @property int $user_id
 * @property int $lesson_id
 * @property LessonStatus $status
 * @property Carbon $last_viewed_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Lesson $lesson
 */
#[Fillable(['user_id', 'lesson_id', 'status', 'last_viewed_at', 'completed_at'])]
class LessonProgress extends Model
{
    /** @use HasFactory<LessonProgressFactory> */
    use HasFactory;

    protected $table = 'lesson_progress';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => LessonStatus::class,
            'last_viewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
