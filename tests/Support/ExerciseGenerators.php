<?php

namespace Tests\Support;

use App\Data\Exercises\ExercisePayloads;
use App\Enums\ExerciseType;
use Faker\Generator;
use Spatie\LaravelData\Data;

/**
 * Builds typed payloads for the grader tests: from plain arrays for the
 * examples, and from a seeded Faker for the properties.
 *
 * Generated exercises always pass `ExercisePayloads::validate()`, so a
 * property can rely on them being valid content and solution pairs.
 */
final class ExerciseGenerators
{
    /** The auto-graded types: the ones a grader marks on its own. */
    public const GRADED = [
        ExerciseType::MultipleChoice,
        ExerciseType::FillGap,
        ExerciseType::Reorder,
        ExerciseType::Matching,
        ExerciseType::Transformation,
        ExerciseType::Dictation,
    ];

    /**
     * Typed content, solution and answer, in the order a grader takes them.
     *
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $answer
     * @return array{0: Data, 1: Data, 2: Data}
     */
    public static function typed(ExerciseType $type, array $content, array $solution, array $answer): array
    {
        $payloads = ExercisePayloads::validate($type, $content, $solution);
        $answerClass = $type->answerClass();
        $typedAnswer = $answerClass::from($answer);
        $typedAnswer->assertFits($payloads['content']);

        return [$payloads['content'], $payloads['solution'], $typedAnswer];
    }

    /**
     * A random valid exercise of the type.
     *
     * @return array{content: Data, solution: Data, raw: array{content: array<string, mixed>, solution: array<string, mixed>}}
     */
    public static function exercise(Generator $faker, ExerciseType $type): array
    {
        [$content, $solution] = match ($type) {
            ExerciseType::MultipleChoice => self::multipleChoice($faker),
            ExerciseType::FillGap => self::fillGap($faker),
            ExerciseType::Reorder => self::reorder($faker),
            ExerciseType::Matching => self::matching($faker),
            ExerciseType::Transformation => self::transformation($faker),
            ExerciseType::Dictation => self::dictation($faker),
            default => throw new \InvalidArgumentException("No generator for [{$type->value}]."),
        };

        $payloads = ExercisePayloads::validate($type, $content, $solution);

        return [
            'content' => $payloads['content'],
            'solution' => $payloads['solution'],
            'raw' => ['content' => $content, 'solution' => $solution],
        ];
    }

    /**
     * The answer that is right by construction: built from the solution, not
     * from the grader's own idea of the expected answer.
     *
     * @param  array<string, mixed>  $solution  the raw solution
     * @param  array<string, mixed>  $content  the raw content
     * @return array<string, mixed>
     */
    public static function canonicalAnswer(ExerciseType $type, array $content, array $solution): array
    {
        return match ($type) {
            ExerciseType::MultipleChoice => ['selected' => $solution['correct']],
            ExerciseType::FillGap => ['answers' => array_map(fn (array $accepted): string => $accepted[0], $solution['answers'])],
            ExerciseType::Reorder => ['order' => $solution['orders'][0]],
            ExerciseType::Matching => ['pairs' => $solution['pairs']],
            ExerciseType::Transformation => ['text' => $solution['accepted'][0]],
            ExerciseType::Dictation => ['text' => $solution['transcript']],
            default => throw new \InvalidArgumentException("No canonical answer for [{$type->value}]."),
        };
    }

    /**
     * A random answer that fits the content, right or wrong.
     *
     * @param  array<string, mixed>  $content  the raw content
     * @param  array<string, mixed>  $solution  the raw solution
     * @return array<string, mixed>
     */
    public static function randomAnswer(Generator $faker, ExerciseType $type, array $content, array $solution): array
    {
        switch ($type) {
            case ExerciseType::MultipleChoice:
                $ids = array_column($content['options'], 'id');
                $count = $content['multiple'] ? $faker->numberBetween(1, count($ids)) : 1;

                return ['selected' => $faker->randomElements($ids, $count)];

            case ExerciseType::FillGap:
                $answers = [];

                foreach ($solution['answers'] as $gap => $accepted) {
                    $answers[$gap] = $faker->randomElement([$accepted[0], '', self::wrongWord($faker), strtoupper($accepted[0]).'.']);
                }

                return ['answers' => $answers];

            case ExerciseType::Reorder:
                $ids = array_column($content['tokens'], 'id');
                shuffle($ids);

                return ['order' => $faker->boolean(30) ? $solution['orders'][0] : $ids];

            case ExerciseType::Matching:
                $left = array_column($content['left'], 'id');
                $right = array_column($content['right'], 'id');
                $pairs = [];

                foreach ($faker->randomElements($left, $faker->numberBetween(1, count($left))) as $id) {
                    $pairs[] = [$id, $faker->boolean(50) ? self::pairedWith($solution['pairs'], $id) : $faker->randomElement($right)];
                }

                return ['pairs' => $pairs];

            case ExerciseType::Transformation:
                return ['text' => $faker->randomElement([$solution['accepted'][0], self::wrongWord($faker), $faker->sentence()])];

            case ExerciseType::Dictation:
                $words = explode(' ', $solution['transcript']);
                $kept = array_values(array_filter($words, fn () => $faker->boolean(70)));

                return ['text' => $kept === [] ? self::wrongWord($faker) : implode(' ', $kept)];

            default:
                throw new \InvalidArgumentException("No random answer for [{$type->value}].");
        }
    }

