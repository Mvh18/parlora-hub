<?php

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\FillGapAnswer;
use App\Data\Exercises\FitsContent;
use App\Data\Exercises\MatchingAnswer;
use App\Data\Exercises\MultipleChoiceAnswer;
use App\Data\Exercises\ReorderAnswer;
use App\Data\Exercises\SpeakingAnswer;
use App\Data\Exercises\TransformationAnswer;
use App\Data\Exercises\WritingAnswer;
use App\Enums\ExerciseType;
use Database\Factories\Support\ExerciseSamples;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

/**
 * Validate an answer the way the grading endpoint will: its own rules first,
 * then the cross-check against the exercise content.
 *
 * @param  array<string, mixed>  $answer
 * @param  array<string, mixed>  $content  overrides of the sample content
 * @return array<string, list<string>> the messages by failing field, or [] when it fits
 */
function answerProblems(ExerciseType $type, array $answer, array $content = []): array
{
    $answerClass = $type->answerClass();
    $typedContent = $type->contentClass()::from([...ExerciseSamples::content($type), ...$content]);

    try {
        $answerClass::validate($answer);
        $answerClass::from($answer)->assertFits($typedContent);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

/** The fields an answer is rejected on. */
function answerErrors(ExerciseType $type, array $answer, array $content = []): array
{
    return array_keys(answerProblems($type, $answer, $content));
}

test('every type has an answer class', function (ExerciseType $type) {
    expect(class_exists($type->answerClass()))->toBeTrue()
        ->and(is_subclass_of($type->answerClass(), Data::class))->toBeTrue()
        ->and(is_subclass_of($type->answerClass(), FitsContent::class))->toBeTrue();
})->with(ExerciseType::cases());

test('each type maps to its own answer class', function () {
    expect(ExerciseType::MultipleChoice->answerClass())->toBe(MultipleChoiceAnswer::class)
        ->and(ExerciseType::FillGap->answerClass())->toBe(FillGapAnswer::class)
        ->and(ExerciseType::Reorder->answerClass())->toBe(ReorderAnswer::class)
        ->and(ExerciseType::Matching->answerClass())->toBe(MatchingAnswer::class)
        ->and(ExerciseType::Transformation->answerClass())->toBe(TransformationAnswer::class)
        ->and(ExerciseType::Dictation->answerClass())->toBe(DictationAnswer::class)
        ->and(ExerciseType::Writing->answerClass())->toBe(WritingAnswer::class)
        ->and(ExerciseType::Speaking->answerClass())->toBe(SpeakingAnswer::class);
});

describe('multiple choice', function () {
    test('an option of the question fits and reads back typed', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => ['b']]))->toBe([])
            ->and(MultipleChoiceAnswer::from(['selected' => ['b']])->selected)->toBe(['b']);
    });

    test('an unknown option is rejected on its own position', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => ['z']]))->toBe(['selected.0']);
    });

    test('the message names the unknown option', function () {
        expect(answerProblems(ExerciseType::MultipleChoice, ['selected' => ['z']])['selected.0'][0])->toContain('"z"');
    });

    test('several options for a single-answer question are rejected', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => ['a', 'b']]))->toBe(['selected']);
    });

    test('several options are fine when the question allows them', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => ['a', 'c']], ['multiple' => true]))->toBe([]);
    });

    test('nothing selected is rejected', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => []]))->toBe(['selected']);
    });

    test('the same option twice is rejected', function () {
        expect(answerErrors(ExerciseType::MultipleChoice, ['selected' => ['a', 'a']], ['multiple' => true]))->toContain('selected.1');
    });
});

describe('fill gap', function () {
    test('a value for every gap fits', function () {
        expect(answerErrors(ExerciseType::FillGap, ['answers' => ['g1' => 'goes', 'g2' => 'gets']]))->toBe([]);
    });

    test('an empty gap is a wrong answer, not an error', function (mixed $empty) {
        expect(answerErrors(ExerciseType::FillGap, ['answers' => ['g1' => $empty, 'g2' => 'gets']]))->toBe([]);
    })->with([
        'empty string' => [''],
        // ConvertEmptyStringsToNull turns "" into null before the request reaches the answer.
        'null' => [null],
    ]);

    test('an unknown gap is rejected', function () {
        expect(answerErrors(ExerciseType::FillGap, ['answers' => ['g1' => 'a', 'g2' => 'b', 'g9' => 'c']]))->toBe(['answers.g9']);
    });

    test('a missing gap is rejected', function () {
        expect(answerErrors(ExerciseType::FillGap, ['answers' => ['g1' => 'goes']]))->toBe(['answers.g2']);
    });

    test('a very long value is rejected on its gap', function () {
        expect(answerErrors(ExerciseType::FillGap, ['answers' => ['g1' => str_repeat('a', 201), 'g2' => 'x']]))->toBe(['answers.g1']);
    });

    test('a value is read by gap id', function () {
        $answer = FillGapAnswer::from(['answers' => ['g1' => 'goes', 'g2' => null]]);

        expect($answer->valueOf('g1'))->toBe('goes')
            ->and($answer->valueOf('g2'))->toBe('')
            ->and($answer->valueOf('g3'))->toBe('');
    });
});

