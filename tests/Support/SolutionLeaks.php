<?php

namespace Tests\Support;

use App\Models\Exercise;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The "no solution before answering" contract as a reusable check.
 *
 * Pages and endpoints that show an exercise before it is answered must pass
 * `expect($response)->toRevealNoSolutionOf($exercise)`. The check looks for
 * three things: a `solution` key anywhere, the explanation text, and any
 * string of the solution that the learner could not already read in the
 * exercise content.
 */
final class SolutionLeaks
{
    /**
     * Every string in a solution that the learner cannot already read in `content`.
     *
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public static function secretsOf(array $solution, array $content): array
    {
        $visible = (string) json_encode($content);
        $strings = [];

        array_walk_recursive($solution, function (mixed $value) use (&$strings): void {
            if (is_string($value) && strlen($value) > 3) {
                $strings[] = $value;
            }
        });

        return array_values(array_filter($strings, fn (string $s): bool => ! str_contains($visible, $s)));
    }

    /** @param  array<string, mixed>  $data */
    public static function containsKey(array $data, string $key): bool
    {
        foreach ($data as $name => $value) {
            if ($name === $key || (is_array($value) && self::containsKey($value, $key))) {
                return true;
            }
        }

        return false;
    }

    /**
     * What leaks from `$subject` about the given exercises; empty when clean.
     *
     * @param  TestResponse<Response>|array<mixed>|string  $subject
     * @return list<string> one line per leak
     */
    public static function leaksIn(TestResponse|array|string $subject, Exercise ...$exercises): array
    {
        $text = self::normalise($subject);
        $leaks = [];

        if (str_contains($text, '"solution":') || str_contains($text, '"solution" :')) {
            $leaks[] = 'a "solution" key is present';
        }

        foreach ($exercises as $exercise) {
            foreach (self::secrets($exercise) as $label => $secret) {
                if (str_contains($text, self::jsonFragment($secret)) || str_contains($text, $secret)) {
                    $leaks[] = sprintf('%s of %s: "%s"', $label, $exercise->key, $secret);
                }
            }
        }

        return $leaks;
    }

    /**
     * @return array<string, string> label => text, for the explanation in every locale and the solution secrets
     */
    private static function secrets(Exercise $exercise): array
    {
        $secrets = [];

        foreach ($exercise->getTranslations('explanation') as $locale => $text) {
            if (is_string($text) && $text !== '') {
                $secrets["explanation ({$locale})"] = $text;
            }
        }

        $solution = $exercise->solution->toArray();
        $content = $exercise->content->toArray();

        foreach (self::secretsOf($solution, $content) as $secret) {
            $secrets['solution secret'.count($secrets)] = $secret;
        }

        return $secrets;
    }

    /**
     * One comparable string: the JSON of a response, of the Inertia page
     * embedded in an HTML response, or of an array, with unescaped slashes
     * and unicode so a secret matches however the framework encoded it.
     *
     * @param  TestResponse<Response>|array<mixed>|string  $subject
     */
    private static function normalise(TestResponse|array|string $subject): string
    {
        if ($subject instanceof TestResponse) {
            $subject = $subject->getContent() ?: '';
        }

        if (is_array($subject)) {
            return self::encode($subject);
        }

        $decoded = json_decode($subject, true);

        if (is_array($decoded)) {
            return self::encode($decoded);
        }

        if (preg_match('/data-page="([^"]*)"/', $subject, $match) === 1) {
            $page = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), true);

            if (is_array($page)) {
                return self::encode($page);
            }
        }

        return html_entity_decode($subject, ENT_QUOTES | ENT_HTML5);
    }

    /** @param  array<mixed>  $data */
    private static function encode(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** A string as it appears inside JSON text, without the surrounding quotes. */
    private static function jsonFragment(string $value): string
    {
        return substr(self::encode([$value]), 2, -2);
    }
}
