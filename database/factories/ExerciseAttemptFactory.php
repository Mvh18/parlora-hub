<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExerciseAttempt>
 */
class ExerciseAttemptFactory extends Factory
{
    /**
     * Define the model's default state: the right answer to the default
     * multiple-choice exercise.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exercise_id' => Exercise::factory(),
            'status' => AttemptStatus::Graded,
            'answer' => ['selected' => ['b']],
            'score' => 100,
            'is_correct' => true,
            'feedback' => null,
            'audio_path' => null,
        ];
    }

    /** A wrong answer to the default multiple-choice exercise. */
    public function wrong(): static
    {
        return $this->state(fn () => [
            'answer' => ['selected' => ['a']],
            'score' => 0,
            'is_correct' => false,
        ]);
    }

    /** A written answer whose rubric the learner has not scored yet. */
    public function awaitingSelfAssessment(): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::AwaitingSelfAssessment,
            'answer' => ['text' => 'Hi Anna, I had a great weekend.'],
            'score' => null,
            'is_correct' => null,
        ]);
    }
}
