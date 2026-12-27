<?php

namespace Database\Factories;

use App\Enums\CefrLevel;
use App\Models\Level;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Level>
 */
class LevelFactory extends Factory
{
    /**
     * Define the model's default state: a distinct CEFR level each time (at
     * most five per test, one per level), never one the test already saved.
     * The values are closures so that `code()` does not use up a level.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fn (): CefrLevel => $this->freeCode(),
            'key' => fn (array $attributes): string => $this->attributesFor($attributes['code'])['key'],
            'title' => fn (array $attributes): string => $this->attributesFor($attributes['code'])['title'],
            'position' => fn (array $attributes): int => $this->attributesFor($attributes['code'])['position'],
            'pass_threshold' => 70,
        ];
    }

    private function freeCode(): CefrLevel
    {
        $taken = Level::query()->pluck('key')->all();
        $free = array_filter(CefrLevel::cases(), fn (CefrLevel $level) => ! in_array(strtolower($level->value), $taken, true));

        return fake()->unique()->randomElement($free);
    }

    /** A specific level, with its natural position and key. */
    public function code(CefrLevel $level): static
    {
        return $this->state(fn () => $this->attributesFor($level));
    }

    /** @return array{key: string, code: CefrLevel, title: string, position: int, pass_threshold: int} */
    private function attributesFor(CefrLevel|string $level): array
    {
        $level = $level instanceof CefrLevel ? $level : CefrLevel::from($level);

        return [
            'key' => strtolower($level->value),
            'code' => $level,
            'title' => $level->value.' course',
            'position' => $level->position(),
            'pass_threshold' => 70,
        ];
    }
}
