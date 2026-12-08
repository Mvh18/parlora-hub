<?php

namespace App\Data\Exercises;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class ReorderAnswer extends Data implements FitsContent
{
    /**
     * @param  array<int|string, string>  $order  token ids in the order the learner arranged them; a client
     *                                            may send them keyed, so read them through ids()
     */
    public function __construct(
        public array $order,
    ) {}

    /**
     * The token ids in the order the learner arranged them.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_values($this->order);
    }

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'order' => ['required', 'array', 'min:2', 'max:30'],
            'order.*' => ['required', 'string', 'max:40'],
        ];
    }

    public function assertFits(Data $content): void
    {
        if (! $content instanceof ReorderContent) {
            throw new InvalidArgumentException('Expected ReorderContent.');
        }

        $expected = ExerciseIds::of($content->tokens);
        $sent = $this->ids();
        sort($expected);
        sort($sent);

        AnswerErrors::throwIfAny($sent === $expected ? [] : [
            'order' => trans('validation.exercise_answer.order_not_permutation'),
        ]);
    }
}
