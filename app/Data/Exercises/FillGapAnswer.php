<?php

namespace App\Data\Exercises;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class FillGapAnswer extends Data implements FitsContent
{
    /**
     * @param  array<string, string|null>  $answers  what the learner typed, by gap id. A gap left empty is
     *                                               "" or null (the request pipeline turns "" into null) and
     *                                               counts as wrong, not as an error.
     */
    public function __construct(
        public array $answers,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** What the learner typed in a gap, "" when it was left empty. */
    public function valueOf(string $gapId): string
    {
        return (string) ($this->answers[$gapId] ?? '');
    }

    public function assertFits(Data $content): void
    {
        if (! $content instanceof FillGapContent) {
            throw new InvalidArgumentException('Expected FillGapContent.');
        }

        $gaps = $content->gapIds();
        $sent = array_map('strval', array_keys($this->answers));
        $errors = [];

        foreach ($gaps as $id) {
            if (! in_array($id, $sent, true)) {
                $errors["answers.{$id}"] = trans('validation.exercise_answer.gap_missing', ['id' => $id]);
            }
        }

        foreach ($sent as $id) {
            if (! in_array($id, $gaps, true)) {
                $errors["answers.{$id}"] = trans('validation.exercise_answer.gap_unknown', ['id' => $id]);
            }
        }

        AnswerErrors::throwIfAny($errors);
    }
}
