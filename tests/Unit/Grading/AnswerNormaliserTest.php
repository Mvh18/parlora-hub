<?php

use App\Grading\AnswerNormaliser;
use Faker\Generator;
use Tests\Support\Property;

describe('text()', function () {
    test('maps typographic apostrophes to ASCII', function (string $apostrophe) {
        expect(AnswerNormaliser::text("John{$apostrophe}s car"))->toBe("john's car");
    })->with(['’', '‘', 'ʼ', '′']);

    test('maps typographic double quotes to ASCII', function (string $open, string $close) {
        expect(AnswerNormaliser::text("She said {$open}hello{$close} twice"))->toBe('she said "hello" twice');
    })->with([
        'curly' => ['“', '”'],
        'low-9' => ['„', '”'],
    ]);

    test('maps non-breaking spaces to spaces', function (string $space) {
        expect(AnswerNormaliser::text("a{$space}b"))->toBe('a b');
    })->with(["\u{00A0}", "\u{202F}"]);

    test('lowercases, including accented letters', function () {
        expect(AnswerNormaliser::text('HELLO World'))->toBe('hello world')
            ->and(AnswerNormaliser::text('ÉCOLE'))->toBe('école');
    });

    test('collapses whitespace and trims', function () {
        expect(AnswerNormaliser::text("  a   b\t\nc \r\n"))->toBe('a b c');
    });

    test('strips trailing . ! and ?', function (string $input) {
        expect(AnswerNormaliser::text($input))->toBe('hello');
    })->with(['hello.', 'hello!', 'hello?', 'hello ?!', 'hello . . .', 'Hello?!?! ', 'hello!!!']);

    test('keeps punctuation inside the text', function () {
        expect(AnswerNormaliser::text('Mr. Smith lives here.'))->toBe('mr. smith lives here')
            ->and(AnswerNormaliser::text('Yes, I do; really.'))->toBe('yes, i do; really');
    });

    test('keeps other trailing punctuation', function () {
        expect(AnswerNormaliser::text('hello,'))->toBe('hello,')
            ->and(AnswerNormaliser::text('"hello"'))->toBe('"hello"');
    });

    test('an empty or blank answer stays empty', function (string $input) {
        expect(AnswerNormaliser::text($input))->toBe('');
    })->with(['', '   ', "\n\t", '...', ' ?! ']);

    describe('contractions', function () {
        test('are expanded', function (string $contracted, string $expanded) {
            expect(AnswerNormaliser::text($contracted))->toBe($expanded);
        })->with([
            "won't" => ["I won't go", 'i will not go'],
            "can't" => ["She can't swim", 'she can not swim'],
            'cannot' => ['She cannot swim', 'she can not swim'],
            "shan't" => ["We shan't wait", 'we shall not wait'],
            "don't" => ["I don't like it", 'i do not like it'],
            "isn't" => ["It isn't here", 'it is not here'],
            "couldn't" => ["He couldn't see", 'he could not see'],
            "'m" => ["I'm happy", 'i am happy'],
            "'re" => ["You're late", 'you are late'],
            "'ve" => ["We've finished", 'we have finished'],
            "'ll" => ["She'll come", 'she will come'],
            'several in one sentence' => ["I'm sure they're here and we can't go", 'i am sure they are here and we can not go'],
        ]);

        test("'s is not expanded: it can be is, has or a possessive", function () {
            expect(AnswerNormaliser::text("John's car"))->toBe("john's car")
                ->and(AnswerNormaliser::text("It's raining"))->toBe("it's raining");
        });

        test("'d is not expanded: it can be would or had", function () {
            expect(AnswerNormaliser::text("He'd go"))->toBe("he'd go");
        });

        test('only whole words are expanded', function () {
            expect(AnswerNormaliser::text("Five o'clock"))->toBe("five o'clock")
                ->and(AnswerNormaliser::text('Cannotation is not a word'))->toBe('cannotation is not a word');
        });

        test('a contraction and its expansion are equal', function (string $contracted, string $expanded) {
            expect(AnswerNormaliser::text($contracted))->toBe(AnswerNormaliser::text($expanded));
        })->with([
            ["I don't like it", 'I do not like it.'],
            ['I don’t like it', 'I do not like it'],
            ['I DON’T LIKE IT!', 'i do not like it'],
            ["I'm sure", 'I am sure'],
            ["I can't", 'I cannot'],
            ["I can't", 'I can not'],
        ]);

        test('"John is car" is not the possessive "John\'s car"', function () {
            expect(AnswerNormaliser::text("John's car"))->not->toBe(AnswerNormaliser::text('John is car'));
        });
    });

    test('does not tolerate typos', function () {
        expect(AnswerNormaliser::text('recieve'))->not->toBe(AnswerNormaliser::text('receive'));
    });
});

