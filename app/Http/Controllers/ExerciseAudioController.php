<?php

namespace App\Http\Controllers;

use App\Enums\ExerciseType;
use App\Models\Exercise;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a dictation's audio from the private `content-audio` disk, with the
 * same rules as {@see PassageAudioController}: the path comes from the row,
 * only `.mp3` is served, and range requests work for seeking.
 *
 * The exercise binding already hides archived exercises and those inside an
 * archived lesson, unit or level.
 */
class ExerciseAudioController extends Controller
{
    public function __invoke(Exercise $exercise): BinaryFileResponse
    {
        // Phase 4: $this->authorize('view', $exercise->lesson->unit->level);

        $path = $exercise->audio_path;
        $disk = Storage::disk('content-audio');

        abort_if(
            $exercise->type !== ExerciseType::Dictation
                || $path === null
                || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3'
                || ! $disk->exists($path),
            404,
        );

        return response()->file($disk->path($path), ['Content-Type' => 'audio/mpeg']);
    }
}
