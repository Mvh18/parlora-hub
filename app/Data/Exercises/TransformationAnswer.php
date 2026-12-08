<?php

namespace App\Data\Exercises;

use Spatie\LaravelData\Data;

final class TransformationAnswer extends Data implements FitsContent
{
    public const MAX_LENGTH = 500;

    public function __construct(
        public string $text,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ['text' => ['required', 'string', 'max:'.self::MAX_LENGTH]];
    }

    /** A free-text answer has nothing to cross-check: its length is capped by the rules. */
    public function assertFits(Data $content): void {}
}
