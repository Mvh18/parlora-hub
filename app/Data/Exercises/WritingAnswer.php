<?php

namespace App\Data\Exercises;

use Spatie\LaravelData\Data;

final class WritingAnswer extends Data implements FitsContent
{
    public const MAX_LENGTH = 10000;

    public function __construct(
        public string $text,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ['text' => ['required', 'string', 'max:'.self::MAX_LENGTH]];
    }

    /**
     * Nothing to cross-check. The word limits of the content are reported
     * back to the learner, not enforced, so a short text is still stored.
     */
    public function assertFits(Data $content): void {}
}