describe('words()', function () {
    test('splits a normalised text into words', function () {
        expect(AnswerNormaliser::words('Hello, my name is Anna.'))->toBe(['hello', 'my', 'name', 'is', 'anna']);
    });

    test('turns other punctuation into spaces', function () {
        expect(AnswerNormaliser::words('well-known; really? "Yes" (maybe)'))
            ->toBe(['well', 'known', 'really', 'yes', 'maybe']);
    });

    test('keeps apostrophes inside a word and drops those at its edges', function () {
        expect(AnswerNormaliser::words("John's car, the dogs' bowl, 'quoted'"))
            ->toBe(["john's", 'car', 'the', 'dogs', 'bowl', 'quoted']);
    });

    test('applies the same contraction rules as text()', function () {
        expect(AnswerNormaliser::words("I don't know"))->toBe(['i', 'do', 'not', 'know']);
    });

    test('an empty answer has no words', function (string $input) {
        expect(AnswerNormaliser::words($input))->toBe([]);
    })->with(['', '   ', '...', '— , ;']);
});

describe('properties', function () {
    /** Words, contractions, mixed spacing, typographic apostrophes and trailing punctuation. */
    $phrase = function (Generator $faker): string {
        $pieces = ["don't", "I'm", "they're", "we've", "she'll", "can't", 'cannot', "won't", "shan't", "John's", "he'd", 'Hello,', 'Anna.'];
        $parts = [];

        foreach (range(1, $faker->numberBetween(1, 8)) as $_) {
            $parts[] = $faker->boolean(35) ? $faker->randomElement($pieces) : $faker->word();
        }

        $text = implode($faker->randomElement([' ', '  ', "\t", "\u{00A0}"]), $parts);
        $text = $faker->boolean() ? mb_strtoupper($text) : $text;
        $text = $faker->boolean() ? str_replace("'", '’', $text) : $text;

        return $text.$faker->randomElement(['', '.', '!', '?', ' ?!', '...']);
    };

    test('normalisation is idempotent', function () use ($phrase) {
        Property::forAll($phrase, function (string $text) {
            $once = AnswerNormaliser::text($text);

            expect(AnswerNormaliser::text($once))->toBe($once);
        });
    });

    test('words are stable under normalisation', function () use ($phrase) {
        Property::forAll($phrase, function (string $text) {
            expect(AnswerNormaliser::words(AnswerNormaliser::text($text)))->toBe(AnswerNormaliser::words($text));
        });
    });

    test('case, spacing, quote style and trailing punctuation do not matter', function () {
        Property::forAll(
            function (Generator $faker): array {
                $base = implode(' ', array_map(
                    fn () => $faker->boolean(30) ? $faker->randomElement(["don't", "I'm", "John's", "can't", "we've"]) : $faker->word(),
                    range(1, $faker->numberBetween(1, 8)),
                ));

                $variant = $faker->boolean() ? mb_strtoupper($base) : ucwords($base);
                $variant = preg_replace('/ /', $faker->randomElement(['  ', "\t", "\u{00A0}", ' ']), $variant);
                $variant = str_replace("'", $faker->randomElement(["'", '’', 'ʼ', '′']), $variant);
                $variant = ' '.$variant.$faker->randomElement(['', '.', '!', '?', ' ?!', '..']).' ';

                return [$base, $variant];
            },
            fn (array $case) => expect(AnswerNormaliser::text($case[1]))->toBe(AnswerNormaliser::text($case[0])),
        );
    });

    test('a contracted form equals its expansion', function () {
        $pairs = [
            ["n't", ' not'], ["'m", ' am'], ["'re", ' are'], ["'ve", ' have'], ["'ll", ' will'],
        ];
        $auxiliaries = ['do', 'does', 'did', 'is', 'are', 'was', 'were', 'has', 'have', 'had', 'would', 'could', 'should', 'must'];
        $subjects = ['I', 'you', 'we', 'they', 'she', 'he', 'it'];

        Property::forAll(
            function (Generator $faker) use ($pairs, $auxiliaries, $subjects): array {
                $suffix = $faker->randomElement($pairs);
                $stem = $suffix[0] === "n't" ? $faker->randomElement($auxiliaries) : $faker->randomElement($subjects);
                $tail = ' '.$faker->words(2, true);

                return [$stem.$suffix[0].$tail, $stem.$suffix[1].$tail];
            },
            fn (array $case) => expect(AnswerNormaliser::text($case[0]))->toBe(AnswerNormaliser::text($case[1])),
        );
    });

    test('irregular contractions equal their expansion', function () {
        $irregular = ["won't" => 'will not', "can't" => 'can not', 'cannot' => 'can not', "shan't" => 'shall not'];

        Property::forAll(
            function (Generator $faker) use ($irregular): array {
                $contracted = $faker->randomElement(array_keys($irregular));
                [$before, $after] = [$faker->word(), $faker->word()];

                return ["{$before} {$contracted} {$after}", "{$before} {$irregular[$contracted]} {$after}"];
            },
            fn (array $case) => expect(AnswerNormaliser::text($case[0]))->toBe(AnswerNormaliser::text($case[1])),
        );
    });
});
