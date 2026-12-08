<?php

use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\Property;

test('the same seed generates the same cases', function () {
    $first = [];
    $second = [];

    Property::forAll(fn ($faker) => $faker->numberBetween(1, 1000000), function (int $case) use (&$first) {
        $first[] = $case;
    }, runs: 20, seed: 7);

    Property::forAll(fn ($faker) => $faker->numberBetween(1, 1000000), function (int $case) use (&$second) {
        $second[] = $case;
    }, runs: 20, seed: 7);

    expect($first)->toHaveCount(20)->and($second)->toBe($first);
});

test('different seeds generate different cases', function () {
    $collect = function (int $seed): array {
        $cases = [];
        Property::forAll(fn ($faker) => $faker->numberBetween(1, 1000000), function (int $case) use (&$cases) {
            $cases[] = $case;
        }, runs: 10, seed: $seed);

        return $cases;
    };

    expect($collect(1))->not->toBe($collect(2));
});

test('it runs 100 cases by default', function () {
    $runs = 0;

    Property::forAll(fn ($faker) => $faker->word(), function () use (&$runs) {
        $runs++;
    });

    expect($runs)->toBe(100);
});

test('a failing property reports the seed, the run and the case', function () {
    expect(fn () => Property::forAll(
        fn ($faker) => ['n' => $faker->numberBetween(1, 5)],
        fn (array $case) => expect($case['n'])->toBeLessThan(0),
        runs: 5,
        seed: 42,
    ))->toThrow(function (AssertionFailedError $failure) {
        expect($failure->getMessage())
            ->toContain('run 1 of 5')
            ->toContain('seed 42')
            ->toContain('PEST_PROPERTY_SEED=42')
            ->toContain('[n] =>');
    });
});

test('PEST_PROPERTY_SEED overrides the default seed', function () {
    $previous = getenv('PEST_PROPERTY_SEED');

    try {
        putenv('PEST_PROPERTY_SEED=1234');
        expect(Property::seed())->toBe(1234);

        putenv('PEST_PROPERTY_SEED=not-a-number');
        expect(Property::seed())->toBe(Property::DEFAULT_SEED);

        putenv('PEST_PROPERTY_SEED');
        expect(Property::seed())->toBe(Property::DEFAULT_SEED);
    } finally {
        $previous === false ? putenv('PEST_PROPERTY_SEED') : putenv("PEST_PROPERTY_SEED={$previous}");
    }
});
