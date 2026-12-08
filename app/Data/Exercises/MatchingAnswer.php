<?php

namespace App\Data\Exercises;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class MatchingAnswer extends Data implements FitsContent
{
    /**
     * @param  list<array{0: string, 1: string}>  $pairs  `[leftId, rightId]`; a left item left out is simply wrong
     */
    public function __construct(
        public array $pairs,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'pairs' => ['required', 'array', 'min:1', 'max:12'],
            'pairs.*' => ['required', 'array', 'size:2'],
            'pairs.*.0' => ['required', 'string', 'max:40'],
            'pairs.*.1' => ['required', 'string', 'max:40'],
        ];
    }

    public function assertFits(Data $content): void
    {
        if (! $content instanceof MatchingContent) {
            throw new InvalidArgumentException('Expected MatchingContent.');
        }

        $left = ExerciseIds::of($content->left);
        $right = ExerciseIds::of($content->right);
        $paired = [];
        $errors = [];

        foreach ($this->pairs as $index => $pair) {
            if (! in_array($pair[0], $left, true) || ! in_array($pair[1], $right, true)) {
                $errors["pairs.{$index}"] = trans('validation.exercise_answer.pair_unknown_id');

                continue;
            }

            if (in_array($pair[0], $paired, true)) {
                $errors["pairs.{$index}"] = trans('validation.exercise_answer.pair_left_repeated', ['id' => $pair[0]]);

                continue;
            }

            $paired[] = $pair[0];
        }

        AnswerErrors::throwIfAny($errors);
    }
}
