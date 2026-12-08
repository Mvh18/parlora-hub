<?php

namespace App\Data\Exercises;

use Spatie\LaravelData\Data;

/**
 * A speaking answer is a recording. The server stores the upload first and
 * only then builds this answer from the path it generated, so the learner
 * never chooses the path: the rule accepts exactly the shape the server writes.
 */
final class SpeakingAnswer extends Data implements FitsContent
{
    /** `{user_id}/{ulid}.{extension}` on the private `learner-audio` disk. */
    public const PATH_PATTERN = '/^\d+\/[0-9A-Za-z]{26}\.(webm|ogg|mp4|wav)$/';

    /**
     * @param  string  $audio_path  relative to the `learner-audio` disk
     */
    public function __construct(
        public string $audio_path,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ['audio_path' => ['required', 'string', 'max:255', 'regex:'.self::PATH_PATTERN]];
    }

    /** The recording is the whole answer: there is nothing in the content to check it against. */
    public function assertFits(Data $content): void {}
}
