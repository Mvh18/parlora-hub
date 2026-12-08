<?php

namespace App\Enums;

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use App\Data\Exercises\FillGapAnswer;
use App\Data\Exercises\FillGapContent;
use App\Data\Exercises\FillGapSolution;
use App\Data\Exercises\FitsContent;
use App\Data\Exercises\MatchingAnswer;
use App\Data\Exercises\MatchingContent;
use App\Data\Exercises\MatchingSolution;
use App\Data\Exercises\MultipleChoiceAnswer;
use App\Data\Exercises\MultipleChoiceContent;
use App\Data\Exercises\MultipleChoiceSolution;
use App\Data\Exercises\ReorderAnswer;
use App\Data\Exercises\ReorderContent;
use App\Data\Exercises\ReorderSolution;
use App\Data\Exercises\SpeakingAnswer;
use App\Data\Exercises\SpeakingContent;
use App\Data\Exercises\SpeakingSolution;
use App\Data\Exercises\TransformationAnswer;
use App\Data\Exercises\TransformationContent;
use App\Data\Exercises\TransformationSolution;
use App\Data\Exercises\ValidatesAgainstContent;
use App\Data\Exercises\WritingAnswer;
use App\Data\Exercises\WritingContent;
use App\Data\Exercises\WritingSolution;
use App\Enums\Concerns\HasValues;
use Spatie\LaravelData\Data;

/**
 * The exercise catalogue shared by lesson exercises and exam questions.
 *
 * Each case maps to one content class (shown to the learner), one solution
 * class (server only) and one answer class (what the learner sends) under
 * `App\Data\Exercises`.
 */
enum ExerciseType: string
{
    use HasValues;

    case MultipleChoice = 'multiple_choice';
    case FillGap = 'fill_gap';
    case Reorder = 'reorder';
    case Matching = 'matching';
    case Transformation = 'transformation';
    case Dictation = 'dictation';
    case Writing = 'writing';
    case Speaking = 'speaking';

    /** @return class-string<Data> */
    public function contentClass(): string
    {
        return match ($this) {
            self::MultipleChoice => MultipleChoiceContent::class,
            self::FillGap => FillGapContent::class,
            self::Reorder => ReorderContent::class,
            self::Matching => MatchingContent::class,
            self::Transformation => TransformationContent::class,
            self::Dictation => DictationContent::class,
            self::Writing => WritingContent::class,
            self::Speaking => SpeakingContent::class,
        };
    }

    /** @return class-string<Data&ValidatesAgainstContent> */
    public function solutionClass(): string
    {
        return match ($this) {
            self::MultipleChoice => MultipleChoiceSolution::class,
            self::FillGap => FillGapSolution::class,
            self::Reorder => ReorderSolution::class,
            self::Matching => MatchingSolution::class,
            self::Transformation => TransformationSolution::class,
            self::Dictation => DictationSolution::class,
            self::Writing => WritingSolution::class,
            self::Speaking => SpeakingSolution::class,
        };
    }

    /**
     * The class a learner's answer to this type is read into.
     *
     * @return class-string<Data&FitsContent>
     */
    public function answerClass(): string
    {
        return match ($this) {
            self::MultipleChoice => MultipleChoiceAnswer::class,
            self::FillGap => FillGapAnswer::class,
            self::Reorder => ReorderAnswer::class,
            self::Matching => MatchingAnswer::class,
            self::Transformation => TransformationAnswer::class,
            self::Dictation => DictationAnswer::class,
            self::Writing => WritingAnswer::class,
            self::Speaking => SpeakingAnswer::class,
        };
    }

    /** Whether Phase 3 should skip the exercise until it has an audio file. */
    public function requiresAudio(): bool
    {
        return $this === self::Dictation;
    }
}
