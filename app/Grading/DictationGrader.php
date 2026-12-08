<?php

namespace App\Grading;

use App\Data\Exercises\DictationAnswer;
use App\Data\Exercises\DictationContent;
use App\Data\Exercises\DictationSolution;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * Credit for the words of the transcript the learner heard, in order: the
 * longest common subsequence of the two word lists, over the longer of them.
 *
 * Dividing by the longer list is what keeps 100 for an identical text: a
 * learner who adds words after a perfect transcript gets less than 100, so
 * `is_correct` still means "exactly right". The transcript and every accepted
 * spelling are tried, and the best score wins.
 */
final class DictationGrader implements Grader
{
    public function grade(Data $content, Data $solution, Data $answer): GradeResult
    {
        if (! $content instanceof DictationContent
            || ! $solution instanceof DictationSolution
            || ! $answer instanceof DictationAnswer) {
            throw new InvalidArgumentException('Expected dictation payloads.');
        }

        $typed = AnswerNormaliser::words($answer->text);
        $best = $this->compare(AnswerNormaliser::words($solution->transcript), $typed);

        foreach ($solution->accepted as $spelling) {
            $attempt = $this->compare(AnswerNormaliser::words($spelling), $typed);

            if ($attempt['score'] > $best['score']) {
                $best = $attempt;
            }
        }

        return GradeResult::graded($best['score'], $best['items'], ['text' => $solution->transcript]);
    }

    /**
     * @param  list<string>  $reference
     * @param  list<string>  $typed
     * @return array{score: int, items: list<array{id: string, correct: bool, expected: string|null}>}
     */
    private function compare(array $reference, array $typed): array
    {
        $heard = $this->heardWords($reference, $typed);
        $longest = max(count($reference), count($typed));

        $items = [];

        foreach ($reference as $index => $word) {
            $items[] = ['id' => 'w'.($index + 1), 'correct' => $heard[$index] ?? false, 'expected' => $word];
        }

        $matched = count(array_filter($heard));
        $score = $longest === 0 ? 100 : Score::share($matched, $longest);

        return ['score' => $score, 'items' => $items];
    }

    /**
     * Which words of the reference are part of a longest common subsequence
     * with what was typed.
     *
     * @param  list<string>  $reference
     * @param  list<string>  $typed
     * @return array<int, bool> by index into the reference
     */
    private function heardWords(array $reference, array $typed): array
    {
        $rows = count($reference);
        $columns = count($typed);
        $length = array_fill(0, $rows + 1, array_fill(0, $columns + 1, 0));

        for ($i = 1; $i <= $rows; $i++) {
            for ($j = 1; $j <= $columns; $j++) {
                $length[$i][$j] = $reference[$i - 1] === $typed[$j - 1]
                    ? $length[$i - 1][$j - 1] + 1
                    : max($length[$i - 1][$j], $length[$i][$j - 1]);
            }
        }

        $heard = [];
        [$i, $j] = [$rows, $columns];

        while ($i > 0 && $j > 0) {
            if ($reference[$i - 1] === $typed[$j - 1]) {
                $heard[$i - 1] = true;
                $i--;
                $j--;
            } elseif ($length[$i - 1][$j] >= $length[$i][$j - 1]) {
                $i--;
            } else {
                $j--;
            }
        }

        return $heard;
    }
}
