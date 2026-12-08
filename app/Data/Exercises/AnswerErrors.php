<?php

namespace App\Data\Exercises;

use Illuminate\Validation\ValidationException;

/**
 * Collects what is wrong with an answer and reports it as one 422.
 */
final class AnswerErrors
{
    /**
     * Throw when any error was collected.
     *
     * @param  array<string, string>  $errors  message by failing field
     *
     * @throws ValidationException
     */
    public static function throwIfAny(array $errors): void
    {
        if ($errors === []) {
            return;
        }

        throw ValidationException::withMessages(array_map(fn (string $message): array => [$message], $errors));
    }
}