describe('reorder', function () {
    test('any permutation of the tokens fits', function (array $order) {
        expect(answerErrors(ExerciseType::Reorder, ['order' => $order]))->toBe([]);
    })->with([
        'in order' => [['t1', 't2', 't3']],
        'reversed' => [['t3', 't2', 't1']],
    ]);

    test('repeating a token and omitting another is rejected', function () {
        expect(answerErrors(ExerciseType::Reorder, ['order' => ['t1', 't1', 't3']]))->toBe(['order']);
    });

    test('an unknown token is rejected', function () {
        expect(answerErrors(ExerciseType::Reorder, ['order' => ['t1', 't2', 'zz']]))->toBe(['order']);
    });

    test('a partial order is rejected', function () {
        expect(answerErrors(ExerciseType::Reorder, ['order' => ['t1', 't2']]))->toBe(['order']);
    });
});

describe('matching', function () {
    test('known ids fit, including a distractor and a partial matching', function (array $pairs) {
        expect(answerErrors(ExerciseType::Matching, ['pairs' => $pairs]))->toBe([]);
    })->with([
        'complete' => [[['l1', 'r1'], ['l2', 'r2']]],
        'partial' => [[['l1', 'r1']]],
        'a distractor' => [[['l1', 'r3'], ['l2', 'r2']]],
    ]);

    test('an unknown left id is rejected', function () {
        expect(answerErrors(ExerciseType::Matching, ['pairs' => [['l1', 'r1'], ['l9', 'r2']]]))->toBe(['pairs.1']);
    });

    test('an unknown right id is rejected', function () {
        expect(answerErrors(ExerciseType::Matching, ['pairs' => [['l1', 'r9']]]))->toBe(['pairs.0']);
    });

    test('a left id paired twice is rejected', function () {
        expect(answerErrors(ExerciseType::Matching, ['pairs' => [['l1', 'r1'], ['l1', 'r2']]]))->toBe(['pairs.1']);
    });

    test('a pair needs exactly two ids', function () {
        expect(answerErrors(ExerciseType::Matching, ['pairs' => [['l1']]]))->toContain('pairs.0');
    });
});

describe('text answers', function () {
    test('a text answer fits and reads back typed', function (ExerciseType $type, string $class) {
        expect(answerErrors($type, ['text' => 'Some answer.']))->toBe([])
            ->and($class::from(['text' => 'Some answer.'])->text)->toBe('Some answer.');
    })->with([
        'transformation' => [ExerciseType::Transformation, TransformationAnswer::class],
        'dictation' => [ExerciseType::Dictation, DictationAnswer::class],
        'writing' => [ExerciseType::Writing, WritingAnswer::class],
    ]);

    test('the length caps are 500, 1000 and 10000 characters', function (ExerciseType $type, int $cap) {
        expect(answerErrors($type, ['text' => str_repeat('a', $cap)]))->toBe([])
            ->and(answerErrors($type, ['text' => str_repeat('a', $cap + 1)]))->toBe(['text']);
    })->with([
        'transformation' => [ExerciseType::Transformation, 500],
        'dictation' => [ExerciseType::Dictation, 1000],
        'writing' => [ExerciseType::Writing, 10000],
    ]);

    test('a blank text is rejected', function (ExerciseType $type) {
        expect(answerErrors($type, ['text' => '']))->toBe(['text'])
            ->and(answerErrors($type, []))->toBe(['text']);
    })->with([ExerciseType::Transformation, ExerciseType::Dictation, ExerciseType::Writing]);
});

describe('speaking', function () {
    test('the stored recording path fits', function () {
        $path = '7/'.Str::ulid().'.webm';

        expect(answerErrors(ExerciseType::Speaking, ['audio_path' => $path]))->toBe([])
            ->and(SpeakingAnswer::from(['audio_path' => $path])->audio_path)->toBe($path);
    });

    test('anything but a generated path is rejected', function (string $path) {
        expect(answerErrors(ExerciseType::Speaking, ['audio_path' => $path]))->toBe(['audio_path']);
    })->with([
        'traversal' => ['../7/01HZX3Y5QK8M2N4P6R7T9V0WAB.webm'],
        'absolute' => ['/etc/passwd'],
        'a client file name' => ['7/my recording.webm'],
        'another extension' => ['7/01HZX3Y5QK8M2N4P6R7T9V0WAB.php'],
        'no user directory' => ['01HZX3Y5QK8M2N4P6R7T9V0WAB.webm'],
        'a content path' => ['a1/dictation-1.mp3'],
    ]);

    test('a path is required', function () {
        expect(answerErrors(ExerciseType::Speaking, []))->toBe(['audio_path']);
    });
});
