<?php

namespace App\Http\Controllers;

use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Plays a speaking recording back to its owner. Anyone else, an attempt
 * without a recording and a missing file all get the same 404, so the
 * existence of other learners' recordings is not leaked.
 */
class AttemptAudioController extends Controller
{
    /** Content type by the extension the server wrote, never by the client's. */
    private const TYPES = [
        'webm' => 'audio/webm',
        'ogg' => 'audio/ogg',
        'mp4' => 'audio/mp4',
        'wav' => 'audio/wav',
    ];

    public function __invoke(#[CurrentUser] User $user, int $attempt): BinaryFileResponse
    {
        $row = ExerciseAttempt::query()->whereBelongsTo($user)->whereKey($attempt)->first();
        $path = $row?->audio_path;
        $disk = Storage::disk('learner-audio');
        $type = $path === null ? null : (self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null);

        abort_if($type === null || ! $disk->exists($path), 404);

        return response()->file($disk->path($path), ['Content-Type' => $type]);
    }
}
