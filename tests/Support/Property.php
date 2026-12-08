<?php

namespace Tests\Support;

use Closure;
use Faker\Factory;
use Faker\Generator;
use PHPUnit\Framework\AssertionFailedError;
use Throwable;

/**
 * Seeded property testing without a dependency: generate a case from a Faker
 * instance, run the property on it, repeat.
 *
 * The seed is fixed by default so a failure is reproducible on any machine;
 * `PEST_PROPERTY_SEED` overrides it to explore other cases. A failure reports
 * the seed, the run and the generated case.
 */
final class Property
{
    public const DEFAULT_SEED = 20261208;

    public const DEFAULT_RUNS = 100;

    /** The seed in force: `PEST_PROPERTY_SEED` when it is a whole number, else the default. */
    public static function seed(): int
    {
        $fromEnvironment = getenv('PEST_PROPERTY_SEED');

        return is_string($fromEnvironment) && ctype_digit($fromEnvironment)
            ? (int) $fromEnvironment
            : self::DEFAULT_SEED;
    }

    /**
     * Run `$property` on `$runs` generated cases.
     *
     * @template TCase
     *
     * @param  Closure(Generator): TCase  $generate  builds one case from the seeded Faker
     * @param  Closure(TCase): mixed  $property  asserts something about the case (throws to fail)
     *
     * @throws AssertionFailedError naming the seed, the run and the case that broke the property
     */
    public static function forAll(Closure $generate, Closure $property, int $runs = self::DEFAULT_RUNS, ?int $seed = null): void
    {
        $seed ??= self::seed();

        $faker = Factory::create('en_US');
        $faker->seed($seed);

        for ($run = 1; $run <= $runs; $run++) {
            $case = $generate($faker);

            try {
                $property($case);
            } catch (Throwable $failure) {
                throw new AssertionFailedError(sprintf(
                    "Property failed on run %d of %d (seed %d; rerun with PEST_PROPERTY_SEED=%d).\nCase: %s\n%s",
                    $run,
                    $runs,
                    $seed,
                    $seed,
                    print_r($case, true),
                    $failure->getMessage(),
                ), 0, $failure);
            }
        }
    }
}
