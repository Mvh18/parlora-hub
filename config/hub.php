<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    |
    | When false, the registration routes are not registered (404) and the
    | sign-up links are hidden. Turn it off once the owner's account exists.
    |
    */

    'registration_enabled' => (bool) env('HUB_REGISTRATION_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Content locales
    |--------------------------------------------------------------------------
    |
    | Locales a translatable content value (glosses, explanations, rubric
    | descriptions) may carry. English is always required; the interface
    | itself stays English-only.
    |
    */

    'content_locales' => ['en', 'es'],

    /*
    |--------------------------------------------------------------------------
    | Content files
    |--------------------------------------------------------------------------
    |
    | Root folder of the versioned course files read by content:validate and
    | content:import. A relative value is resolved against base_path(). The
    | files carry every solution, so the real course can live outside this
    | repository by pointing HUB_CONTENT_PATH somewhere else.
    |
    */

    'content_path' => (static function (): string {
        $path = (string) env('HUB_CONTENT_PATH', '');

        if ($path === '') {
            return base_path('content');
        }

        $absolute = str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1;

        return $absolute ? $path : base_path($path);
    })(),

    /*
    |--------------------------------------------------------------------------
    | Exercise attempts rate limit
    |--------------------------------------------------------------------------
    |
    | Answers (and self-assessments) a learner may submit per minute. The
    | grading endpoint tells whether an answer is right, so this bounds how
    | fast it can be probed.
    |
    */

    'exercise_attempts_per_minute' => max(1, (int) env('HUB_EXERCISE_ATTEMPTS_PER_MINUTE', 30)),

    /*
    |--------------------------------------------------------------------------
    | Learner audio
    |--------------------------------------------------------------------------
    |
    | The largest speaking recording, in kilobytes, accepted by the grading
    | endpoint.
    |
    */

    'learner_audio_max_kb' => max(1, (int) env('HUB_LEARNER_AUDIO_MAX_KB', 10240)),

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses, CIDR ranges or host names whose
    | X-Forwarded-For and X-Forwarded-Proto headers are believed. Empty trusts
    | nobody. The HTTPS proxy of compose.yaml is trusted as "https-proxy".
    |
    */

    'trusted_proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('HUB_TRUSTED_PROXIES', ''))),
        static fn (string $entry): bool => $entry !== '',
    )),

];
