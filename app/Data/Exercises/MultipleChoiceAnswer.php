<?php

namespace App\Data\Exercises;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class MultipleChoiceAnswer extends Data implements FitsContent
{
    /**
     * @param  list<string>  $selected  ids of the chosen options
     */
    public function __construct(
        public array $selected,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'selected' => ['required', 'array', 'min:1', 'max:8'],
            'selected.*' => ['required', 'string', 'max:40', 'distinct'],
        ];
    }

    public function assertFits(Data $content): void
    {
        if (! $content instanceof MultipleChoiceContent) {
            throw new InvalidArgumentException('Expected MultipleChoiceContent.');
        }

        $ids = ExerciseIds::of($content->options);
        $errors = [];

        foreach ($this->selected as $index => $id) {
            if (! in_array($id, $ids, true)) {
                $errors["selected.{$index}"] = trans('validation.exercise_answer.option_unknown', ['id' => $id]);
            }
        }

        if (! $content->multiple && count($this->selected) > 1) {
            $errors['selected'] = trans('validation.exercise_answer.single_option');
        }

        AnswerErrors::throwIfAny($errors);
    }
}