    /** A word no generated accepted answer can equal, whatever the normalisation. */
    public static function wrongWord(Generator $faker): string
    {
        return 'zq'.$faker->numberBetween(0, 999999).'9';
    }

    /** @param  list<array{0: string, 1: string}>  $pairs */
    public static function pairedWith(array $pairs, string $leftId): string
    {
        foreach ($pairs as [$left, $right]) {
            if ($left === $leftId) {
                return $right;
            }
        }

        throw new \InvalidArgumentException("[{$leftId}] is not in the solution.");
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function multipleChoice(Generator $faker): array
    {
        $count = $faker->numberBetween(2, 8);
        $options = array_map(fn (int $n): array => ['id' => "o{$n}", 'text' => $faker->words(2, true)], range(1, $count));
        $multiple = $faker->boolean();
        $correct = $faker->randomElements(array_column($options, 'id'), $multiple ? $faker->numberBetween(1, $count) : 1);

        return [['options' => $options, 'multiple' => $multiple], ['correct' => array_values($correct)]];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function fillGap(Generator $faker): array
    {
        $gaps = $faker->numberBetween(1, 5);
        $text = [];
        $answers = [];

        foreach (range(1, $gaps) as $n) {
            $text[] = $faker->word().' {{g'.$n.'}}';
            $answers["g{$n}"] = array_map(fn (): string => $faker->unique()->word(), range(1, $faker->numberBetween(1, 3)));
        }

        $faker->unique(true);

        return [['text' => implode(' ', $text).'.'], ['answers' => $answers]];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function reorder(Generator $faker): array
    {
        $count = $faker->numberBetween(2, 7);
        $ids = array_map(fn (int $n): string => "t{$n}", range(1, $count));
        $orders = [$ids];

        // Fewer accepted orders than permutations, so a shuffled content order can differ from all of them.
        $extra = min($faker->numberBetween(0, 2), self::factorial($count) - 2);

        while (count($orders) < 1 + $extra) {
            $candidate = $ids;
            shuffle($candidate);

            if (! in_array($candidate, $orders, true)) {
                $orders[] = $candidate;
            }
        }

        do {
            $shuffled = $ids;
            shuffle($shuffled);
        } while (in_array($shuffled, $orders, true));

        $tokens = array_map(fn (string $id): array => ['id' => $id, 'text' => $faker->word()], $shuffled);

        return [['tokens' => $tokens], ['orders' => $orders]];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function matching(Generator $faker): array
    {
        $pairsCount = $faker->numberBetween(2, 6);
        $rightCount = $pairsCount + $faker->numberBetween(0, 2);
        $left = array_map(fn (int $n): array => ['id' => "l{$n}", 'text' => $faker->word()], range(1, $pairsCount));
        $rightIds = array_map(fn (int $n): string => "r{$n}", range(1, $rightCount));
        shuffle($rightIds);

        $pairs = [];

        foreach ($left as $index => $item) {
            $pairs[] = [$item['id'], $rightIds[$index]];
        }

        $right = array_map(fn (string $id): array => ['id' => $id, 'text' => $faker->word()], $rightIds);
        shuffle($right);

        return [['left' => $left, 'right' => $right], ['pairs' => $pairs]];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function transformation(Generator $faker): array
    {
        $accepted = array_map(fn (): string => ucfirst($faker->sentence(6)), range(1, $faker->numberBetween(1, 3)));

        return [
            ['sentence' => $faker->sentence(), 'keyword' => strtoupper($faker->word()), 'max_words' => $faker->numberBetween(3, 10)],
            ['accepted' => $accepted],
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} */
    private static function dictation(Generator $faker): array
    {
        $transcript = ucfirst(implode(' ', $faker->words($faker->numberBetween(2, 12)))).'.';
        $accepted = $faker->boolean(30) ? [ucfirst(implode(' ', $faker->words(4))).'.'] : [];

        return [['max_plays' => null], ['transcript' => $transcript, 'accepted' => $accepted]];
    }

    private static function factorial(int $n): int
    {
        return $n <= 1 ? 1 : $n * self::factorial($n - 1);
    }
}
