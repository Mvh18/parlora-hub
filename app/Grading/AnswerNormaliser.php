<?php

namespace App\Grading;

/**
 * Brings a learner's answer and an accepted answer to one comparable form.
 *
 * The same function runs on both sides, so authors write accepted answers
 * naturally ("I don't like it") and learners are not penalised for case,
 * spacing, typographic quotes, trailing punctuation or contractions. There is
 * no typo tolerance: a misspelt word is a wrong word.
 */
final class AnswerNormaliser
{
    /** Typographic apostrophes and quotes mapped to their ASCII form. */
    private const TYPOGRAPHIC = [
        '’' => "'", '‘' => "'", 'ʼ' => "'", '′' => "'",
        '“' => '"', '”' => '"', '„' => '"',
        "\u{00A0}" => ' ', "\u{202F}" => ' ',
    ];

    /** Letters and digits: what makes a "word" for contraction and token rules. */
    private const WORD = '\p{L}\p{N}';

    /**
     * The normal form of an answer: ASCII quotes, lowercase, the unambiguous
     * contractions expanded, whitespace collapsed and trailing `.`, `!` and
     * `?` removed. `'s` and `'d` are left alone because they can mean is,
     * has or a possessive (and would or had).
     */
    public static function text(string $answer): string
    {
        $text = mb_strtolower(strtr($answer, self::TYPOGRAPHIC));
        $text = self::expandContractions($text);
        $text = self::collapseWhitespace($text);

        return trim((string) preg_replace('/[\s.!?]+$/u', '', $text));
    }

    /**
     * The words of an answer, for the dictation grader: `text()` with every
     * other punctuation mark turned into a space. An apostrophe inside a word
     * (`john's`) stays; one at the edge of a word (a closing quote) goes.
     *
     * @return list<string>
     */
    public static function words(string $answer): array
    {
        $word = self::WORD;
        $text = self::text($answer);
        $text = (string) preg_replace("/[^{$word}']+/u", ' ', $text);
        $text = (string) preg_replace("/(?<![{$word}])'+|'+(?![{$word}])/u", ' ', $text);
        $text = self::collapseWhitespace($text);

        return $text === '' ? [] : explode(' ', $text);
    }

    /** Whole words only; the irregular forms first so the `n't` rule does not mangle them. */
    private static function expandContractions(string $text): string
    {
        $word = self::WORD;
        $before = "(?<![{$word}'])";
        $after = "(?![{$word}'])";

        $irregular = [
            "{$before}won't{$after}" => 'will not',
            "{$before}can't{$after}" => 'can not',
            "{$before}cannot{$after}" => 'can not',
            "{$before}shan't{$after}" => 'shall not',
        ];

        foreach ($irregular as $pattern => $replacement) {
            $text = (string) preg_replace("/{$pattern}/u", $replacement, $text);
        }

        $text = (string) preg_replace("/{$before}([{$word}]+)n't{$after}/u", '$1 not', $text);

        return self::expandSuffixes($text);
    }

    /** `'m`, `'re`, `'ve` and `'ll` to their full words. */
    private static function expandSuffixes(string $text): string
    {
        $word = self::WORD;
        $full = ['m' => 'am', 're' => 'are', 've' => 'have', 'll' => 'will'];

        return (string) preg_replace_callback(
            "/(?<![{$word}'])([{$word}]+)'(m|re|ve|ll)(?![{$word}'])/u",
            fn (array $match): string => "{$match[1]} {$full[$match[2]]}",
            $text,
        );
    }

    private static function collapseWhitespace(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
