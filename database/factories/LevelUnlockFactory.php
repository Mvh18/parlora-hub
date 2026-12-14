<?php

namespace Database\Factories;

use App\Enums\UnlockSource;
use App\Models\Level;
use App\Models\LevelUnlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LevelUnlock>
 */
class LevelUnlockFactory extends Factory
{
    /**
     * Define the model's default state: a level unlocked by hand.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'level_id' => Level::factory(),
            'source' => UnlockSource::Manual,
        ];
    }

    public function initial(): static
    {
        return $this->state(fn () => ['source' => UnlockSource::Initial]);
    }

    public function exam(): static
    {
        return $this->state(fn () => ['source' => UnlockSource::Exam]);
    }

    public function placement(): static
    {
        return $this->state(fn () => ['source' => UnlockSource::Placement]);
    }

    public function manual(): static
    {
        return $this->state(fn () => ['source' => UnlockSource::Manual]);
    }
}
