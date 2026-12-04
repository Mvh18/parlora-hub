<?php

namespace Database\Factories;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonProgress>
 */
class LessonProgressFactory extends Factory
{
    /**
     * Define the model's default state: a lesson that was opened.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lesson_id' => Lesson::factory(),
            'status' => LessonStatus::InProgress,
            'last_viewed_at' => now(),
            'completed_at' => null,
        ];
    }

    /** A lesson the learner marked as complete. */
    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => LessonStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
